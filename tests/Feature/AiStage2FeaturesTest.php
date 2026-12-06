<?php

namespace Tests\Feature;

use App\Models\OrderDispute;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\UgcPhoto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiStage2FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function makeColoredPng(string $path, array $bgRgb, array $shapeRgb): void
    {
        $im = imagecreatetruecolor(120, 120);
        $bg = imagecolorallocate($im, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        $fg = imagecolorallocate($im, $shapeRgb[0], $shapeRgb[1], $shapeRgb[2]);
        imagefilledrectangle($im, 0, 0, 119, 119, $bg);
        imagefilledrectangle($im, 20, 45, 100, 95, $fg);
        imagepng($im, $path);
        imagedestroy($im);
    }

    public function test_visual_search_matches_real_pixels_and_cannot_be_fooled_by_filename(): void
    {
        config()->set('services.gemini.api_key', '');
        Storage::fake('public');

        $partnerUser = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $partnerUser->id,
            'store_name' => 'Visual Test Store',
            'store_slug' => 'visual-test-' . uniqid(),
            'status'     => 'approved',
        ]);

        // Create two visually distinct local images: a bright white/red shoe & a dark navy hoodie
        $shoeRel = 'products/test-shoe-' . uniqid() . '.png';
        $hoodieRel = 'products/test-hoodie-' . uniqid() . '.png';
        @mkdir(dirname(storage_path('app/public/' . $shoeRel)), 0777, true);
        $this->makeColoredPng(storage_path('app/public/' . $shoeRel), [245, 245, 245], [210, 40, 40]);
        $this->makeColoredPng(storage_path('app/public/' . $hoodieRel), [20, 28, 52], [35, 45, 80]);

        $shoe = Product::create([
            'partner_id'   => $partner->id,
            'slug'         => 'sepatu-af1-putih-test',
            'name'         => 'Sepatu Nike Air Force 1 Putih',
            'brand'        => 'Nike',
            'product_type' => 'shoes',
            'color'        => 'Putih',
            'price'        => 550000,
            'size'         => '42',
            'condition'    => '9/10',
            'description'  => 'Sepatu putih bersih.',
            'image'        => '/storage/' . $shoeRel,
            'image_path'   => $shoeRel,
            'is_active'    => true,
            'is_sold'      => false,
            'stock'        => 1,
        ]);

        Product::create([
            'partner_id'   => $partner->id,
            'slug'         => 'hoodie-navy-test',
            'name'         => 'Hoodie Dickies Biru Dongker',
            'brand'        => 'Dickies',
            'product_type' => 'hoodie',
            'color'        => 'Biru Dongker',
            'price'        => 235000,
            'size'         => 'L',
            'condition'    => '9/10',
            'description'  => 'Hoodie navy tebal.',
            'image'        => '/storage/' . $hoodieRel,
            'image_path'   => $hoodieRel,
            'is_active'    => true,
            'is_sold'      => false,
            'stock'        => 1,
        ]);

        // Spoof test: upload the SHOE pixels but rename the file to "hoodie-tipuan.png"!
        $spoofedUpload = new UploadedFile(
            storage_path('app/public/' . $shoeRel),
            'hoodie-tipuan.png',
            'image/png',
            null,
            true
        );

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Visual Search (Cari dari Foto)');

        $res = $this->postJson(route('ai.visual-search'), [
            'image' => $spoofedUpload,
        ]);

        @unlink(storage_path('app/public/' . $shoeRel));
        @unlink(storage_path('app/public/' . $hoodieRel));

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.detected.product_type', 'Sepatu')
            ->assertJsonPath('data.products.0.id', $shoe->id);

        $this->assertGreaterThanOrEqual(90, $res->json('data.products.0.similarity'));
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
