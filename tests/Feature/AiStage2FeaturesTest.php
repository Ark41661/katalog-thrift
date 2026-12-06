<?php

namespace Tests\Feature;

use App\Models\OrderDispute;
use App\Models\Partner;
use App\Models\ProductOffer;
use App\Models\UgcPhoto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AiStage2FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_visual_search_finds_similar_products_from_uploaded_photo(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Visual Search (Cari dari Foto)');

        $res = $this->postJson(route('ai.visual-search'), [
            'image' => UploadedFile::fake()->image('nike-hoodie-streetwear.jpg', 300, 300),
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true);

        $products = $res->json('data.products');
        $this->assertNotEmpty($products);
        $this->assertArrayHasKey('similarity', $products[0]);
        $this->assertGreaterThanOrEqual(50, $products[0]['similarity']);
    }

    public function test_partner_review_summary_and_offer_price_advice_with_idor_protection(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        $bandung = Partner::where('store_slug', 'gudang-vintage-bandung')->firstOrFail();

        // Store page renders AI review summary button
        $this->get(route('partners.show', $bandung->store_slug))
            ->assertOk()
            ->assertSee('Ringkas Ulasan dengan AI');

        // Review summary endpoint returns structured Indonesian summary
        $sumRes = $this->postJson(route('ai.partner-reviews', $bandung->store_slug));
        $sumRes->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertGreaterThan(0, $sumRes->json('data.review_count'));
        $this->assertNotEmpty($sumRes->json('data.highlights'));

        // Partner offer advice works for owning partner (Dimas) and blocks other partner (Rina -> 403)
        $pendingOffer = ProductOffer::where('status', 'pending')->firstOrFail();
        $ownerUser = User::findOrFail($pendingOffer->partner->user_id);
        $otherPartner = User::where('email', 'rina@thrifthub.id')->firstOrFail();

        $this->actingAs($otherPartner, 'partner')
            ->postJson(route('partner.chat.offer.ai-advice', $pendingOffer))
            ->assertForbidden();

        $advRes = $this->actingAs($ownerUser, 'partner')
            ->postJson(route('partner.chat.offer.ai-advice', $pendingOffer));

        $advRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure([
                'ok',
                'data' => ['decision', 'tone', 'discount_pct', 'net_receive', 'suggested_counter', 'reason', 'suggested_reply'],
            ]);
    }

    public function test_admin_ai_ugc_moderation_and_dispute_priority_triage(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.gemini.api_key', '');

        $cleanUgc = UgcPhoto::where('status', 'pending')->firstOrFail();
        $spamUgc = UgcPhoto::create([
            'submitter_name' => 'Bot Promo',
            'photo'          => 'https://example.com/spam.jpg',
            'caption'        => 'Daftar slot gacor di https://bit.ly/spam123',
            'status'         => 'pending',
        ]);

        // Admin UGC page renders Cek AI button
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.ugc.index'))
            ->assertOk()
            ->assertSee('Cek AI');

        // Clean fashion UGC -> high safety score & Aman Disetujui
        $cleanRes = $this->withSession(['is_admin_authenticated' => true])
            ->postJson(route('admin.ugc.ai-check', $cleanUgc));
        $cleanRes->assertOk()
            ->assertJsonPath('data.tone', 'good');

        // Spam UGC -> warning & Sebaiknya Ditolak
        $spamRes = $this->withSession(['is_admin_authenticated' => true])
            ->postJson(route('admin.ugc.ai-check', $spamUgc));
        $spamRes->assertOk()
            ->assertJsonPath('data.tone', 'warning')
            ->assertJsonPath('data.recommendation', 'Sebaiknya Ditolak');

        // Admin Disputes page renders Analisa Prioritas AI button
        $openDispute = OrderDispute::where('status', 'open')->firstOrFail();
        $this->withSession(['is_admin_authenticated' => true])
            ->get(route('admin.disputes.index'))
            ->assertOk()
            ->assertSee('Analisa Prioritas AI');

        // Dispute triage returns priority & note template
        $triageRes = $this->withSession(['is_admin_authenticated' => true])
            ->postJson(route('admin.disputes.ai-triage', $openDispute));
        $triageRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.priority', 'Sedang')
            ->assertJsonStructure([
                'ok',
                'data' => ['priority', 'tone', 'action', 'reason', 'note_template'],
            ]);
    }
}
