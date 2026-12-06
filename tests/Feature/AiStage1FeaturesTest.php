<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiStage1FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_ai_auto_listing_analyzes_photo_in_smart_local_and_gemini_mode(): void
    {
        $this->seed(DatabaseSeeder::class);
        $partnerUser = User::where('email', 'rina@thrifthub.id')->firstOrFail();

        // 1. UI renders AI Auto-Listing button on Create Product form
        $this->actingAs($partnerUser, 'partner')
            ->get(route('partner.products.create'))
            ->assertOk()
            ->assertSee('Isi Otomatis dengan AI');

        // 2. Smart Local fallback works without GEMINI_API_KEY
        config()->set('services.gemini.api_key', '');
        $fakePhoto = UploadedFile::fake()->image('dickies-hoodie-navy.jpg', 300, 300);

        $localRes = $this->actingAs($partnerUser, 'partner')
            ->postJson(route('partner.products.ai-analyze'), ['image' => $fakePhoto]);

        $localRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.engine', 'smart_local')
            ->assertJsonPath('data.brand', 'Dickies')
            ->assertJsonPath('data.product_type', 'hoodie');

        // 3. Gemini Vision mode works when GEMINI_API_KEY is configured
        config()->set('services.gemini.api_key', 'test-gemini-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'name'         => 'Jaket Kanvas Carhartt Cokelat',
                                'brand'        => 'Carhartt',
                                'product_type' => 'jacket',
                                'style_type'   => 'streetwear',
                                'color'        => 'Cokelat',
                                'size'         => 'L',
                                'condition'    => '9/10',
                                'price'        => 295000,
                                'chest_cm'     => 118,
                                'length_cm'    => 70,
                                'description'  => 'Jaket kanvas tebal warna cokelat klasik siap pakai.',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $geminiRes = $this->actingAs($partnerUser, 'partner')
            ->postJson(route('partner.products.ai-analyze'), [
                'image' => UploadedFile::fake()->image('sample.jpg', 200, 200),
            ]);

        $geminiRes->assertOk()
            ->assertJsonPath('data.engine', 'gemini')
            ->assertJsonPath('data.brand', 'Carhartt')
            ->assertJsonPath('data.product_type', 'jacket')
            ->assertJsonPath('data.price', 295000);
    }

    public function test_ai_stylist_recommends_real_in_stock_outfits_within_budget(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        // UI renders AI Stylist collapsible bar on Katalog
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('id="ai-stylist-panel"', false)
            ->assertSee('Carikan Outfit');

        // POST /ai/stylist parses budget, size, washed preference and returns real products
        $res = $this->postJson(route('ai.stylist'), [
            'prompt' => 'Cariin outfit kuliah santai ukuran L budget maksimal 450rb yang sudah dicuci',
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.budget_parsed', 450000);

        $data = $res->json('data');
        $this->assertNotEmpty($data['products']);
        $this->assertLessThanOrEqual(450000, $data['total_price']);
        foreach ($data['products'] as $p) {
            $this->assertTrue($p['is_washed']);
        }
    }

    public function test_ai_fit_advisor_evaluates_sizing_from_product_measurements(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        $hoodie = Product::where('slug', 'hoodie-dickies-biru-dongker')->firstOrFail();

        // UI renders AI Fit Advisor on Product Detail page
        $this->get(route('catalog.show', $hoodie->slug))
            ->assertOk()
            ->assertSee('id="ai-fit-advisor"', false)
            ->assertSee('Cek Kecocokan Ukuran (AI Fit Advisor)');

        // Average build 172cm / 68kg regular fit on 116cm chest hoodie -> Sangat Cocok
        $goodRes = $this->postJson(route('ai.fit-advisor', $hoodie->slug), [
            'height_cm'  => 172,
            'weight_kg'  => 68,
            'preference' => 'regular',
        ]);

        $goodRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.garment_chest', 116)
            ->assertJsonPath('data.tone', 'good');

        // Much larger build 185cm / 120kg on 116cm chest hoodie -> warning (kekecilan)
        $tightRes = $this->postJson(route('ai.fit-advisor', $hoodie->slug), [
            'height_cm'  => 185,
            'weight_kg'  => 120,
            'preference' => 'oversize',
        ]);

        $tightRes->assertOk()
            ->assertJsonPath('data.tone', 'warning');
    }
}
