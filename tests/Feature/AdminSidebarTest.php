<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_sidebar_routes_render_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();

        $routes = [
            'admin.dashboard',
            'admin.partners.index',
            'admin.products.index',
            'admin.orders.index',
            'admin.payouts.index',
            'admin.sales.report',
            'admin.treasury.index',
            'admin.vouchers.index',
            'admin.disputes.index',
            'admin.settings.edit',
            'admin.outfits.index',
            'admin.outfits.create',
            'admin.articles.index',
            'admin.articles.create',
            'admin.ugc.index',
            'admin.reviews.index',
            'admin.badges',
            'admin.analytics',
            'admin.reports.index',
            'admin.web-reports.index',
            'admin.notifications',
            'admin.logs.index',
        ];

        $failures = [];
        foreach ($routes as $name) {
            $response = $this->withSession(['is_admin_authenticated' => true])
                ->actingAs($admin)
                ->get(route($name));

            if ($response->getStatusCode() !== 200) {
                $msg = $response->exception ? $response->exception->getMessage() : 'Status ' . $response->getStatusCode();
                $failures[] = "{$name} => HTTP {$response->getStatusCode()}: {$msg}";
            }
        }

        $this->assertSame([], $failures, "Admin routes failed:\n" . implode("\n", $failures));
    }
}
