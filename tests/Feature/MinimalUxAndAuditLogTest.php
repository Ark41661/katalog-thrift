<?php

namespace Tests\Feature;

use App\Models\AdminAccessLog;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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
            ->assertSee('data-nav-group="admin_keuangan"', false);

        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('data-nav-group="partner_utama"', false);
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
}
