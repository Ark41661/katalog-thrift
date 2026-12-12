<?php

namespace App\Http\Controllers;

use App\Models\OrderDispute;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\UgcPhoto;
use App\Services\ThriftAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function __construct(private readonly ThriftAiService $ai)
    {
    }

    /**
     * Partner AI Auto-Listing: analyze uploaded product photo and return form suggestions.
     */
    public function analyzePhoto(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,jfif,png,webp', 'max:8192'],
        ], [
            'image.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'image.max'   => 'Ukuran foto maksimal 8MB.',
        ]);

        $suggestion = $this->ai->analyzeProductPhoto($request->file('image'));

        return response()->json([
            'ok'   => true,
            'data' => $suggestion,
        ]);
    }

    /**
     * Public/Member AI Stylist: recommend real in-stock outfit combinations from natural text prompt.
     */
    public function stylist(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:300'],
        ]);

        $result = $this->ai->recommendOutfits($data['prompt']);

        return response()->json([
            'ok'   => true,
            'data' => $result,
        ]);
    }

    /**
     * Public/Member AI Fit Advisor: evaluate product sizing against buyer height, weight, and fit preference.
     */
    public function fitAdvisor(Request $request, string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'height_cm'  => ['required', 'integer', 'min:120', 'max:220'],
            'weight_kg'  => ['required', 'integer', 'min:30', 'max:180'],
            'preference' => ['required', 'in:pas,regular,oversize'],
        ]);

        $advice = $this->ai->adviseFit(
            $product,
            (int) $data['height_cm'],
            (int) $data['weight_kg'],
            $data['preference']
        );

        return response()->json([
            'ok'   => true,
            'data' => $advice,
        ]);
    }

    /**
     * Stage 2: Public Visual Search from uploaded inspiration image.
     */
    public function visualSearch(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,jfif,png,webp', 'max:8192'],
        ], [
            'image.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'image.max'   => 'Ukuran foto maksimal 8MB.',
        ]);

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->visualSearch($request->file('image')),
        ]);
    }

    /**
     * Stage 2: Public AI summary of a partner store's reviews.
     */
    public function partnerReviewSummary(string $slug): JsonResponse
    {
        $partner = Partner::where('store_slug', $slug)->where('status', 'approved')->firstOrFail();

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->summarizePartnerReviews($partner),
        ]);
    }

    /**
     * Stage 2: Partner AI pricing advice on a buyer's pending Make-an-Offer.
     */
    public function offerAdvice(ProductOffer $offer): JsonResponse
    {
        $partner = auth('partner')->user()?->partner;
        abort_if(!$partner || $offer->partner_id !== $partner->id, 403);

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->adviseOfferPrice($offer),
        ]);
    }

    /**
     * Stage 2: Admin AI safety & relevance check on a community UGC submission.
     */
    public function moderateUgc(UgcPhoto $ugc): JsonResponse
    {
        return response()->json([
            'ok'   => true,
            'data' => $this->ai->moderateUgc($ugc),
        ]);
    }

    /**
     * Stage 2: Admin AI priority & triage recommendation on an order dispute.
     */
    public function triageDispute(OrderDispute $dispute): JsonResponse
    {
        return response()->json([
            'ok'   => true,
            'data' => $this->ai->triageDispute($dispute),
        ]);
    }

    /**
     * Stage 3 (Minggu 5 UMKM): Public Storefront FAQ & Shopping Assistant.
     */
    public function faqAssistant(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:300'],
        ]);

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->answerStorefrontAssistant($data['question']),
        ]);
    }

    /**
     * Stage 3 (Minggu 5 UMKM): Partner AI Promo Caption Generator (Instagram/TikTok/WhatsApp).
     */
    public function partnerPromoCaption(Request $request, Product $product): JsonResponse
    {
        $partner = auth('partner')->user()?->partner;
        abort_if(!$partner || $product->partner_id !== $partner->id, 403);

        $data = $request->validate([
            'platform' => ['nullable', 'in:instagram,tiktok,whatsapp'],
            'tone'     => ['nullable', 'in:santai,persuasif,profesional'],
        ]);

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->generatePromoCaption(
                $product,
                $data['platform'] ?? 'instagram',
                $data['tone'] ?? 'santai'
            ),
        ]);
    }

    /**
     * Stage 3 (Minggu 3 & 5): Partner AI Business Insight from the 5 sales metrics.
     */
    public function partnerSalesInsights(): JsonResponse
    {
        $partner = auth('partner')->user()?->partner;
        abort_if(!$partner, 403);

        $insights = \App\Http\Controllers\Partner\PartnerAnalyticsController::buildSalesInsights($partner->id);

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->analyzeSalesInsights($insights, $partner->store_name),
        ]);
    }

    /**
     * Stage 3 (Minggu 3 & 5): Admin AI Business Insight from platform-wide 5 sales metrics.
     */
    public function adminSalesInsights(Request $request): JsonResponse
    {
        $insights = \App\Http\Controllers\Partner\PartnerAnalyticsController::buildSalesInsights(
            null,
            $request->input('date_from'),
            $request->input('date_to')
        );

        return response()->json([
            'ok'   => true,
            'data' => $this->ai->analyzeSalesInsights($insights, 'Platform ThriftHub'),
        ]);
    }
}
