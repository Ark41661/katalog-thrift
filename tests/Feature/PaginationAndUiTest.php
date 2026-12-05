<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_paginates_page_1_and_page_2_with_cards_and_buttons(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Seeded products = 17, per page = 12 => Page 1 has 12 cards, Page 2 has 5 cards
        $page1 = $this->get('/katalog');
        $page1->assertStatus(200);
        $page1->assertSee('Halaman 1 dari 2');
        $page1->assertSee('page=2');
        $page1->assertSee('Navigasi halaman');
        $page1->assertSee('Menampilkan');

        $page2 = $this->get('/katalog?page=2');
        $page2->assertStatus(200);
        $page2->assertSee('Halaman 2 dari 2');
        $page2->assertSee('page=1');
        $page2->assertSee('Sebelumnya');
    }

    public function test_catalog_preserves_brand_and_sort_filters_across_pagination(): void
    {
        $user = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'     => $user->id,
            'store_name'  => 'Test Thrift Store',
            'store_slug'  => 'test-thrift-store',
            'location'    => 'Bandung',
            'whatsapp'    => '6281234567890',
            'status'      => 'approved',
            'is_verified' => true,
        ]);

        for ($i = 1; $i <= 15; $i++) {
            Product::create([
                'partner_id'   => $partner->id,
                'name'         => "Nike Vintage Tee #{$i}",
                'slug'         => "nike-vintage-tee-{$i}",
                'brand'        => 'Nike',
                'product_type' => 'tshirt',
                'price'        => 100000 + ($i * 1000),
                'size'         => 'L',
                'condition'    => '9/10',
                'description'  => 'Kondisi mulus terawat.',
                'image'        => 'https://example.com/tee.jpg',
                'is_active'    => true,
                'is_sold'      => false,
                'stock'        => 2,
            ]);
        }

        $res1 = $this->get('/katalog?brand=Nike&sort=price_asc');
        $res1->assertStatus(200);
        $res1->assertSee('brand=Nike');
        $res1->assertSee('sort=price_asc');
        $res1->assertSee('page=2');

        $res2 = $this->get('/katalog?brand=Nike&sort=price_asc&page=2');
        $res2->assertStatus(200);
        $res2->assertSee('Halaman 2 dari 2');
        $res2->assertSee('Nike Vintage Tee #15');
    }

    public function test_search_endpoint_paginates_results(): void
    {
        $this->seed(DatabaseSeeder::class);

        $res = $this->get('/cari?q=a');
        $res->assertStatus(200);
        $res->assertSee('Menemukan');
    }

    public function test_sitemap_and_public_editorial_pages_render_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('<urlset', false);
        $sitemap->assertSee('/katalog', false);

        $this->get('/toko')->assertStatus(200);
        $this->get('/komunitas')->assertStatus(200);
        $this->get(route('member.login'))->assertStatus(200);
        $this->get(route('partner.login'))->assertStatus(200);
    }

    public function test_authenticated_member_public_layout_and_orders_render_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member, 'member')->get('/')->assertStatus(200);
        $this->actingAs($member, 'member')->get('/katalog')->assertStatus(200);
        $this->actingAs($member, 'member')->get(route('orders.index'))->assertStatus(200);
        $this->actingAs($member, 'member')->get(route('member.notifications'))->assertStatus(200);
    }
}
