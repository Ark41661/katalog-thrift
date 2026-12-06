<?php
namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Partner;
use App\Models\Product;
use App\Models\UgcPhoto;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $featuredProducts = Product::with('partner')
            ->where('is_active', true)->where('is_sold', false)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->where('is_new_arrival', true)
            ->latest()->take(4)->get();

        $latestArticles = Article::where('is_published', true)
            ->latest('published_at')->take(3)->get();

        $featuredUgc = UgcPhoto::where('status', 'approved')
            ->where('is_featured', true)->latest()->take(6)->get();

        $totalPartners  = Partner::where('status', 'approved')->count();
        $totalProducts  = Product::whereHas('partner', fn($q) => $q->where('status', 'approved'))->where('is_active', true)->count();

        $rawHero = (string) config('catalog.landing_hero.image', '/images/thrifthub-hero.jpg');
        $heroImage = str_starts_with($rawHero, 'http')
            ? $rawHero
            : asset(ltrim($rawHero, '/'));

        $rawCover = (string) config('catalog.cover_image', '/images/thrifthub-hero.jpg');
        $coverImage = str_starts_with($rawCover, 'http')
            ? $rawCover
            : asset(ltrim($rawCover, '/'));

        return view('public.landing', [
            'storeName'        => config('catalog.store_name'),
            'storeTagline'     => config('catalog.store_tagline'),
            'socialLinks'      => config('catalog.social_links'),
            'whatsappNumber'   => config('catalog.whatsapp_number'),
            'coverImage'       => $coverImage,
            'featuredProducts' => $featuredProducts,
            'latestArticles'   => $latestArticles,
            'featuredUgc'      => $featuredUgc,
            'totalPartners'    => $totalPartners,
            'totalProducts'    => $totalProducts,
            'heroTitle'        => config('catalog.landing_hero.title'),
            'heroSubtitle'     => config('catalog.landing_hero.subtitle'),
            'heroCtaText'      => config('catalog.landing_hero.cta_text'),
            'heroImage'        => $heroImage,
            'activeNav'        => 'home',
        ]);
    }
}
