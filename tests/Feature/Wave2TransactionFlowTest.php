<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Wave2TransactionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createPartner(string $name): array
    {
        $user = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $user->id,
            'store_name' => $name,
            'store_slug' => Str::slug($name) . '-' . uniqid(),
            'status'     => 'approved',
        ]);
        return [$user, $partner];
    }

    private function createProductWithOrder(User $buyer, Partner $partner, string $status = 'pending', bool $withVariant = false): array
    {
        $product = Product::create([
            'partner_id'   => $partner->id,
            'slug'         => 'prod-' . uniqid(),
            'name'         => 'Vintage Work Jacket',
            'brand'        => 'Carhartt',
            'price'        => 280000,
            'size'         => 'L',
            'condition'    => '9/10',
            'description'  => 'Pre-loved.',
            'image'        => 'https://example.com/jacket.jpg',
            'is_active'    => true,
            'is_sold'      => true,
            'has_variants' => $withVariant,
            'stock'        => 0,
        ]);

        $variant = null;
        if ($withVariant) {
            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'size'       => 'XL',
                'price'      => 290000,
                'condition'  => '9/10',
                'stock'      => 0,
                'is_sold'    => true,
                'is_active'  => true,
            ]);
        }

        $order = Order::create([
            'user_id'            => $buyer->id,
            'order_number'       => 'INV/20261205/' . strtoupper(Str::random(6)),
            'status'             => $status,
            'total_amount'       => 294000,
            'recipient'          => 'Rudi',
            'phone'              => '08123456789',
            'address'            => 'Jl. Braga 1',
            'city'               => 'Kota Bandung',
            'province'           => 'Jawa Barat',
            'postal_code'        => '40111',
            'shipping_method'    => 'ekspedisi',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'expedition_cost'    => 14000,
            'delivery_zone'      => 'jawa',
            'payment_method'     => 'transfer',
        ]);

        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $product->id,
            'variant_id'    => $variant?->id,
            'product_name'  => $product->name,
            'product_price' => $variant?->price ?? $product->price,
            'product_image' => $product->image,
            'size'          => $variant?->size ?? $product->size,
            'quantity'      => 1,
            'subtotal'      => $variant?->price ?? $product->price,
        ]);

        return [$order, $product, $variant];
    }

    public function test_buyer_uploads_payment_proof_and_blocks_svg_and_other_users(): void
    {
        Storage::fake('public');

        $buyer = User::factory()->create(['role' => 'member']);
        $stranger = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Vault Thrift');
        [$order] = $this->createProductWithOrder($buyer, $partner, 'pending');

        // Stranger gets 403
        $this->actingAs($stranger)
            ->post(route('orders.payment-proof', $order), [
                'payment_proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        // SVG upload rejected
        $this->actingAs($buyer)
            ->post(route('orders.payment-proof', $order), [
                'payment_proof' => UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml'),
            ])
            ->assertSessionHasErrors('payment_proof');

        // Valid PDF / image upload succeeds
        $this->actingAs($buyer)
            ->post(route('orders.payment-proof', $order), [
                'payment_proof' => UploadedFile::fake()->create('bukti-transfer.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertNotNull($order->payment_proof_path);
        $this->assertNotNull($order->payment_proof_uploaded_at);
        Storage::disk('public')->assertExists($order->payment_proof_path);

        // Partner & Admin see payment proof preview banner
        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.orders.show', $order))
            ->assertOk()
            ->assertSee('Bukti Transfer Pembeli Tersedia');

        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Bukti Transfer Pembeli Tersedia');
    }

    public function test_partner_requires_tracking_number_for_ekspedisi_and_buyer_confirms_received(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Streetwear Co');
        [$order] = $this->createProductWithOrder($buyer, $partner, 'processed');

        // Shipping ekspedisi without tracking_number fails validation
        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.orders.update-status', $order), [])
            ->assertSessionHasErrors('tracking_number');

        // Shipping with tracking_number succeeds
        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.orders.update-status', $order), [
                'tracking_number' => 'JNE9988776655',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('JNE9988776655', $order->tracking_number);
        $this->assertNotNull($order->shipped_at);

        // Buyer sees tracking number and "Pesanan Diterima" button
        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('JNE9988776655')
            ->assertSee('Pesanan Diterima');

        // Buyer confirms order received => delivered
        $this->actingAs($buyer)
            ->post(route('orders.confirm-received', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_buyer_and_partner_can_cancel_pending_order_and_restore_stock(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Retro Fit');

        // 1. Buyer cancels pending variant order
        [$order1, $prod1, $variant1] = $this->createProductWithOrder($buyer, $partner, 'pending', true);

        $this->actingAs($buyer)
            ->post(route('orders.cancel', $order1), ['cancel_reason' => 'Salah pilih ukuran'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order1->refresh();
        $prod1->refresh();
        $variant1->refresh();
        $this->assertSame('cancelled', $order1->status);
        $this->assertSame('Salah pilih ukuran', $order1->cancel_reason);
        $this->assertSame(1, $prod1->stock);
        $this->assertFalse($prod1->is_sold);
        $this->assertSame(1, $variant1->stock);
        $this->assertFalse($variant1->is_sold);

        // 2. Partner cancels pending order
        [$order2, $prod2] = $this->createProductWithOrder($buyer, $partner, 'pending', false);

        $this->actingAs($partnerUser, 'partner')
            ->post(route('partner.orders.cancel', $order2), ['cancel_reason' => 'Pembeli tidak transfer'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order2->refresh();
        $prod2->refresh();
        $this->assertSame('cancelled', $order2->status);
        $this->assertSame(1, $prod2->stock);
        $this->assertFalse($prod2->is_sold);

        // 3. Cannot cancel already paid order
        [$order3] = $this->createProductWithOrder($buyer, $partner, 'paid', false);
        $this->actingAs($buyer)
            ->post(route('orders.cancel', $order3))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('paid', $order3->fresh()->status);
    }

    public function test_member_address_book_crud_and_idor_protection(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $other = User::factory()->create(['role' => 'member']);

        // Store first address => automatically default
        $this->actingAs($member)
            ->post(route('member.addresses.store'), [
                'label'       => 'Rumah',
                'recipient'   => 'Daffa',
                'phone'       => '08123456789',
                'street'      => 'Jl. Rawasari 1',
                'city'        => 'Jakarta Pusat',
                'province'    => 'DKI Jakarta',
                'postal_code' => '10570',
            ])
            ->assertRedirect(route('member.profile', ['tab' => 'addresses']));

        $addr1 = Address::where('user_id', $member->id)->first();
        $this->assertNotNull($addr1);
        $this->assertTrue($addr1->is_default);

        // Store second address as default => demotes first
        $this->actingAs($member)
            ->post(route('member.addresses.store'), [
                'label'       => 'Kantor',
                'recipient'   => 'Daffa Kerja',
                'phone'       => '08129999999',
                'street'      => 'Jl. Sudirman 10',
                'city'        => 'Jakarta Selatan',
                'province'    => 'DKI Jakarta',
                'postal_code' => '12190',
                'is_default'  => 1,
            ])
            ->assertRedirect();

        $addr1->refresh();
        $addr2 = Address::where('user_id', $member->id)->where('label', 'Kantor')->first();
        $this->assertFalse($addr1->is_default);
        $this->assertTrue($addr2->is_default);

        // Update address
        $this->actingAs($member)
            ->put(route('member.addresses.update', $addr1), [
                'label'       => 'Rumah Baru',
                'recipient'   => 'Daffa',
                'phone'       => '08123456789',
                'street'      => 'Jl. Rawasari 99',
                'city'        => 'Jakarta Pusat',
                'province'    => 'DKI Jakarta',
                'postal_code' => '10570',
            ])
            ->assertRedirect();
        $this->assertSame('Rumah Baru', $addr1->fresh()->label);

        // IDOR protection: other user cannot edit/delete/default
        $this->actingAs($other)->delete(route('member.addresses.destroy', $addr1))->assertForbidden();
        $this->actingAs($other)->put(route('member.addresses.default', $addr1))->assertForbidden();

        // Deleting current default promotes remaining address
        $this->actingAs($member)->delete(route('member.addresses.destroy', $addr2))->assertRedirect();
        $this->assertTrue($addr1->fresh()->is_default);

        // Profile page renders cleanly in Editorial layout
        $this->actingAs($member)
            ->get(route('member.profile', ['tab' => 'addresses']))
            ->assertOk()
            ->assertSee('Buku Alamat Pengiriman')
            ->assertSee('Rumah Baru');
    }
}
