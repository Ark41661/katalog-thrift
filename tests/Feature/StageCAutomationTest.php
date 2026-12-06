<?php

namespace Tests\Feature;

use App\Mail\OrderStatusMail;
use App\Mail\PayoutStatusMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Payout;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class StageCAutomationTest extends TestCase
{
    use RefreshDatabase;

    private function createPartner(string $name = 'Auto Store', float $commission = 5.0): array
    {
        $user = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $user->id,
            'store_name' => $name,
            'store_slug' => Str::slug($name) . '-' . uniqid(),
            'status'     => 'approved',
        ]);
        $partner->forceFill(['commission_rate' => $commission])->save();
        return [$user, $partner];
    }

    private function createOrder(User $buyer, Partner $partner, string $status = 'pending'): array
    {
        $product = Product::create([
            'partner_id'  => $partner->id,
            'slug'        => 'p-' . uniqid(),
            'name'        => 'Vintage Stussy Tee',
            'brand'       => 'Stussy',
            'price'       => 200000,
            'size'        => 'L',
            'condition'   => '9/10',
            'description' => 'Preloved tee.',
            'image'       => 'https://example.com/t.jpg',
            'is_active'   => true,
            'is_sold'     => true,
            'stock'       => 0,
        ]);

        $order = Order::create([
            'user_id'            => $buyer->id,
            'order_number'       => 'INV/20261206/' . strtoupper(Str::random(6)),
            'status'             => $status,
            'total_amount'       => 214000,
            'recipient'          => 'Pembeli Midtrans',
            'phone'              => '08123456789',
            'address'            => 'Jl. Merdeka 10',
            'city'               => 'Kota Bandung',
            'province'           => 'Jawa Barat',
            'postal_code'        => '40111',
            'shipping_method'    => 'ekspedisi',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'expedition_cost'    => 14000,
            'delivery_zone'      => 'jawa',
            'payment_method'     => 'transfer',
        ]);

        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $product->id,
            'product_name'  => $product->name,
            'product_price' => 200000,
            'quantity'      => 1,
            'subtotal'      => 200000,
        ]);

        return [$order, $product];
    }

    public function test_midtrans_snap_creation_and_signed_webhook_settlement_and_expire(): void
    {
        Mail::fake();

        $serverKey = 'SB-Mid-server-TESTKEY123';
        config([
            'services.midtrans.enabled'       => true,
            'services.midtrans.is_production' => false,
            'services.midtrans.server_key'    => $serverKey,
            'services.midtrans.client_key'    => 'SB-Mid-client-TESTKEY123',
        ]);

        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response([
                'token'        => 'snap-token-xyz',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-xyz',
            ], 201),
        ]);

        $buyer = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner('Midtrans Mitra', 10.0);
        [$order] = $this->createOrder($buyer, $partner, 'pending');

        // Order detail displays Midtrans button
        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bayar Sekarang via Midtrans');

        // Initiate Snap token
        $this->actingAs($buyer)
            ->postJson(route('orders.pay-midtrans', $order))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('snap_token', 'snap-token-xyz');

        $this->assertSame('snap-token-xyz', $order->fresh()->payment_snap_token);

        // Invalid signature MUST be rejected with 403
        $this->postJson(route('webhooks.midtrans'), [
            'order_id'           => $order->order_number,
            'status_code'        => '200',
            'gross_amount'       => '214000.00',
            'transaction_status' => 'settlement',
            'signature_key'      => 'forged-signature',
        ])->assertForbidden();

        // Valid SHA-512 settlement webhook marks order paid, credits partner commission, and emails buyer
        $gross = '214000.00';
        $sig = hash('sha512', $order->order_number . '200' . $gross . $serverKey);

        $this->postJson(route('webhooks.midtrans'), [
            'order_id'           => $order->order_number,
            'status_code'        => '200',
            'gross_amount'       => $gross,
            'transaction_status' => 'settlement',
            'transaction_id'     => 'tx-999',
            'signature_key'      => $sig,
        ])->assertOk();

        $order->refresh();
        $partner->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertEquals(180000.0, (float) $partner->total_earnings); // 200k - 10%
        Mail::assertSent(OrderStatusMail::class, fn($m) => $m->event === 'paid' && $m->hasTo($buyer->email));

        // Valid expire webhook cancels second pending order and restores stock
        [$order2, $prod2] = $this->createOrder($buyer, $partner, 'pending');
        $sig2 = hash('sha512', $order2->order_number . '202' . $gross . $serverKey);

        $this->postJson(route('webhooks.midtrans'), [
            'order_id'           => $order2->order_number,
            'status_code'        => '202',
            'gross_amount'       => $gross,
            'transaction_status' => 'expire',
            'signature_key'      => $sig2,
        ])->assertOk();

        $this->assertSame('cancelled', $order2->fresh()->status);
        $this->assertSame(1, $prod2->fresh()->stock);
        $this->assertFalse($prod2->fresh()->is_sold);
        Mail::assertSent(OrderStatusMail::class, fn($m) => $m->event === 'cancelled' && $m->hasTo($buyer->email));
    }

    public function test_transactional_emails_fire_on_shipped_order_and_payout_approval(): void
    {
        Mail::fake();

        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Email Mitra');
        [$order] = $this->createOrder($buyer, $partner, 'processed');

        // Partner ships order with tracking number => buyer receives shipped email
        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.orders.update-status', $order), [
                'tracking_number' => 'JNE11223344',
            ])
            ->assertRedirect();

        Mail::assertSent(OrderStatusMail::class, fn($m) => $m->event === 'shipped' && $m->hasTo($buyer->email));

        // Admin approves payout => partner receives PayoutStatusMail
        $payout = Payout::create([
            'partner_id'    => $partner->id,
            'payout_number' => 'PO/20261206/TEST01',
            'amount'        => 100000,
            'admin_fee'     => 5000,
            'net_amount'    => 95000,
            'status'        => 'pending',
            'bank_name'     => 'BCA',
            'bank_account'  => '123456789',
            'bank_holder'   => 'Email Mitra',
            'requested_at'  => now(),
        ]);

        $this->withSession(['is_admin_authenticated' => true])
            ->put(route('admin.payouts.approve', $payout))
            ->assertRedirect();

        Mail::assertSent(PayoutStatusMail::class, fn($m) => $m->event === 'approved' && $m->hasTo($partnerUser->email));
    }

    public function test_partner_default_bank_account_auto_fills_payout_create_form(): void
    {
        [$partnerUser, $partner] = $this->createPartner('Bank Default Store');

        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.profile.update'), [
                'store_name'   => 'Bank Default Store',
                'bank_name'    => 'Mandiri',
                'bank_account' => '1370001234567',
                'bank_holder'  => 'Rina Thrift',
            ])
            ->assertRedirect();

        $partner->refresh();
        $this->assertSame('Mandiri', $partner->bank_name);
        $this->assertSame('1370001234567', $partner->bank_account);

        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.payouts.create'))
            ->assertOk()
            ->assertSee('value="Mandiri"', false)
            ->assertSee('value="1370001234567"', false)
            ->assertSee('value="Rina Thrift"', false);
    }
}
