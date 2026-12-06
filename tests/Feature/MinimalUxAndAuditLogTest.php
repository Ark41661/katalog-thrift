<?php

namespace Tests\Feature;

use App\Models\AdminAccessLog;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use Tests\TestCase;

class MinimalUxAndAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_page_has_minimal_header_without_catalog_lookbook_nav_clutter(): void
    {
        $response = $this->get(route('web-report.create'));

        $response->assertOk()
            ->assertSee('Laporkan Kendala')
            ->assertDontSee('Lookbook')
            ->assertDontSee('Komunitas')
            ->assertDontSee('Toko Mitra');
    }

    public function test_simplified_admin_settings_and_partner_product_forms_omit_bloat_fields(): void
    {
        // Admin settings no longer asks for Latitude / Longitude
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertDontSee('Latitude Toko')
            ->assertDontSee('Longitude Toko');

        // Partner create & edit forms no longer ask for SEO meta fields
        $partnerUser = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $partnerUser->id,
            'store_name' => 'Simple Store',
            'store_slug' => 'simple-' . uniqid(),
            'status'     => 'approved',
        ]);
        $product = Product::create([
            'partner_id'  => $partner->id,
            'slug'        => 'p-' . uniqid(),
            'name'        => 'Clean Jacket',
            'brand'       => 'Dickies',
            'price'       => 200000,
            'size'        => 'L',
            'condition'   => '9/10',
            'description' => 'Bagus.',
            'image'       => 'https://example.com/j.jpg',
            'is_active'   => true,
            'stock'       => 1,
        ]);

        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.products.create'))
            ->assertOk()
            ->assertDontSee('Meta Title')
            ->assertDontSee('Meta Keywords');

        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.products.edit', $product))
            ->assertOk()
            ->assertDontSee('Meta Title')
            ->assertDontSee('Meta Keywords');
    }

    public function test_collapsible_sidebar_and_accordion_nav_groups_render_for_admin_and_partner(): void
    {
        $partnerUser = User::factory()->create(['role' => 'partner']);
        Partner::create([
            'user_id'    => $partnerUser->id,
            'store_name' => 'Collapse Store',
            'store_slug' => 'collapse-' . uniqid(),
            'status'     => 'approved',
        ]);

        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('data-nav-group="admin_utama"', false)
            ->assertSee('data-nav-group="admin_keuangan"', false)
            ->assertDontSee('📊')
            ->assertDontSee('⚙️')
            ->assertDontSee('📜');

        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('data-nav-group="partner_utama"', false)
            ->assertDontSee('📊')
            ->assertDontSee('💸');
    }

    public function test_google_oauth_handles_missing_config_cancel_and_stateless_callback(): void
    {
        // 1. Missing credentials -> graceful redirect with friendly error
        config()->set('services.google.client_id', '');
        config()->set('services.google.client_secret', '');

        $this->get(route('google.redirect'))
            ->assertRedirect(route('member.login'))
            ->assertSessionHasErrors('email');

        // 2. Configured credentials + user cancels on Google screen
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');
        config()->set('services.google.redirect', 'http://127.0.0.1:8000/auth/google/callback');

        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('member.login'))
            ->assertSessionHasErrors('email');

        // 3. Stale local redirect URI auto-switches to live production host on redirect
        $prodRedirect = $this->get('https://thrifthub.alwaysdata.net/auth/google/redirect');
        $prodRedirect->assertRedirect();
        $this->assertStringContainsString(
            urlencode('https://thrifthub.alwaysdata.net/auth/google/callback'),
            (string) $prodRedirect->headers->get('Location')
        );

        // 4. InvalidStateException falls back to stateless() and logs user in cleanly
        $socialUser = Mockery::mock(SocialiteUser::class);
        $socialUser->shouldReceive('getId')->andReturn('google-uid-999');
        $socialUser->shouldReceive('getEmail')->andReturn('oauth.member@example.com');
        $socialUser->shouldReceive('getName')->andReturn('OAuth Member');
        $socialUser->shouldReceive('getNickname')->andReturn(null);
        $socialUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/avatar-example');

        $statefulDriver = Mockery::mock();
        $statefulDriver->shouldReceive('redirectUrl')->andReturnSelf();
        $statefulDriver->shouldReceive('user')->andThrow(new InvalidStateException());

        $statelessDriver = Mockery::mock();
        $statelessDriver->shouldReceive('redirectUrl')->andReturnSelf();
        $statelessDriver->shouldReceive('stateless')->andReturnSelf();
        $statelessDriver->shouldReceive('user')->andReturn($socialUser);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->twice()
            ->andReturn($statefulDriver, $statelessDriver);

        $this->get(route('google.callback', ['code' => 'mock-auth-code']))
            ->assertRedirect(route('catalog.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email'     => 'oauth.member@example.com',
            'google_id' => 'google-uid-999',
            'role'      => 'member',
        ]);
    }

    public function test_admin_access_logs_record_activity_and_render_minimalist_detail_button(): void
    {
        // Trigger an admin settings update (write action) -> middleware must record it
        $this->withSession(['is_admin_authenticated' => true])
            ->put(route('admin.settings.update'), [
                'store_name'      => 'Logged Store',
                'store_tagline'   => 'Minimalist Thrift',
                'whatsapp_number' => '6281234567890',
                'store_city'      => 'Jakarta Pusat',
                'bank_name'       => 'BCA',
                'bank_account'    => '1122334455',
                'bank_holder'     => 'Admin Thrift',
            ])
            ->assertRedirect();

        $this->assertTrue(
            AdminAccessLog::where('actor_role', 'admin')
                ->where('action', 'Ubah Pengaturan Toko')
                ->exists()
        );

        // Minimalist log page renders with "Rincian" button & modal
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Ubah Pengaturan Toko')
            ->assertSee('Rincian')
            ->assertSee('id="log-detail-modal"', false);
    }

    public function test_thrifthub_rebrand_and_modern_ecommerce_catalog_filter(): void
    {
        config()->set('catalog.store_name', 'ThriftHub');
        config()->set('catalog.bank_holder', 'ThriftHub');

        $partnerUser = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $partnerUser->id,
            'store_name' => 'Vintage Lab',
            'store_slug' => 'vintage-lab-' . uniqid(),
            'status'     => 'approved',
        ]);

        Product::create([
            'partner_id'   => $partner->id,
            'slug'         => 'carhartt-washed-' . uniqid(),
            'name'         => 'Carhartt Detroit Jacket',
            'brand'        => 'Carhartt',
            'product_type' => 'jacket',
            'price'        => 220000,
            'size'         => 'L',
            'condition'    => '9/10',
            'description'  => 'Jaket kanvas tebal sudah laundry.',
            'image'        => 'https://example.com/detroit.jpg',
            'is_active'    => true,
            'is_sold'      => false,
            'is_washed'    => true,
            'stock'        => 1,
        ]);

        Product::create([
            'partner_id'   => $partner->id,
            'slug'         => 'nike-unwashed-' . uniqid(),
            'name'         => 'Nike Basic Tee',
            'brand'        => 'Nike',
            'product_type' => 'tshirt',
            'price'        => 95000,
            'size'         => 'M',
            'condition'    => '8.5/10',
            'description'  => 'Kaos katun vintage.',
            'image'        => 'https://example.com/tee.jpg',
            'is_active'    => true,
            'is_sold'      => false,
            'is_washed'    => false,
            'stock'        => 1,
        ]);

        // Combined inline search + washed + size + price range renders active filter chips & sidebar & drawer
        $res = $this->get(route('catalog.index', [
            'q'         => 'Detroit',
            'washed'    => 1,
            'size'      => 'L',
            'min_price' => 150000,
            'max_price' => 300000,
        ]));

        $res->assertOk()
            ->assertSee('ThriftHub')
            ->assertDontSee('KatalogThrift')
            ->assertSee('data-catalog-sidebar', false)
            ->assertSee('data-catalog-sidebar-scroll', false)
            ->assertSee('overscroll-contain', false)
            ->assertSee('data-active-filter-chips', false)
            ->assertSee('id="catalog-filter-drawer"', false)
            ->assertSee('Carhartt Detroit Jacket')
            ->assertDontSee('Nike Basic Tee')
            ->assertSee('Sudah Dicuci')
            ->assertSee('Ukuran: L');
    }
}
