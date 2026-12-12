<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiUmkmAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_and_admin_sales_analytics_render_5_insights_exclude_cancelled_refunded_and_export_csv(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        $partnerUser = User::where('email', 'dimas@thrifthub.id')->firstOrFail();
        $partner = $partnerUser->partner;
        $product = Product::where('partner_id', $partner->id)->firstOrFail();
        $buyer = User::where('role', 'member')->firstOrFail();

        // Snapshot valid gross sales before adding cancelled & refunded noise orders
        $baselineInsights = \App\Http\Controllers\Partner\PartnerAnalyticsController::buildSalesInsights($partner->id);
        $baselineTotal = (float) $baselineInsights['salesByCategory']->sum('total_sales');

        foreach (['cancelled', 'refunded'] as $badStatus) {
            $badOrder = Order::create([
                'user_id'        => $buyer->id,
                'order_number'   => 'INV/TEST/' . strtoupper($badStatus),
                'status'         => $badStatus,
                'total_amount'   => 999000,
                'paid_at'        => now(),
                'recipient'      => 'Test Buyer',
                'phone'          => '08123456789',
                'address'        => 'Jl. Uji Coba',
                'city'           => 'Bandung',
                'province'       => 'Jawa Barat',
                'postal_code'    => '40111',
                'payment_method' => 'transfer',
            ]);

            OrderItem::create([
                'order_id'          => $badOrder->id,
                'product_id'        => $product->id,
                'product_name'      => $product->name,
                'product_price'     => 999000,
                'quantity'          => 1,
                'subtotal'          => 999000,
                'commission_amount' => 49950,
                'partner_earnings'  => 949050,
            ]);
        }

        // Cancelled & refunded orders MUST NOT inflate partner sales insights
        $afterInsights = \App\Http\Controllers\Partner\PartnerAnalyticsController::buildSalesInsights($partner->id);
        $this->assertEquals($baselineTotal, (float) $afterInsights['salesByCategory']->sum('total_sales'));

        // Partner Analytics UI renders 5 insights + CSV + AI button
        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.analytics'))
            ->assertOk()
            ->assertSee('1. Total Penjualan per Kategori')
            ->assertSee('2. Tren Penjualan Harian')
            ->assertSee('3. Top 5 Produk Terlaris (Unit)')
            ->assertSee('4. Top 5 Nilai Penjualan Tertinggi')
            ->assertSee('5. Pelanggan Paling Aktif')
            ->assertSee('Unduh CSV Transaksi')
            ->assertSee('Analisa Insight Bisnis AI');

        // Partner CSV export works and streams valid CSV
        $partnerCsv = $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.analytics.export-csv'));
        $partnerCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $partnerCsv->headers->get('content-type'));
        $this->assertStringContainsString('Nama Pelanggan', $partnerCsv->streamedContent());

        // Partner AI Business Insight (Smart Local)
        $aiInsightRes = $this->actingAs($partnerUser, 'partner')
            ->postJson(route('partner.analytics.ai-insight'));
        $aiInsightRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.engine', 'smart_local')
            ->assertJsonStructure([
                'ok',
                'data' => ['engine', 'highlight_metric', 'summary', 'recommendations'],
            ]);
        $this->assertCount(3, $aiInsightRes->json('data.recommendations'));

        // Admin Sales Report UI + CSV + AI Business Insight
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.sales.report'))
            ->assertOk()
            ->assertSee('Penjualan per Kategori')
            ->assertSee('Top 5 Produk Nilai Tertinggi')
            ->assertSee('Pelanggan Paling Aktif')
            ->assertSee('Unduh CSV');

        $adminCsv = $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.sales.export-csv'));
        $adminCsv->assertOk();
        $this->assertStringContainsString('Toko Mitra', $adminCsv->streamedContent());

        $adminInsight = $this->withSession(['is_admin_authenticated' => true])
            ->postJson(route('admin.sales.ai-insight'));
        $adminInsight->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_partner_ai_promo_caption_generator_works_and_enforces_idor_protection(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        $owner = User::where('email', 'dimas@thrifthub.id')->firstOrFail();
        $otherPartner = User::where('email', 'rina@thrifthub.id')->firstOrFail();
        $product = Product::where('partner_id', $owner->partner->id)->firstOrFail();

        // Products page renders Promo AI button
        $this->actingAs($owner, 'partner')
            ->get(route('partner.products.index'))
            ->assertOk()
            ->assertSee('Promo AI');

        // IDOR check: another partner cannot generate promo caption for Dimas's product
        $this->actingAs($otherPartner, 'partner')
            ->postJson(route('partner.products.ai-promo', $product), ['platform' => 'instagram'])
            ->assertForbidden();

        // Owner generates TikTok promo caption in Smart Local mode
        $localRes = $this->actingAs($owner, 'partner')
            ->postJson(route('partner.products.ai-promo', $product), [
                'platform' => 'tiktok',
                'tone'     => 'persuasif',
            ]);

        $localRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.engine', 'smart_local')
            ->assertJsonPath('data.platform', 'tiktok')
            ->assertJsonStructure([
                'ok',
                'data' => ['hook', 'caption', 'cta', 'hashtags', 'full_copy'],
            ]);
        $this->assertNotEmpty($localRes->json('data.hashtags'));

        // Owner generates Instagram caption in mocked Gemini mode
        config()->set('services.gemini.api_key', 'test-gemini-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'hook'     => 'Cuma 1 di ThriftHub, jangan sampai kehabisan!',
                                'caption'  => 'Item vintage original ini sudah dicuci dan siap langsung dipakai kuliah.',
                                'cta'      => 'Klik tautan dan nego aman sekarang!',
                                'hashtags' => ['#ThriftHub', '#ThriftBandung', '#OOTDKuliah'],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $geminiRes = $this->actingAs($owner, 'partner')
            ->postJson(route('partner.products.ai-promo', $product), [
                'platform' => 'instagram',
                'tone'     => 'santai',
            ]);

        $geminiRes->assertOk()
            ->assertJsonPath('data.engine', 'gemini')
            ->assertJsonPath('data.hook', 'Cuma 1 di ThriftHub, jangan sampai kehabisan!');
    }

    public function test_storefront_faq_assistant_answers_buyer_questions_and_suggests_stylist_for_outfits(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        // Catalog renders 3rd AI tab (Tanya Asisten FAQ 24 Jam)
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Tanya Asisten (FAQ 24 Jam)');

        // Buyer asks about Make an Offer / Nego
        $negoRes = $this->postJson(route('ai.assistant'), [
            'question' => 'Bagaimana cara tawar harga atau nego di ThriftHub?',
        ]);
        $negoRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.topic', 'Cara Tawar Harga (Make an Offer)');
        $this->assertStringContainsString('Checkout Harga Deal', (string) $negoRes->json('data.answer'));

        // Buyer asks about partner onboarding + fees (contains BOTH "mitra" and "bayar")
        $mitraRes = $this->postJson(route('ai.assistant'), [
            'question' => 'apa maksud mitranya apakah saya harus bayar atau bagaimana mekanismenya?',
        ]);
        $mitraRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.topic', 'Mekanisme & Biaya Gabung Mitra Toko');
        $this->assertStringContainsString('100% GRATIS', (string) $mitraRes->json('data.answer'));

        // Buyer asks for outfit recommendation -> flags suggest_stylist = true
        $outfitRes = $this->postJson(route('ai.assistant'), [
            'question' => 'Tolong rekomendasi outfit kuliah budget 350rb',
        ]);
        $outfitRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.suggest_stylist', true);
    }
}
