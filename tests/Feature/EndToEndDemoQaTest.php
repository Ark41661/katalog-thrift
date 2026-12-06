<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminTreasuryController;
use App\Models\AdminAccessLog;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\Partner;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndDemoQaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_seeded_email_and_logs_activity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('admin.login.submit'), [
            'username' => 'admin@thrifthub.id',
            'password' => 'admin123',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('is_admin_authenticated', true);

        $this->assertTrue(
            AdminAccessLog::where('actor_role', 'admin')
                ->where('action', 'Login Admin')
                ->where('actor_name', 'like', '%Budi Santoso%')
                ->exists()
        );
    }

    public function test_partner_dashboard_and_payout_balance_match_and_exclude_cancelled_or_refunded(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rinaUser = User::where('email', 'rina@thrifthub.id')->firstOrFail();
        $rinaPartner = $rinaUser->partner;

        // Seeded Rina paid/completed sales = 235k + 340k + 215k = 790k; paid payout = 400k => available = 390k
        $dashRes = $this->actingAs($rinaUser, 'partner')->get(route('partner.dashboard'));
        $dashRes->assertOk();
        $dashBalance = (float) $dashRes->viewData('availableBalance');

        $payoutRes = $this->actingAs($rinaUser, 'partner')->get(route('partner.payouts.index'));
        $payoutRes->assertOk();
        $payoutBalance = (float) $payoutRes->viewData('availableBalance');

        $this->assertSame(390000.0, $dashBalance);
        $this->assertSame($dashBalance, $payoutBalance);

        // Partner requests payout of Rp 150.000 -> both pages drop to Rp 240.000
        $this->actingAs($rinaUser, 'partner')
            ->post(route('partner.payouts.store'), [
                'amount'       => 150000,
                'bank_name'    => 'BCA',
                'bank_account' => '4370112233',
                'bank_holder'  => 'Rina Wulandari',
            ])
            ->assertRedirect(route('partner.payouts.index'));

        $dashAfter = (float) $this->actingAs($rinaUser, 'partner')->get(route('partner.dashboard'))->viewData('availableBalance');
        $payoutAfter = (float) $this->actingAs($rinaUser, 'partner')->get(route('partner.payouts.index'))->viewData('availableBalance');
        $this->assertSame(240000.0, $dashAfter);
        $this->assertSame($dashAfter, $payoutAfter);

        // Mark one completed Rina order as refunded -> must be excluded from both Partner & Admin Treasury sales
        $completedRinaOrder = Order::where('order_number', 'INV/20261201/TH001')->firstOrFail();
        $treasuryBefore = (float) AdminTreasuryController::metrics()['totalSales'];
        $completedRinaOrder->update(['status' => 'refunded']);
        $treasuryAfter = (float) AdminTreasuryController::metrics()['totalSales'];

        $this->assertLessThan($treasuryBefore, $treasuryAfter);

        $dashAfterRefund = (float) $this->actingAs($rinaUser, 'partner')->get(route('partner.dashboard'))->viewData('availableBalance');
        $this->assertSame(5000.0, $dashAfterRefund); // 790k - 235k = 555k; 555k - 550k reserved = 5k
    }

    public function test_full_demo_journey_member_partner_and_admin_flows(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Member adds product to cart, checks out with HEMATTHRIFT voucher, then cancels & restores stock
        $andi = User::where('email', 'andi@thrifthub.id')->firstOrFail();
        $product = Product::where('slug', 'topi-new-era-yankees-hitam')->firstOrFail();
        $initialStock = $product->stock;

        $this->actingAs($andi)
            ->post(route('cart.store', $product->slug), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($andi)
            ->post(route('checkout.store'), [
                'recipient'          => 'Andi Wijaya',
                'phone'              => '081298765432',
                'address'            => 'Jl. Kalimalang Raya No. 48',
                'province'           => 'Jawa Barat',
                'city'               => 'Kota Bekasi',
                'postal_code'        => '17144',
                'shipping_method'    => 'ekspedisi',
                'expedition_courier' => 'jne',
                'expedition_service' => 'REG',
                'payment_method'     => 'transfer',
                'voucher_code'       => 'HEMATTHRIFT',
            ])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame($initialStock - 1, $product->stock);

        $newOrder = Order::where('user_id', $andi->id)->latest('id')->firstOrFail();
        $this->assertSame('HEMATTHRIFT', $newOrder->voucher_code);
        $this->assertGreaterThan(0, (int) $newOrder->discount_amount);

        // Cancel pending order -> stock restored
        $this->actingAs($andi)
            ->post(route('orders.cancel', $newOrder), ['cancel_reason' => 'Ganti ukuran'])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame($initialStock, $product->stock);
        $this->assertSame('cancelled', $newOrder->fresh()->status);

        // 2. Partner answers open Q&A
        $rina = User::where('email', 'rina@thrifthub.id')->firstOrFail();
        $openQuestion = ProductQuestion::whereNull('answer')->firstOrFail();

        $this->actingAs($rina, 'partner')
            ->put(route('partner.questions.answer', $openQuestion), [
                'answer' => 'Estimasi 2-3 hari kerja ke Sleman pakai JNE REG ya kak!',
            ])
            ->assertRedirect();

        $this->assertNotNull($openQuestion->fresh()->answer);

        // 3. Admin approves pending partner, approves pending payout, and resolves open dispute
        $pendingPartner = Partner::where('store_slug', 'kios-bekas-surabaya')->firstOrFail();
        $pendingPayout = Payout::where('status', 'pending')->firstOrFail();
        $openDispute = OrderDispute::where('status', 'open')->firstOrFail();

        $this->withSession(['is_admin_authenticated' => true, 'admin_display_name' => 'Budi Santoso'])
            ->put(route('admin.partners.approve', $pendingPartner))
            ->assertRedirect();
        $this->assertSame('approved', $pendingPartner->fresh()->status);

        $this->withSession(['is_admin_authenticated' => true, 'admin_display_name' => 'Budi Santoso'])
            ->put(route('admin.payouts.approve', $pendingPayout))
            ->assertRedirect();
        $this->assertSame('approved', $pendingPayout->fresh()->status);

        $this->withSession(['is_admin_authenticated' => true, 'admin_display_name' => 'Budi Santoso'])
            ->put(route('admin.disputes.resolve', $openDispute), [
                'decision'    => 'rejected',
                'admin_notes' => 'Ukuran sudah sesuai tabel cm di deskripsi produk.',
            ])
            ->assertRedirect();
        $this->assertSame('rejected', $openDispute->fresh()->status);
    }
}
