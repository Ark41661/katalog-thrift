<?php

namespace App\Http\Controllers;

use App\Models\Product;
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
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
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
}
