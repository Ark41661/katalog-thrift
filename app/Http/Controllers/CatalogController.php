<?php

namespace App\Http\Controllers;

use App\Models\Follower;
use App\Models\Partner;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function landing(): View
    {
        $newArrivals = Product::with('partner')
            ->where('is_active', true)->where('is_new_arrival', true)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->latest()->take(3)->get();

        return view('public.landing', [
            'storeName'      => config('catalog.store_name'),
            'storeTagline'   => config('catalog.store_tagline'),
            'socialLinks'    => config('catalog.social_links'),
            'coverImage'     => config('catalog.cover_image'),
            'newArrivals'    => $newArrivals,
        ]);
    }

    public function index(Request $request): View
    {
        $query = Product::with('partner')
            ->where('is_active', true)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'));

        if ($request->filled('q')) {
            $term = trim((string) $request->q);
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category'))    $query->where('product_type', $request->category);
        if ($request->filled('brand'))       $query->where('brand', $request->brand);
        if ($request->filled('partner'))     $query->where('partner_id', $request->partner);
        if ($request->filled('size'))        $query->where('size', $request->size);
        if ($request->filled('min_price'))   $query->where('price', '>=', (int) $request->min_price);
        if ($request->filled('max_price'))   $query->where('price', '<=', (int) $request->max_price);
        if ($request->filled('condition'))   $query->where('condition', $request->condition);
        if ($request->filled('availability')) {
            $request->availability === 'sold'
                ? $query->where('is_sold', true)
                : $query->where('is_sold', false);
        }
        if ($request->boolean('new_arrival')) $query->where('is_new_arrival', true);
        if ($request->boolean('washed'))      $query->where('is_washed', true);

        $sort = $request->get('sort', 'newest');
        match ($sort) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'views'      => $query->orderBy('total_views', 'desc'),
            default      => $query->latest(),
        };

        $products    = $query->paginate(12)->withQueryString();
        $newArrivals = Product::with('partner')
            ->where('is_active', true)->where('is_new_arrival', true)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->latest()->take(4)->get();

        $sizeOrder = ['XXS' => 1, 'XS' => 2, 'S' => 3, 'M' => 4, 'L' => 5, 'XL' => 6, 'XXL' => 7, '2XL' => 7, 'XXXL' => 8, '3XL' => 8, 'ALL SIZE' => 9, 'FREE SIZE' => 9];
        $allSizes  = Product::whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->where('is_active', true)
            ->whereNotNull('size')->where('size', '!=', '')
            ->distinct()->pluck('size')
            ->sortBy(fn($s) => [$sizeOrder[strtoupper(trim($s))] ?? 50, strtoupper($s)])
            ->values();

        $brandCounts = Product::whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->where('is_active', true)->whereNotNull('brand')->where('brand', '!=', '')
            ->selectRaw('brand, count(*) as total')
            ->groupBy('brand')
            ->orderBy('brand')
            ->pluck('total', 'brand');
        $allBrands = $brandCounts->keys()->values();

        $allConditions = Product::whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->where('is_active', true)->whereNotNull('condition')->where('condition', '!=', '')
            ->distinct()->orderByDesc('condition')->pluck('condition');
        $allPartners = Partner::where('status', 'approved')->orderBy('store_name')->get();

        $productTypes   = config('catalog.product_types', []);
        $categoryCounts = Product::whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->where('is_active', true)
            ->selectRaw('product_type, count(*) as total')
            ->groupBy('product_type')
            ->pluck('total', 'product_type');

        $memberUser  = Auth::guard('member')->user() ?? Auth::user();
        $wishlistIds = $memberUser ? $memberUser->wishlists()->pluck('product_id')->toArray() : [];

        return view('catalog.index', [
            'storeName'      => config('catalog.store_name'),
            'storeTagline'   => config('catalog.store_tagline'),
            'whatsappNumber' => config('catalog.whatsapp_number'),
            'catalogSeason'  => config('catalog.catalog_season'),
            'catalogTitle'   => config('catalog.catalog_title'),
            'socialLinks'    => config('catalog.social_links'),
            'coverImage'     => config('catalog.cover_image'),
            'products'       => $products,
            'newArrivals'    => $newArrivals,
            'allSizes'       => $allSizes,
            'allBrands'      => $allBrands,
            'brandCounts'    => $brandCounts,
            'allConditions'  => $allConditions,
            'allPartners'    => $allPartners,
            'productTypes'   => $productTypes,
            'categoryCounts' => $categoryCounts,
            'wishlistIds'    => $wishlistIds,
            'filters'        => $request->only(['q', 'category', 'brand', 'partner', 'size', 'min_price', 'max_price', 'condition', 'availability', 'new_arrival', 'washed', 'sort']),
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::with(['partner', 'reviews.user', 'variants', 'questions.user', 'images'])
            ->where('slug', $slug)->firstOrFail();

        $product->increment('total_views');

        $productTypes = config('catalog.product_types', []);
        $currentType  = $product->product_type ?? 'hoodie';
        $pairingTypes = $productTypes[$currentType]['pairing'] ?? [];

        if (!empty($pairingTypes)) {
            $pairings = Product::with('partner')
                ->where('is_active', true)->where('is_sold', false)
                ->where('slug', '!=', $slug)
                ->whereIn('product_type', $pairingTypes)
                ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
                ->inRandomOrder()->take(4)->get();
            $pairingLabel = 'Cocok Dipadukan: ' . collect($pairingTypes)->map(fn($t) => $productTypes[$t]['label'] ?? $t)->implode(' / ');
        } else {
            $pairings = Product::with('partner')
                ->where('is_active', true)->where('is_sold', false)
                ->where('slug', '!=', $slug)
                ->whereIn('product_type', ['hoodie', 'jacket', 'tshirt'])
                ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
                ->inRandomOrder()->take(4)->get();
            $pairingLabel = 'Outfit yang Cocok';
        }

        $relatedProducts = Product::with('partner')
            ->where('slug', '!=', $slug)->where('is_active', true)->where('is_sold', false)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->inRandomOrder()->take(3)->get();

        $userReview = auth()->check()
            ? $product->reviews->firstWhere('user_id', auth()->id())
            : null;

        $wishlistIds = auth()->check()
            ? auth()->user()->wishlists()->pluck('product_id')->toArray()
            : [];

        $isFollowingPartner = false;
        if (auth()->check() && $product->partner) {
            $isFollowingPartner = Follower::where('user_id', auth()->id())
                ->where('partner_id', $product->partner_id)
                ->exists();
        }

        return view('catalog.show', [
            'storeName'           => config('catalog.store_name'),
            'whatsappNumber'      => config('catalog.whatsapp_number'),
            'socialLinks'         => config('catalog.social_links'),
            'product'             => $product,
            'relatedProducts'     => $relatedProducts,
            'pairings'            => $pairings,
            'pairingLabel'        => $pairingLabel,
            'productTypes'        => $productTypes,
            'userReview'          => $userReview,
            'wishlistIds'         => $wishlistIds,
            'isFollowingPartner'  => $isFollowingPartner,
        ]);
    }

    public function trackWaClick(Request $request, string $slug)
    {
        $product = Product::where('slug', $slug)->firstOrFail();
        $product->increment('total_wa_clicks');

        if ($product->partner) {
            $product->partner->increment('total_wa_clicks');
            $product->partner->recalculateTier();
        }

        $storeName = $product->partner?->store_name ?? config('catalog.store_name');
        $size = $request->query('size', $product->size);
        $price = (int) $request->query('price', $product->price);
        $message = "Halo {$storeName}, saya ingin pesan {$product->name} ({$size}) harga Rp " . number_format($price, 0, ',', '.') . ". Mohon info stoknya ya.";
        $whatsappNumber = $product->partner?->whatsapp ?? config('catalog.whatsapp_number');

        return redirect()->away("https://wa.me/{$whatsappNumber}?text=" . urlencode($message));
    }

    public function lookbook(): View
    {
        // Curated outfits dari admin + mitra (Lookbook)
        $curatedOutfits = \App\Models\Outfit::with(['items.product.partner', 'partner'])
            ->where('is_active', true)
            ->latest()
            ->get();

        $savedOutfitIds = auth()->check()
            ? \App\Models\OutfitSave::where('user_id', auth()->id())->pluck('outfit_id')->toArray()
            : [];

        return view('catalog.lookbook', [
            'storeName'      => config('catalog.store_name'),
            'catalogSeason'  => config('catalog.catalog_season'),
            'socialLinks'    => config('catalog.social_links'),
            'whatsappNumber' => config('catalog.whatsapp_number'),
            'curatedOutfits' => $curatedOutfits,
            'savedOutfitIds' => $savedOutfitIds,
        ]);
    }

    public function about(): View
    {
        $totalProducts = Product::whereHas('partner', fn($q) => $q->where('status', 'approved'))->where('is_active', true)->count();
        $totalPartners = Partner::where('status', 'approved')->count();

        $featuredOutfit = \App\Models\Outfit::with(['items.product'])
            ->where('is_active', true)
            ->whereNotNull('cover_image')
            ->latest()
            ->first();

        return view('catalog.about', [
            'storeName'      => config('catalog.store_name'),
            'storeTagline'   => config('catalog.store_tagline'),
            'storeSince'     => config('catalog.store_since'),
            'storeLocation'  => config('catalog.store_location'),
            'whatsappNumber' => config('catalog.whatsapp_number'),
            'socialLinks'    => config('catalog.social_links'),
            'brandStory'     => config('catalog.brand_story', []),
            'heroImage'      => config('catalog.landing_hero.image'),
            'totalProducts'  => $totalProducts,
            'totalPartners'  => $totalPartners,
            'featuredOutfit' => $featuredOutfit,
            'activeNav'      => 'tentang',
        ]);
    }
}
