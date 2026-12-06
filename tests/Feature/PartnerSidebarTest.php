<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_partner_sidebar_routes_render_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);
        $partnerUser = User::where('role', 'partner')
            ->whereHas('partner', fn ($q) => $q->where('status', 'approved'))
            ->firstOrFail();

        $routes = [
            'partner.dashboard',
            'partner.products.index',
            'partner.products.create',
            'partner.orders.index',
            'partner.outfits.index',
            'partner.outfits.create',
            'partner.sales.index',
            'partner.analytics',
            'partner.payouts.index',
            'partner.payouts.create',
            'partner.questions.index',
            'partner.chat.index',
            'partner.notifications',
            'partner.profile',
        ];

        $failures = [];
        foreach ($routes as $name) {
            $response = $this->actingAs($partnerUser, 'partner')->get(route($name));
            if ($response->getStatusCode() !== 200) {
                $msg = $response->exception ? $response->exception->getMessage() : 'Status ' . $response->getStatusCode();
                $failures[] = "{$name} => HTTP {$response->getStatusCode()}: {$msg}";
            }
        }

        $this->assertSame([], $failures, "Partner routes failed:\n" . implode("\n", $failures));
    }
}
