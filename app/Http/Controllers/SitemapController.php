<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Partner;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $staticUrls = [
            ['loc' => route('landing'),          'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('catalog.index'),    'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('catalog.lookbook'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('articles.index'),   'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('community.index'),  'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('partners.index'),   'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('catalog.about'),    'priority' => '0.6', 'changefreq' => 'monthly'],
        ];

        $products = Product::where('is_active', true)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->latest('updated_at')
            ->get(['slug', 'updated_at']);

        $articles = Article::where('is_published', true)
            ->latest('updated_at')
            ->get(['slug', 'updated_at']);

        $partners = Partner::where('status', 'approved')
            ->latest('updated_at')
            ->get(['store_slug', 'updated_at']);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($staticUrls as $item) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e($item['loc']) . "</loc>\n";
            $xml .= '    <changefreq>' . $item['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $item['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($products as $p) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('catalog.show', $p->slug)) . "</loc>\n";
            $xml .= '    <lastmod>' . $p->updated_at->toAtomString() . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($articles as $a) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('articles.show', $a->slug)) . "</loc>\n";
            $xml .= '    <lastmod>' . $a->updated_at->toAtomString() . "</lastmod>\n";
            $xml .= "    <changefreq>monthly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($partners as $partner) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('partners.show', $partner->store_slug)) . "</loc>\n";
            $xml .= '    <lastmod>' . $partner->updated_at->toAtomString() . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
