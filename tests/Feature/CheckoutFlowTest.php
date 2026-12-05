<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Prevent live external network calls during unit/feature tests
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code'   => 'Ok',
                'routes' => [['distance' => 3200, 'duration' => 540]],
            ], 200),
            '*' => Http::response([], 200),
        ]);
    }

    private function createMember(): User
    {
        return User::factory()->create([
            'role' => 'member',
        ]);
    }

    private function createPartnerWithUser(string $name, float $commission = 5.0): array
    {
        $user = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $user->id,
            'store_name' => $name,
            'store_slug' => \Illuminate\Support\Str::slug($name) . '-' . uniqid(),
            'status'     => 'approved',
        ]);
        $partner->forceFill(['commission_rate' => $commission])->save();
        return [$user, $partner];
    }

    private function createProduct(?Partner $partner = null, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'partner_id'   => $partner?->id,
            'slug'         => 'prod-' . uniqid(),
            'name'         => 'Vintage Carhartt Hoodie',
            'brand'        => 'Carhartt',
            'price'        => 250000,
            'size'         => 'L',
            'condition'    => '9/10',
            'description'  => 'Original thrift item.',
            'image'        => 'https://example.com/hoodie.jpg',
            'is_active'    => true,
            'is_sold'      => false,
            'has_variants' => false,
            'stock'        => 1,
        ], $overrides));
    }

    public function test_empty_cart_redirects_cleanly_instead_of_404(): void
    {
        $member = $this->createMember();

        $this->actingAs($member)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_partner_and_admin_accounts_can_access_cart_and_checkout_without_403(): void
    {
        [$partnerUser] = $this->createPartnerWithUser('Toko Test');
        $adminUser = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();

        Cart::create(['user_id' => $partnerUser->id, 'product_id' => $product->id, 'quantity' => 1]);
        Cart::create(['user_id' => $adminUser->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($partnerUser)->get(route('cart.index'))->assertOk();
        $this->actingAs($partnerUser)->get(route('checkout.index'))->assertOk();
        $this->actingAs($adminUser)->get(route('checkout.index'))->assertOk();
    }

    public function test_zone_detection_handles_nominatim_and_kota_prefixes(): void
    {
        $this->assertSame('pusat', ShippingService::getZone('Jakarta Pusat', 'DKI Jakarta')['zone']);
        $this->assertSame('pusat', ShippingService::getZone('Kota Jakarta Pusat')['zone']);
        $this->assertSame('jabodetabek', ShippingService::getZone('Daerah Khusus Ibukota Jakarta')['zone']);
        $this->assertSame('jabodetabek', ShippingService::getZone('Kota Depok', 'Jawa Barat')['zone']);
        $this->assertSame('jabodetabek', ShippingService::getZone('Kota Bekasi', 'Jawa Barat')['zone']);
        $this->assertSame('jawa', ShippingService::getZone('Kota Bandung', 'Jawa Barat')['zone']);
        $this->assertSame('jawa', ShippingService::getZone('Kota Surabaya', 'Jawa Timur')['zone']);
        $this->assertSame('luar_pulau', ShippingService::getZone('Kota Makassar', 'Sulawesi Selatan')['zone']);
        $this->assertSame('timur', ShippingService::getZone('Kota Jayapura', 'Papua')['tier']);
    }

    public function test_checkout_page_renders_region_dropdowns_and_payment_cards(): void
    {
        $member = $this->createMember();
        $product = $this->createProduct();

        Address::create([
            'user_id'     => $member->id,
            'label'       => 'Rumah',
            'recipient'   => 'Budi Santoso',
            'phone'       => '08123456789',
            'street'      => 'Jl. Merdeka No. 1',
            'city'        => 'Kota Bandung',
            'province'    => 'Jawa Barat',
            'postal_code' => '40111',
            'is_default'  => true,
        ]);

        Cart::create([
            'user_id'    => $member->id,
            'product_id' => $product->id,
            'quantity'   => 1,
        ]);

        $response = $this->actingAs($member)->get(route('checkout.index'));

        $response->assertOk()
            ->assertSee('id="f-province"', false)
            ->assertSee('id="f-city"', false)
            ->assertSee('id="pay-transfer"', false)
            ->assertSee('id="pay-cod"', false)
            ->assertSee('DKI Jakarta')
            ->assertSee('Budi Santoso');
    }

    public function test_unified_quote_returns_hybrid_shipping_options_without_rajaongkir_key(): void
    {
        config(['services.rajaongkir.v2_enabled' => false]);
        $member = $this->createMember();
        $product = $this->createProduct();

        Cart::create([
            'user_id'    => $member->id,
            'product_id' => $product->id,
            'quantity'   => 3, // 1500g => 2 kg billable
        ]);

        $response = $this->actingAs($member)->postJson(route('checkout.quote'), [
            'city'     => 'Kota Bandung',
            'province' => 'Jawa Barat',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quote.zone.zone', 'jawa')
            ->assertJsonPath('quote.toko_available', false)
            ->assertJsonPath('quote.cod_available', false)
            ->assertJsonPath('quote.expedition.billable_kg', 2)
            ->assertJsonPath('quote.expedition.services.0.courier', 'jne')
            ->assertJsonPath('quote.expedition.services.0.cost', 28000); // 14000 * 2 kg
    }

    public function test_checkout_prevents_client_shipping_tampering_and_deducts_stock_atomically(): void
    {
        $member = $this->createMember();
        $product = $this->createProduct(null, ['price' => 200000, 'stock' => 1]);

        Cart::create([
            'user_id'    => $member->id,
            'product_id' => $product->id,
            'quantity'   => 1,
        ]);

        // Attempt to tamper: force courier_type=toko, payment_method=cod, expedition_cost=0 for Bandung
        $response = $this->actingAs($member)->post(route('checkout.store'), [
            'recipient'          => 'Budi',
            'phone'              => '081234567890',
            'address'            => 'Jl. Braga No. 10',
            'city'               => 'Kota Bandung',
            'province'           => 'Jawa Barat',
            'postal_code'        => '40111',
            'courier_type'       => 'toko',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'expedition_cost'    => 0,
            'distance_km'        => 0,
            'payment_method'     => 'cod',
            'save_address'       => 1,
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order));

        // Server MUST override tampered values
        $this->assertSame('ekspedisi', $order->courier_type);
        $this->assertSame('transfer', $order->payment_method);
        $this->assertFalse($order->cod_enabled);
        $this->assertSame(0, $order->shipping_cost);
        $this->assertSame(14000, $order->expedition_cost); // Authoritative JNE REG 1kg Jawa Barat
        $this->assertSame(214000, $order->total_amount);

        // Atomic stock deduction & sold mark
        $product->refresh();
        $this->assertSame(0, $product->stock);
        $this->assertTrue($product->is_sold);
        $this->assertSame(0, Cart::where('user_id', $member->id)->count());
        $this->assertSame(1, Address::where('user_id', $member->id)->count());

        // Order detail shows Transfer Bank & WA confirm button
        $this->actingAs($member)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Instruksi Transfer Bank')
            ->assertSee('Konfirmasi Transfer via WhatsApp');
    }

    public function test_cod_checkout_in_jakarta_pusat_shows_cod_banner_not_bank_transfer(): void
    {
        $member = $this->createMember();
        $product = $this->createProduct(null, ['price' => 150000, 'has_variants' => true, 'stock' => 1]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size'       => 'XL',
            'price'      => 160000,
            'condition'  => '9/10',
            'stock'      => 1,
            'is_sold'    => false,
            'is_active'  => true,
        ]);

        Cart::create([
            'user_id'    => $member->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity'   => 1,
        ]);

        $response = $this->actingAs($member)->post(route('checkout.store'), [
            'recipient'      => 'Siti',
            'phone'          => '081299998888',
            'address'        => 'Jl. Cempaka Putih Tengah No. 5',
            'city'           => 'Jakarta Pusat',
            'province'       => 'DKI Jakarta',
            'postal_code'    => '10510',
            'courier_type'   => 'toko',
            'payment_method' => 'cod',
            'delivery_lat'   => -6.1850,
            'delivery_lng'   => 106.8710,
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order));

        $this->assertSame('toko', $order->courier_type);
        $this->assertSame('cod', $order->payment_method);
        $this->assertTrue($order->cod_enabled);
        $this->assertSame(7000, $order->shipping_cost); // 3 km <= 4 km => Rp 7.000
        $this->assertSame(167000, $order->total_amount);

        // Variant & parent product stock deducted
        $variant->refresh();
        $product->refresh();
        $this->assertSame(0, $variant->stock);
        $this->assertTrue($variant->is_sold);
        $this->assertSame(0, $product->stock);
        $this->assertTrue($product->is_sold);

        // Order detail shows COD banner and NOT Transfer Bank
        $this->actingAs($member)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Pesanan COD (Bayar di Tempat)')
            ->assertDontSee('Instruksi Transfer Bank');
    }

    public function test_multi_partner_cart_splits_into_independent_orders_with_idempotent_commission(): void
    {
        $member = $this->createMember();
        [$userA, $partnerA] = $this->createPartnerWithUser('Toko Vintage A', 10.0);
        [$userB, $partnerB] = $this->createPartnerWithUser('Toko Street B', 5.0);

        $prodA = $this->createProduct($partnerA, ['name' => 'Jacket A', 'price' => 300000, 'stock' => 2]);
        $prodB = $this->createProduct($partnerB, ['name' => 'Hoodie B', 'price' => 200000, 'stock' => 2]);

        Cart::create(['user_id' => $member->id, 'product_id' => $prodA->id, 'quantity' => 1]);
        Cart::create(['user_id' => $member->id, 'product_id' => $prodB->id, 'quantity' => 1]);

        $response = $this->actingAs($member)->post(route('checkout.store'), [
            'recipient'          => 'Andi',
            'phone'              => '081355556666',
            'address'            => 'Jl. Malioboro No. 8',
            'city'               => 'Kota Yogyakarta',
            'province'           => 'DI Yogyakarta',
            'postal_code'        => '55213',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'payment_method'     => 'transfer',
        ]);

        $response->assertRedirect(route('orders.index'));
        $this->assertSame(2, Order::count());

        $orderA = Order::whereHas('items', fn($q) => $q->where('product_id', $prodA->id))->first();
        $orderB = Order::whereHas('items', fn($q) => $q->where('product_id', $prodB->id))->first();

        $this->assertNotEquals($orderA->id, $orderB->id);

        // Partner A confirms payment independently without affecting Partner B
        $this->actingAs($userA, 'partner')
            ->put(route('partner.orders.update-status', $orderA))
            ->assertRedirect();

        $orderA->refresh();
        $orderB->refresh();
        $partnerA->refresh();
        $partnerB->refresh();
        $prodA->refresh();

        $this->assertSame('paid', $orderA->status);
        $this->assertSame('pending', $orderB->status);
        $this->assertEquals(270000, (float) $partnerA->total_earnings); // 300k - 10%
        $this->assertEquals(0, (float) $partnerB->total_earnings);
        $this->assertSame(1, $prodA->stock); // Deducted once at checkout, NOT double-deducted on paid!

        // Partner B confirms payment independently
        $this->actingAs($userB, 'partner')
            ->put(route('partner.orders.update-status', $orderB))
            ->assertRedirect();

        $partnerB->refresh();
        $this->assertEquals(190000, (float) $partnerB->total_earnings); // 200k - 5%
    }
}
