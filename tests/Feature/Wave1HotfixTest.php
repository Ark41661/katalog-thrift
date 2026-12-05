<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outfit;
use App\Models\OutfitItem;
use App\Models\Partner;
use App\Models\Payout;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Wave1HotfixTest extends TestCase
{
    use RefreshDatabase;

    private function createPartner(string $name, float $commissionRate = 5.0): array
    {
        $user = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $user->id,
            'store_name' => $name,
            'store_slug' => Str::slug($name) . '-' . uniqid(),
            'status'     => 'approved',
        ]);
        $partner->forceFill(['commission_rate' => $commissionRate])->save();

        return [$user, $partner];
    }

    private function createProduct(Partner $partner, int $price = 200000, int $stock = 1): Product
    {
        return Product::create([
            'partner_id'  => $partner->id,
            'slug'        => 'item-' . uniqid(),
            'name'        => 'Thrift Jacket ' . uniqid(),
            'brand'       => 'Dickies',
            'price'       => $price,
            'size'        => 'L',
            'condition'   => '9/10',
            'description' => 'Item bagus.',
            'image'       => 'https://example.com/img.jpg',
            'is_active'   => true,
            'is_sold'     => $stock <= 0,
            'stock'       => $stock,
        ]);
    }

    private function createOrderWithItem(User $buyer, Product $product, string $status = 'pending'): Order
    {
        $order = Order::create([
            'user_id'        => $buyer->id,
            'order_number'   => 'INV/20261205/' . strtoupper(Str::random(6)),
            'status'         => $status,
            'total_amount'   => $product->price + 14000,
            'recipient'      => 'Pembeli Test',
            'phone'          => '081234567890',
            'address'        => 'Jl. Test No. 1',
            'city'           => 'Kota Bandung',
            'province'       => 'Jawa Barat',
            'postal_code'    => '40111',
            'shipping_method'=> 'ekspedisi',
            'courier_type'   => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'expedition_cost'=> 14000,
            'delivery_zone'  => 'jawa',
            'payment_method' => 'transfer',
            'paid_at'        => $status !== 'pending' ? now() : null,
        ]);

        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $product->id,
            'product_name'  => $product->name,
            'product_price' => $product->price,
            'product_image' => $product->image,
            'size'          => $product->size,
            'quantity'      => 1,
            'subtotal'      => $product->price,
        ]);

        return $order;
    }

    public function test_admin_outfit_edit_page_renders_without_blade_500(): void
    {
        [, $partner] = $this->createPartner('Vault Store');
        $product = $this->createProduct($partner);

        $outfit = Outfit::create([
            'title'           => 'Street Look',
            'description'     => 'Editorial outfit',
            'created_by_type' => 'admin',
            'created_by_id'   => 1,
            'is_active'       => true,
        ]);

        OutfitItem::create([
            'outfit_id'  => $outfit->id,
            'product_id' => $product->id,
            'note'       => 'Outer utama',
            'hotspot_x'  => 45.5,
            'hotspot_y'  => 30.2,
        ]);

        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.outfits.edit', $outfit))
            ->assertOk()
            ->assertSee('Street Look')
            ->assertSee($product->name);
    }

    public function test_admin_notifications_page_works_with_admin_session_only(): void
    {
        // Even with zero admin users in DB, must not crash on null->notifications()
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.notifications'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi');

        // With an admin user in DB, mark-all-read also succeeds cleanly
        User::factory()->create(['role' => 'admin']);

        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.notifications'))
            ->assertOk();

        $this->withSession(['is_admin_authenticated' => true])
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect();
    }

    public function test_admin_order_detail_renders_and_cancel_restores_stock(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner('Second Store');
        $product = $this->createProduct($partner, 250000, 0); // sold out after checkout
        $order = $this->createOrderWithItem($buyer, $product, 'pending');

        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee(route('admin.orders.show', $order), false);

        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($product->name);

        // Admin cancels order => stock restored and is_sold reset to false
        $this->withSession(['is_admin_authenticated' => true])
            ->put(route('admin.orders.update-status', $order), ['status' => 'cancelled'])
            ->assertRedirect();

        $order->refresh();
        $product->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame(1, $product->stock);
        $this->assertFalse($product->is_sold);
    }

    public function test_partner_receipt_blocks_idor_from_other_partner(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [$userA, $partnerA] = $this->createPartner('Mitra A');
        [$userB] = $this->createPartner('Mitra B');

        $productA = $this->createProduct($partnerA, 220000, 1);
        $orderA = $this->createOrderWithItem($buyer, $productA, 'paid');

        // Owner partner can view receipt
        $this->actingAs($userA, 'partner')
            ->get(route('partner.sales.receipt', $orderA))
            ->assertOk()
            ->assertSee($orderA->order_number);

        // Other partner MUST receive 403 Forbidden
        $this->actingAs($userB, 'partner')
            ->get(route('partner.sales.receipt', $orderA))
            ->assertForbidden();
    }

    public function test_partner_payout_respects_custom_commission_and_prevents_overdraft(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Mitra Komisi 10', 10.0);
        $product = $this->createProduct($partner, 200000, 1);
        $this->createOrderWithItem($buyer, $product, 'paid');

        // First payout Rp 150.000 succeeds with 10% admin_fee = Rp 15.000
        $this->actingAs($partnerUser, 'partner')
            ->post(route('partner.payouts.store'), [
                'amount'       => 150000,
                'bank_name'    => 'BCA',
                'bank_account' => '999888777',
                'bank_holder'  => 'Mitra Komisi 10',
            ])
            ->assertRedirect(route('partner.payouts.index'));

        $payout = Payout::first();
        $this->assertNotNull($payout);
        $this->assertEquals(15000.0, (float) $payout->admin_fee);
        $this->assertEquals(135000.0, (float) $payout->net_amount);

        // Second payout Rp 100.000 exceeds remaining Rp 50.000 => rejected!
        $this->actingAs($partnerUser, 'partner')
            ->post(route('partner.payouts.store'), [
                'amount'       => 100000,
                'bank_name'    => 'BCA',
                'bank_account' => '999888777',
                'bank_holder'  => 'Mitra Komisi 10',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, Payout::count());

        // Admin rejects payout => pending_payout returns safely to 0
        $this->withSession(['is_admin_authenticated' => true])
            ->put(route('admin.payouts.reject', $payout), ['admin_notes' => 'Rekening tidak sesuai'])
            ->assertRedirect();

        $partner->refresh();
        $payout->refresh();
        $this->assertSame('rejected', $payout->status);
        $this->assertEquals(0.0, (float) $partner->pending_payout);
    }
}
