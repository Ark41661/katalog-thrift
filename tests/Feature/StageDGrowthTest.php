<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StageDGrowthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response([], 200)]);
    }

    private function createPartner(string $name = 'Growth Thrift'): array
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

    private function createProduct(Partner $partner, int $price = 250000, int $stock = 2): Product
    {
        return Product::create([
            'partner_id'  => $partner->id,
            'slug'        => 'prod-' . uniqid(),
            'name'        => 'Vintage Hoodie ' . uniqid(),
            'brand'       => 'Dickies',
            'price'       => $price,
            'size'        => 'L',
            'condition'   => '9/10',
            'description' => 'Hoodie bagus.',
            'image'       => 'https://example.com/h.jpg',
            'is_active'   => true,
            'is_sold'     => false,
            'stock'       => $stock,
        ]);
    }

    public function test_admin_creates_voucher_and_buyer_applies_at_checkout_with_usage_limit(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner('Promo Store');
        $product = $this->createProduct($partner, 200000, 3);

        // Admin creates a 10% voucher with cap Rp 25.000 and usage_limit 1
        $this->withSession(['is_admin_authenticated' => true])
            ->post(route('admin.vouchers.store'), [
                'code'         => 'thrift10',
                'name'         => 'Diskon 10%',
                'type'         => 'percent',
                'value'        => 10,
                'max_discount' => 25000,
                'min_order'    => 100000,
                'usage_limit'  => 1,
            ])
            ->assertRedirect();

        $voucher = Voucher::where('code', 'THRIFT10')->first();
        $this->assertNotNull($voucher);

        Cart::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'quantity' => 1]);

        // Preview voucher endpoint
        $this->actingAs($buyer)
            ->postJson(route('checkout.apply-voucher'), ['code' => 'THRIFT10', 'shipping_cost' => 14000])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount_amount', 20000);

        // Checkout with voucher code
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'recipient'          => 'Budi Promo',
            'phone'              => '08123456789',
            'address'            => 'Jl. Braga 1',
            'city'               => 'Kota Bandung',
            'province'           => 'Jawa Barat',
            'postal_code'        => '40111',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'payment_method'     => 'transfer',
            'voucher_code'       => 'THRIFT10',
        ])->assertRedirect();

        $order = Order::first();
        $this->assertSame('THRIFT10', $order->voucher_code);
        $this->assertSame(20000, $order->discount_amount);
        $this->assertSame(194000, $order->total_amount); // 200k + 14k - 20k
        $this->assertSame(1, $voucher->fresh()->used_count);

        // Second checkout attempt with same exhausted voucher MUST be rejected
        Cart::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)
            ->postJson(route('checkout.apply-voucher'), ['code' => 'THRIFT10'])
            ->assertStatus(422)
            ->assertJsonPath('valid', false);
    }

    public function test_buyer_submits_dispute_and_admin_approves_refund(): void
    {
        Storage::fake('public');

        $buyer = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner('Dispute Store');
        $product = $this->createProduct($partner, 220000, 0);

        $order = Order::create([
            'user_id'      => $buyer->id,
            'order_number' => 'INV/20261206/DISP01',
            'status'       => 'delivered',
            'total_amount' => 234000,
            'recipient'    => 'Andi',
            'phone'        => '08123456789',
            'address'      => 'Jl. Test',
            'city'         => 'Kota Bandung',
            'province'     => 'Jawa Barat',
            'postal_code'  => '40111',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id,
            'product_name' => $product->name, 'product_price' => 220000, 'quantity' => 1, 'subtotal' => 220000,
        ]);

        // Buyer submits dispute with photo
        $this->actingAs($buyer)
            ->post(route('orders.dispute', $order), [
                'reason'      => 'Kondisi/minus tidak sesuai deskripsi',
                'description' => 'Ada robek kecil di bagian belakang yang tidak difoto.',
                'evidence'    => UploadedFile::fake()->create('unboxing.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $dispute = OrderDispute::where('order_id', $order->id)->first();
        $this->assertNotNull($dispute);
        $this->assertSame('open', $dispute->status);
        Storage::disk('public')->assertExists($dispute->evidence_path);

        // Admin approves refund
        $this->withSession(['is_admin_authenticated' => true])
            ->put(route('admin.disputes.resolve', $dispute), [
                'decision'    => 'resolved_refund',
                'admin_notes' => 'Bukti valid, dana direfund ke pembeli.',
            ])
            ->assertRedirect();

        $this->assertSame('resolved_refund', $dispute->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->status);
    }

    public function test_make_an_offer_negotiation_applies_deal_price_once_at_checkout(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Nego Store');
        $product = $this->createProduct($partner, 250000, 2);

        $conv = Conversation::create([
            'user_id'         => $buyer->id,
            'partner_id'      => $partner->id,
            'last_message_at' => now(),
        ]);

        // 1. Buyer proposes Rp 180.000
        $this->actingAs($buyer)
            ->post(route('member.chat.offer', $conv), [
                'product_id'    => $product->id,
                'offered_price' => 180000,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $offer = ProductOffer::first();
        $this->assertNotNull($offer);
        $this->assertSame('pending', $offer->status);

        // 2. Partner accepts offer
        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.chat.offer.accept', $offer))
            ->assertRedirect();

        $this->assertSame('accepted', $offer->fresh()->status);

        // 3. Buyer clicks "Checkout Harga Deal"
        $this->actingAs($buyer)
            ->post(route('member.chat.offer.checkout', $offer))
            ->assertRedirect(route('checkout.index'));

        // 4. Buyer submits checkout => order MUST charge Rp 180.000 (deal price), NOT Rp 250.000!
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'recipient'          => 'Nego Buyer',
            'phone'              => '081299998888',
            'address'            => 'Jl. Dago 5',
            'city'               => 'Kota Bandung',
            'province'           => 'Jawa Barat',
            'postal_code'        => '40135',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'payment_method'     => 'transfer',
        ])->assertRedirect();

        $order = Order::with('items')->first();
        $this->assertSame(180000, (int) $order->items->first()->product_price);
        $this->assertSame(194000, $order->total_amount); // 180k deal + 14k JNE REG
        $this->assertSame('used', $offer->fresh()->status);
    }
}
