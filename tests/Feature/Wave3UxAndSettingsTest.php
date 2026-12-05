<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wishlist;
use App\Notifications\GenericNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Wave3UxAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createPartner(string $name = 'Vintage Vault'): array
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

    private function createProduct(Partner $partner, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'partner_id'  => $partner->id,
            'slug'        => 'prod-' . uniqid(),
            'name'        => 'Dickies Jacket Navy',
            'brand'       => 'Dickies',
            'price'       => 240000,
            'size'        => 'L',
            'condition'   => '9/10',
            'description' => 'Jacket preloved original.',
            'image'       => 'https://example.com/img.jpg',
            'is_active'   => true,
            'is_sold'     => false,
            'stock'       => 2,
        ], $overrides));
    }

    public function test_navbar_displays_cart_and_unread_notification_badges(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner();
        $product = $this->createProduct($partner);

        Cart::create([
            'user_id'    => $member->id,
            'product_id' => $product->id,
            'quantity'   => 3,
        ]);

        $member->notify(new GenericNotification('Pesanan dikirim', '📦', '/orders'));
        $member->notify(new GenericNotification('Promo thrift', '🔥', '/katalog'));

        $this->actingAs($member)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('data-cart-badge', false)
            ->assertSee('data-notif-badge', false);
    }

    public function test_partner_orders_and_products_support_status_filter_and_search(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Street Studio');

        $prodAvail = $this->createProduct($partner, ['name' => 'Carhartt Active Jacket', 'brand' => 'Carhartt', 'is_sold' => false]);
        $prodSold = $this->createProduct($partner, ['name' => 'Nike Vintage Windbreaker', 'brand' => 'Nike', 'is_sold' => true, 'stock' => 0]);

        $orderPending = Order::create([
            'user_id'      => $buyer->id,
            'order_number' => 'INV/20261205/PEND01',
            'status'       => 'pending',
            'total_amount' => 254000,
            'recipient'    => 'Budi Pending',
            'phone'        => '0812000001',
            'address'      => 'Jl. A',
            'city'         => 'Kota Bandung',
            'province'     => 'Jawa Barat',
            'postal_code'  => '40111',
        ]);
        OrderItem::create([
            'order_id' => $orderPending->id, 'product_id' => $prodAvail->id,
            'product_name' => $prodAvail->name, 'product_price' => 240000, 'quantity' => 1, 'subtotal' => 240000,
        ]);

        $orderShipped = Order::create([
            'user_id'         => $buyer->id,
            'order_number'    => 'INV/20261205/SHIP02',
            'status'          => 'shipped',
            'tracking_number' => 'RESI778899',
            'total_amount'    => 254000,
            'recipient'       => 'Siti Shipped',
            'phone'           => '0812000002',
            'address'         => 'Jl. B',
            'city'            => 'Kota Surabaya',
            'province'        => 'Jawa Timur',
            'postal_code'     => '60111',
        ]);
        OrderItem::create([
            'order_id' => $orderShipped->id, 'product_id' => $prodSold->id,
            'product_name' => $prodSold->name, 'product_price' => 240000, 'quantity' => 1, 'subtotal' => 240000,
        ]);

        // Filter partner orders by status & search by tracking number
        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.orders.index', ['status' => 'shipped', 'q' => 'RESI778899']))
            ->assertOk()
            ->assertSee('INV/20261205/SHIP02')
            ->assertDontSee('INV/20261205/PEND01');

        // Filter partner products by sold status & search
        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.products.index', ['status' => 'sold', 'q' => 'Nike']))
            ->assertOk()
            ->assertSee('Nike Vintage Windbreaker')
            ->assertDontSee('Carhartt Active Jacket');
    }

    public function test_admin_settings_persist_and_override_catalog_config(): void
    {
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Rekening Transfer Pembayaran');

        $this->withSession(['is_admin_authenticated' => true])
            ->put(route('admin.settings.update'), [
                'store_name'        => 'ThriftHub Official',
                'store_tagline'     => 'Curated Preloved Fashion',
                'store_about'       => 'Platform thrift terpercaya.',
                'whatsapp_number'   => '+62 819-9999-8888',
                'bank_name'         => 'Mandiri',
                'bank_account'      => '1370009988776',
                'bank_holder'       => 'PT ThriftHub Nusantara',
                'store_city'        => 'Jakarta Selatan',
                'store_lat'         => '-6.2615',
                'store_lng'         => '106.8106',
                'item_weight_grams' => 600,
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        Setting::applyToConfig();
        $this->assertSame('Mandiri', config('catalog.bank_name'));
        $this->assertSame('1370009988776', config('catalog.bank_account'));
        $this->assertSame('6281999998888', config('catalog.whatsapp_number'));
        $this->assertSame(600, config('catalog.item_weight_grams'));
    }

    public function test_migrated_storefront_and_member_pages_use_editorial_layout(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner('Editorial Partner');
        $product = $this->createProduct($partner);

        Wishlist::create(['user_id' => $member->id, 'product_id' => $product->id]);
        $conv = Conversation::create(['user_id' => $member->id, 'partner_id' => $partner->id, 'last_message_at' => now()]);
        Message::create(['conversation_id' => $conv->id, 'sender_id' => $member->id, 'sender_type' => 'member', 'message' => 'Halo kak']);

        $routes = [
            route('catalog.show', $product->slug),
            route('partners.show', $partner->store_slug),
            route('catalog.lookbook'),
            route('catalog.about'),
            route('wishlist.index'),
            route('member.chat.index'),
            route('member.chat.show', $conv),
        ];

        foreach ($routes as $url) {
            $this->actingAs($member)
                ->get($url)
                ->assertOk()
                ->assertSee('data-drawer-open="public-mobile-drawer"', false);
        }
    }
}
