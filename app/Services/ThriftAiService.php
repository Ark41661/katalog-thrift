<?php

namespace App\Services;

use App\Models\OrderDispute;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\Review;
use App\Models\UgcPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Hybrid AI Engine for ThriftHub (Tahap 1 & 2):
 * - Uses Google Gemini Vision / Text (default: gemini-3.5-flash-lite with automatic fallback)
 *   when GEMINI_API_KEY is configured.
 * - Seamlessly falls back to a deterministic Pixel CV & Smart Local Engine when offline / unconfigured
 *   so live demos and storefront interactions never fail.
 */
class ThriftAiService
{
    public function hasGeminiKey(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    // ─── 1. AI AUTO-LISTING PRODUK DARI FOTO (MITRA TOKO) ──────────────────

    public function analyzeProductPhoto(UploadedFile $image): array
    {
        if ($this->hasGeminiKey()) {
            $ai = $this->callGeminiVisionListing($image);
            if ($ai !== null) {
                return array_merge($ai, ['engine' => 'gemini']);
            }
        }

        return array_merge($this->localAnalyzePhoto($image), ['engine' => 'smart_local']);
    }

    private function callGeminiVisionListing(UploadedFile $image): ?array
    {
        try {
            [$bytes, $mime] = $this->prepareImageForVision($image);
            if ($bytes === null) {
                return null;
            }

            $allowedTypes = implode(', ', array_keys(config('catalog.product_types', ['hoodie' => []])));
            $prompt = <<<PROMPT
Kamu adalah asisten kurator fashion thrift Indonesia di platform ThriftHub.
Analisa foto pakaian/produk thrift ini dan kembalikan HANYA JSON valid (tanpa markdown) dengan struktur persis:
{
  "name": "Nama produk singkat bahasa Indonesia sehari-hari (contoh: Hoodie Dickies Biru Dongker Tebal)",
  "brand": "Perkiraan brand jika terlihat atau 'Unbranded'",
  "product_type": "pilih SATU dari: {$allowedTypes}",
  "style_type": "pilih SATU dari: casual, streetwear, vintage, formal, sporty",
  "color": "Warna utama dalam bahasa Indonesia",
  "size": "Perkiraan ukuran umum (S/M/L/XL/All Size)",
  "condition": "Perkiraan kondisi visual misal 9/10 atau 8.5/10",
  "price": 185000,
  "chest_cm": 112,
  "length_cm": 70,
  "description": "Deskripsi 2-3 kalimat bahasa Indonesia santai, jujur, dan menarik untuk pembeli thrift."
}
PROMPT;

            $payload = [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mime,
                                'data'      => base64_encode($bytes),
                            ],
                        ],
                    ],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ];

            $data = $this->postGemini($payload);
            if (!is_array($data) || (empty($data['name']) && empty($data['product_type']))) {
                Log::warning('Gemini vision returned incomplete payload', ['keys' => is_array($data) ? array_keys($data) : null]);
                return null;
            }

            $validTypes = array_keys(config('catalog.product_types', []));
            $type = $this->normalizeProductType((string) ($data['product_type'] ?? ''), $validTypes);
            $typeLabels = config('catalog.product_types', []);
            $typeLabel = $typeLabels[$type]['label'] ?? ucfirst($type);
            $validStyles = ['casual', 'streetwear', 'vintage', 'formal', 'sporty'];
            $style = in_array(strtolower((string) ($data['style_type'] ?? '')), $validStyles, true)
                ? strtolower((string) $data['style_type'])
                : 'casual';
            $color = Str::limit(trim((string) ($data['color'] ?? 'Netral')), 40, '');
            $brand = Str::limit(trim((string) ($data['brand'] ?? 'Preloved Pilihan')), 60, '');
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $name = trim("{$typeLabel} {$brand} {$color}");
            }

            return [
                'name'         => Str::limit($name, 120, ''),
                'brand'        => $brand,
                'product_type' => $type,
                'style_type'   => $style,
                'color'        => $color,
                'size'         => Str::limit(trim((string) ($data['size'] ?? ($type === 'shoes' ? '42' : 'L'))), 20, ''),
                'condition'    => Str::limit(trim((string) ($data['condition'] ?? '9/10')), 20, ''),
                'price'        => max(35000, min(2500000, (int) ($data['price'] ?? 175000))),
                'chest_cm'     => isset($data['chest_cm']) && is_numeric($data['chest_cm']) ? max(40, min(160, (int) $data['chest_cm'])) : null,
                'length_cm'    => isset($data['length_cm']) && is_numeric($data['length_cm']) ? max(40, min(140, (int) $data['length_cm'])) : null,
                'description'  => trim((string) ($data['description'] ?? 'Produk thrift pilihan dengan kondisi terawat dan siap langsung dipakai.')),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini auto-listing fallback triggered', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function localAnalyzePhoto(UploadedFile $image): array
    {
        $rawName = strtolower(pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME));
        $cleanWords = preg_replace('/[^a-z0-9\s]/', ' ', $rawName);

        // Detect product type from filename keywords
        $typeMap = [
            'hoodie'  => ['hoodie', 'sweater', 'crewneck', 'fleece', 'pullover'],
            'jacket'  => ['jaket', 'jacket', 'denim', 'blazer', 'windbreaker', 'varsity', 'parka', 'coach'],
            'tshirt'  => ['kaos', 'tshirt', 'tee', 'rajut', 'knit'],
            'shirt'   => ['kemeja', 'shirt', 'flanel', 'flannel', 'oxford'],
            'pants'   => ['celana', 'chino', 'jeans', 'cargo', 'pants', 'trouser'],
            'shorts'  => ['pendek', 'shorts', 'boardshort'],
            'shoes'   => ['sepatu', 'shoes', 'sneaker', 'vans', 'converse', 'nike-af', 'jordan'],
            'bag'     => ['tas', 'bag', 'tote', 'sling', 'ransel'],
            'hat'     => ['topi', 'cap', 'hat', 'beanie'],
            'scarf'   => ['syal', 'scarf'],
        ];

        $detectedType = 'hoodie';
        foreach ($typeMap as $type => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($cleanWords, $kw)) {
                    $detectedType = $type;
                    break 2;
                }
            }
        }

        // Detect known thrift brands from filename
        $knownBrands = [
            'Dickies', 'Carhartt', 'Nike', 'Adidas', 'Stussy', 'Champion',
            'Uniqlo', 'Zara', 'H&M', 'Levis', 'Vans', 'Converse', 'New Era',
            'Mango', 'Guess', 'Polo', 'Ralph Lauren', 'The North Face', 'Patagonia',
        ];
        $detectedBrand = 'Vintage Pilihan';
        foreach ($knownBrands as $brand) {
            if (str_contains($cleanWords, strtolower($brand))) {
                $detectedBrand = $brand;
                break;
            }
        }

        // Sample dominant image color via GD if available
        $detectedColor = $this->sampleDominantColor($image->getRealPath());

        $typeLabels = [
            'hoodie' => 'Hoodie',
            'jacket' => 'Jaket',
            'tshirt' => 'Kaos',
            'shirt'  => 'Kemeja',
            'pants'  => 'Celana Panjang',
            'shorts' => 'Celana Pendek',
            'shoes'  => 'Sepatu',
            'bag'    => 'Tas',
            'hat'    => 'Topi',
            'scarf'  => 'Syal',
        ];
        $typeLabel = $typeLabels[$detectedType] ?? 'Pakaian';

        $priceHints = [
            'hoodie' => 215000,
            'jacket' => 265000,
            'tshirt' => 115000,
            'shirt'  => 145000,
            'pants'  => 165000,
            'shorts' => 110000,
            'shoes'  => 350000,
            'bag'    => 195000,
            'hat'    => 125000,
            'scarf'  => 135000,
        ];
        $suggestedPrice = $priceHints[$detectedType] ?? 175000;

        $style = in_array($detectedType, ['hoodie', 'jacket', 'shoes', 'hat'], true) ? 'streetwear' : 'casual';
        $isTop = in_array($detectedType, ['hoodie', 'jacket', 'tshirt', 'shirt'], true);

        $brandPart = $detectedBrand === 'Vintage Pilihan' ? 'Preloved' : $detectedBrand;
        $name = trim("{$typeLabel} {$brandPart} {$detectedColor}");

        return [
            'name'         => $name,
            'brand'        => $detectedBrand,
            'product_type' => $detectedType,
            'style_type'   => $style,
            'color'        => $detectedColor,
            'size'         => in_array($detectedType, ['hat', 'bag', 'scarf'], true) ? 'All Size' : ($detectedType === 'shoes' ? '42' : 'L'),
            'condition'    => '9/10',
            'price'        => $suggestedPrice,
            'chest_cm'     => $isTop ? 114 : null,
            'length_cm'    => $isTop ? 70 : ($detectedType === 'pants' ? 98 : null),
            'description'  => "{$typeLabel} warna {$detectedColor} kondisi terawat 9/10. Bahan nyaman dipakai harian, jahitan masih rapi, sudah dicek detail sebelum tayang dan siap langsung dipakai.",
        ];
    }

    private function sampleDominantColor(string $path): string
    {
        if (!extension_loaded('gd') || !file_exists($path)) {
            return 'Netral';
        }

        $info = @getimagesize($path);
        if (!$info) {
            return 'Netral';
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default        => false,
        };

        if (!$src) {
            return 'Netral';
        }

        // Sample center 50% crop (where the garment usually is)
        $w = imagesx($src);
        $h = imagesy($src);
        $rSum = 0; $gSum = 0; $bSum = 0; $count = 0;
        $stepX = max(1, (int) floor($w / 16));
        $stepY = max(1, (int) floor($h / 16));

        for ($x = (int) ($w * 0.25); $x < (int) ($w * 0.75); $x += $stepX) {
            for ($y = (int) ($h * 0.25); $y < (int) ($h * 0.75); $y += $stepY) {
                $rgb = imagecolorat($src, $x, $y);
                $rSum += ($rgb >> 16) & 0xFF;
                $gSum += ($rgb >> 8) & 0xFF;
                $bSum += $rgb & 0xFF;
                $count++;
            }
        }
        imagedestroy($src);

        if ($count === 0) {
            return 'Netral';
        }

        $r = $rSum / $count;
        $g = $gSum / $count;
        $b = $bSum / $count;
        $brightness = ($r + $g + $b) / 3;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $sat = $max > 0 ? ($max - $min) / $max : 0;

        if ($brightness < 58) return 'Hitam';
        if ($brightness > 215 && $sat < 0.14) return 'Putih';
        if ($sat < 0.16) return $brightness > 140 ? 'Abu-Abu Muda' : 'Abu-Abu';
        if ($r > $g + 35 && $r > $b + 35) return $brightness < 120 ? 'Merah Marun' : 'Merah';
        if ($b > $r + 25 && $b > $g + 10) return $brightness < 110 ? 'Biru Dongker' : 'Biru Denim';
        if ($g > $r + 15 && $g > $b + 15) return 'Hijau Army';
        if ($r > 150 && $g > 120 && $b < 110) return $brightness > 175 ? 'Krem' : 'Cokelat';

        return 'Netral';
    }

    // ─── 2. AI STYLIST & PENCARI OUTFIT SESUAI BUDGET (PEMBELI) ────────────

    public function recommendOutfits(string $userPrompt): array
    {
        $catalog = Product::with('partner')
            ->where('is_active', true)
            ->where('is_sold', false)
            ->where('stock', '>', 0)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->orderByDesc('total_views')
            ->take(40)
            ->get();

        if ($catalog->isEmpty()) {
            return [
                'engine'        => 'smart_local',
                'stylist_note'  => 'Saat ini belum ada produk aktif yang tersedia di katalog.',
                'total_price'   => 0,
                'budget_parsed' => null,
                'products'      => [],
            ];
        }

        $parsed = $this->parseStylistIntent($userPrompt);

        if ($this->hasGeminiKey()) {
            $aiResult = $this->callGeminiStylist($userPrompt, $catalog, $parsed);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        return $this->localRecommendOutfits($userPrompt, $catalog, $parsed);
    }

    private function parseStylistIntent(string $text): array
    {
        $lower = strtolower($text);

        // Parse budget (e.g. "350rb", "350k", "350.000", "500 ribu", "1 juta")
        $budget = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt)/i', $lower, $m)) {
            $budget = (int) round((float) str_replace(',', '.', $m[1]) * 1_000_000);
        } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(rb|ribu|k)\b/i', $lower, $m)) {
            $budget = (int) round((float) str_replace(',', '.', $m[1]) * 1_000);
        } elseif (preg_match('/(?:budget|maks|maksimal|dibawah|under|rp\.?)\s*(\d{2,3}[.,]\d{3}|\d{5,7})/i', $lower, $m)) {
            $budget = (int) preg_replace('/\D/', '', $m[1]);
        }

        // Parse size
        $size = null;
        if (preg_match('/\b(?:ukuran|size|sz)\s*(xxs|xs|s|m|l|xl|xxl|2xl|3xl|\d{2})\b/i', $lower, $m)) {
            $size = strtoupper($m[1]);
        }

        // Washed preference
        $washedOnly = (bool) preg_match('/\b(dicuci|laundry|siap pakai|bersih|wangi)\b/i', $lower);

        // Occasion / vibe
        $occasion = 'casual';
        if (preg_match('/\b(ngantor|kerja|kantor|wawancara|interview|formal|kondangan|rapi|presentasi)\b/i', $lower)) {
            $occasion = 'formal';
        } elseif (preg_match('/\b(street|nongkrong|hangout|skate|hype|keren|skena)\b/i', $lower)) {
            $occasion = 'streetwear';
        } elseif (preg_match('/\b(kuliah|ngampus|kampus|santai|harian|daily)\b/i', $lower)) {
            $occasion = 'kuliah';
        } elseif (preg_match('/\b(hujan|dingin|malam|motor|motoran|gunung)\b/i', $lower)) {
            $occasion = 'dingin';
        }

        // Specific requested types
        $wantedTypes = [];
        $typeKeywords = [
            'hoodie' => ['hoodie', 'sweater'],
            'jacket' => ['jaket', 'jacket', 'blazer', 'denim'],
            'tshirt' => ['kaos', 'tshirt', 'rajut'],
            'shirt'  => ['kemeja', 'oxford'],
            'pants'  => ['celana', 'chino', 'jeans'],
            'shoes'  => ['sepatu', 'sneaker', 'vans', 'nike'],
            'hat'    => ['topi', 'cap'],
            'bag'    => ['tas', 'bag'],
            'scarf'  => ['syal', 'scarf'],
        ];
        foreach ($typeKeywords as $type => $kws) {
            foreach ($kws as $kw) {
                if (str_contains($lower, $kw)) {
                    $wantedTypes[] = $type;
                    break;
                }
            }
        }

        return [
            'budget'       => $budget,
            'size'         => $size,
            'washed_only'  => $washedOnly,
            'occasion'     => $occasion,
            'wanted_types' => array_values(array_unique($wantedTypes)),
        ];
    }

    private function callGeminiStylist(string $userPrompt, $catalog, array $parsed): ?array
    {
        try {
            $items = $catalog->map(fn(Product $p) => [
                'id'        => $p->id,
                'name'      => $p->name,
                'type'      => $p->product_type,
                'brand'     => $p->brand,
                'size'      => $p->size,
                'price'     => (int) $p->price,
                'washed'    => (bool) $p->is_washed,
                'condition' => $p->condition,
            ])->values()->all();

            $catalogJson = json_encode($items, JSON_UNESCAPED_UNICODE);
            $prompt = <<<PROMPT
Kamu adalah AI Stylist ThriftHub Indonesia.
Permintaan pembeli: "{$userPrompt}"

Daftar produk aktif ThriftHub (HANYA boleh pilih ID dari daftar ini):
{$catalogJson}

Pilih 2 sampai 3 produk yang saling cocok (misal atasan + bawahan/sepatu/aksesori), usahakan total harga tidak melebihi budget jika pembeli menyebut budget, dan patuhi filter ukuran/sudah dicuci bila diminta.
Kembalikan HANYA JSON valid:
{
  "product_ids": [1, 2],
  "stylist_note": "Penjelasan singkat 2-3 kalimat bahasa Indonesia santai kenapa kombinasi ini cocok."
}
PROMPT;

            $data = $this->postGemini([
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if (!is_array($data) || empty($data['product_ids']) || !is_array($data['product_ids'])) {
                return null;
            }

            $catalogById = $catalog->keyBy('id');
            $picked = collect($data['product_ids'])
                ->map(fn($id) => $catalogById->get((int) $id))
                ->filter()
                ->unique('id')
                ->take(4)
                ->values();

            if ($picked->isEmpty()) {
                return null;
            }

            return [
                'engine'        => 'gemini',
                'stylist_note'  => trim((string) ($data['stylist_note'] ?? 'Ini kombinasi outfit pilihan yang pas dengan gayamu!')),
                'total_price'   => (int) $picked->sum('price'),
                'budget_parsed' => $parsed['budget'],
                'products'      => $picked->map(fn(Product $p) => $this->formatProductCard($p))->all(),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini stylist fallback triggered', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function localRecommendOutfits(string $userPrompt, $catalog, array $parsed): array
    {
        $pool = $catalog;

        if ($parsed['washed_only']) {
            $washedPool = $pool->filter(fn(Product $p) => (bool) $p->is_washed);
            if ($washedPool->isNotEmpty()) {
                $pool = $washedPool;
            }
        }

        // Score every product against user intent
        $occasionTypes = match ($parsed['occasion']) {
            'formal'     => ['shirt', 'pants', 'jacket', 'bag'],
            'streetwear' => ['hoodie', 'jacket', 'shoes', 'hat', 'tshirt'],
            'dingin'     => ['hoodie', 'jacket', 'pants', 'scarf'],
            default      => ['hoodie', 'tshirt', 'shirt', 'pants', 'shoes'],
        };

        $scored = $pool->map(function (Product $p) use ($parsed, $occasionTypes, $userPrompt) {
            $score = 10;
            if ($parsed['size'] && strtoupper((string) $p->size) === $parsed['size']) {
                $score += 45;
            } elseif ($parsed['size'] && in_array(strtoupper((string) $p->size), ['ALL SIZE', 'ONE SIZE'], true)) {
                $score += 18;
            }
            if (in_array($p->product_type, $parsed['wanted_types'], true)) {
                $score += 40;
            }
            if (in_array($p->product_type, $occasionTypes, true)) {
                $score += 22;
            }
            if ($p->is_washed) {
                $score += 8;
            }
            if (str_contains(strtolower($userPrompt), strtolower((string) $p->brand))) {
                $score += 35;
            }
            if ($parsed['budget'] && $p->price <= $parsed['budget']) {
                $score += 15;
            }
            return ['product' => $p, 'score' => $score];
        })->sortByDesc('score')->values();

        // Pick complementary slots (avoid duplicate product_type so it forms a real outfit!)
        $picked = collect();
        $usedTypes = [];
        $runningTotal = 0;
        $budget = $parsed['budget'];

        foreach ($scored as $row) {
            /** @var Product $p */
            $p = $row['product'];
            if (in_array($p->product_type, $usedTypes, true)) {
                continue;
            }
            if ($budget && ($runningTotal + $p->price) > $budget && $picked->isNotEmpty()) {
                continue;
            }
            if ($budget && $p->price > $budget && $picked->isEmpty()) {
                // Keep searching for an affordable first item
                continue;
            }

            $picked->push($p);
            $usedTypes[] = $p->product_type;
            $runningTotal += (int) $p->price;

            if ($picked->count() >= 3) {
                break;
            }
        }

        // If strict budget yielded 0 items, pick the most affordable matching item
        if ($picked->isEmpty()) {
            $cheapest = $pool->sortBy('price')->take(2);
            $picked = $cheapest->values();
            $runningTotal = (int) $picked->sum('price');
        }

        $occasionText = match ($parsed['occasion']) {
            'formal'     => 'gaya rapi untuk ngantor atau acara resmi',
            'streetwear' => 'gaya streetwear harian yang santai',
            'dingin'     => 'cuaca dingin atau motoran malam',
            'kuliah'     => 'gaya kuliah yang nyaman dan simpel',
            default      => 'gaya harian yang fleksibel',
        };

        $extras = [];
        if ($parsed['size']) $extras[] = "ukuran {$parsed['size']}";
        if ($parsed['washed_only']) $extras[] = 'sudah dicuci siap pakai';
        if ($budget) $extras[] = 'target budget Rp ' . number_format($budget, 0, ',', '.');
        $extraNote = !empty($extras) ? ' (' . implode(', ', $extras) . ')' : '';

        $note = "Untuk {$occasionText}{$extraNote}, saya pilihkan {$picked->count()} item yang saling cocok dengan total Rp "
            . number_format($runningTotal, 0, ',', '.')
            . '. Semua item sedang tersedia dan bisa langsung kamu lihat detailnya di bawah ini.';

        return [
            'engine'        => 'smart_local',
            'stylist_note'  => $note,
            'total_price'   => $runningTotal,
            'budget_parsed' => $budget,
            'products'      => $picked->map(fn(Product $p) => $this->formatProductCard($p))->all(),
        ];
    }

    private function formatProductCard(Product $p): array
    {
        return [
            'id'        => $p->id,
            'name'      => $p->name,
            'brand'     => $p->brand,
            'size'      => $p->size,
            'price'     => (int) $p->price,
            'price_fmt' => 'Rp ' . number_format((int) $p->price, 0, ',', '.'),
            'condition' => $p->condition,
            'is_washed' => (bool) $p->is_washed,
            'store'     => $p->partner?->store_name ?? 'Mitra ThriftHub',
            'image_url' => $p->image_url,
            'url'       => route('catalog.show', $p->slug),
        ];
    }

    // ─── 3. AI FIT ADVISOR / CEK KECOCOKAN UKURAN (PEMBELI) ────────────────

    public function adviseFit(Product $product, int $heightCm, int $weightKg, string $preference = 'regular'): array
    {
        // Anthropometric body chest circumference estimation (cm)
        $bmi = $weightKg / max(1.0, pow($heightCm / 100, 2));
        $estimatedBodyChest = (int) round(64 + ($weightKg * 0.44) + max(0, ($bmi - 22) * 1.1));
        $estimatedBodyChest = max(78, min(132, $estimatedBodyChest));

        // Resolve garment chest circumference (handle both half-width LD 48-72cm and full circumference 90-145cm)
        $rawChest = $product->chest_cm ? (int) $product->chest_cm : null;
        if ($rawChest !== null) {
            $garmentChest = $rawChest <= 75 ? $rawChest * 2 : $rawChest;
            $sourceNote = "Berdasarkan pengukuran asli produk (lingkar dada ~{$garmentChest} cm).";
        } else {
            $sizeDefaults = [
                'XXS' => 92, 'XS' => 96, 'S' => 102, 'M' => 108,
                'L' => 116, 'XL' => 124, 'XXL' => 130, '2XL' => 130, '3XL' => 136,
            ];
            $key = strtoupper(trim((string) $product->size));
            $garmentChest = $sizeDefaults[$key] ?? 112;
            $sourceNote = "Estimasi berdasarkan standar ukuran {$product->size} (lingkar dada ~{$garmentChest} cm).";
        }

        $isOuter = in_array($product->product_type, ['hoodie', 'jacket'], true);
        $ease = $garmentChest - $estimatedBodyChest;

        // Desired ease range based on preference & garment type
        [$minIdeal, $maxIdeal] = match ($preference) {
            'pas'      => $isOuter ? [8, 16]  : [4, 12],
            'oversize' => $isOuter ? [18, 30] : [14, 26],
            default    => $isOuter ? [12, 22] : [8, 18],
        };

        if ($ease < ($minIdeal - 6)) {
            $verdict = 'Cenderung Kekecilan';
            $tone = 'warning';
            $detail = "Perkiraan lingkar dadamu sekitar {$estimatedBodyChest} cm, sedangkan baju ini sekitar {$garmentChest} cm (kelonggaran hanya {$ease} cm). Kemungkinan terasa sempit di dada atau bahu.";
        } elseif ($ease < $minIdeal) {
            $verdict = 'Pas Ketat (Slim Fit)';
            $tone = 'info';
            $detail = "Lingkar dadamu sekitar {$estimatedBodyChest} cm dibanding baju {$garmentChest} cm (kelonggaran +{$ease} cm). Masih muat, tapi jatuhnya lebih ketat dari preferensi '{$preference}'.";
        } elseif ($ease <= $maxIdeal) {
            $verdict = 'Sangat Cocok';
            $tone = 'good';
            $detail = "Pas banget! Lingkar dadamu (~{$estimatedBodyChest} cm) punya kelonggaran ideal +{$ease} cm dengan baju ini ({$garmentChest} cm) — nyaman sesuai gaya '{$preference}' yang kamu pilih.";
        } elseif ($ease <= ($maxIdeal + 10)) {
            $verdict = 'Agak Longgar (Oversize)';
            $tone = 'good';
            $detail = "Dengan kelonggaran +{$ease} cm (badan ~{$estimatedBodyChest} cm vs baju {$garmentChest} cm), jatuhnya akan santai dan sedikit oversize—masih keren buat gaya thrift harian.";
        } else {
            $verdict = 'Terlalu Besar';
            $tone = 'warning';
            $detail = "Kelonggaran sekitar +{$ease} cm cukup jauh untuk tinggi {$heightCm} cm / berat {$weightKg} kg. Pertimbangkan satu ukuran lebih kecil kecuali memang suka potongan sangat gombrong.";
        }

        // Optional length check
        $lengthNote = null;
        if ($product->length_cm && in_array($product->product_type, ['hoodie', 'jacket', 'tshirt', 'shirt'], true)) {
            $idealLen = (int) round($heightCm * 0.405);
            $diffLen = (int) $product->length_cm - $idealLen;
            $lengthNote = match (true) {
                $diffLen < -5 => "Panjang baju {$product->length_cm} cm akan jatuh sedikit crop (di atas pinggul).",
                $diffLen > 6  => "Panjang baju {$product->length_cm} cm akan jatuh agak panjang menutup pinggul.",
                default       => "Panjang baju {$product->length_cm} cm pas proporsional untuk tinggi {$heightCm} cm.",
            };
        }

        $engine = 'smart_local';
        if ($this->hasGeminiKey()) {
            $enhanced = $this->callGeminiFitPolish($product, $heightCm, $weightKg, $preference, $verdict, $detail, $lengthNote);
            if ($enhanced !== null) {
                $detail = $enhanced;
                $engine = 'gemini';
            }
        }

        return [
            'engine'               => $engine,
            'verdict'              => $verdict,
            'tone'                 => $tone,
            'estimated_body_chest' => $estimatedBodyChest,
            'garment_chest'        => $garmentChest,
            'ease_cm'              => $ease,
            'summary'              => $detail,
            'length_note'          => $lengthNote,
            'source_note'          => $sourceNote,
        ];
    }

    private function callGeminiFitPolish(
        Product $product,
        int $heightCm,
        int $weightKg,
        string $preference,
        string $verdict,
        string $baseDetail,
        ?string $lengthNote
    ): ?string {
        try {
            $prompt = "Sebagai asisten fitting baju thrift Indonesia, tulis ulang saran ukuran ini menjadi 2 kalimat ramah, natural, dan jelas dalam bahasa Indonesia tanpa mengubah fakta angka:\n"
                . "Produk: {$product->name} (Ukuran {$product->size})\n"
                . "Pembeli: Tinggi {$heightCm} cm, Berat {$weightKg} kg, Gaya: {$preference}\n"
                . "Hasil analisa: {$verdict}. {$baseDetail} " . ($lengthNote ?? '')
                . "\nKembalikan JSON valid: {\"summary\": \"...\"}";

            $data = $this->postGemini([
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ]);

            $text = trim((string) ($data['summary'] ?? ''));
            return $text !== '' ? $text : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ─── 4. VISUAL SEARCH: CARI PRODUK MIRIP FOTO (PIXEL CV + GEMINI VISION) ─

    public function visualSearch(UploadedFile $image): array
    {
        $catalog = Product::with('partner')
            ->where('is_active', true)
            ->where('is_sold', false)
            ->where('stock', '>', 0)
            ->whereHas('partner', fn($q) => $q->where('status', 'approved'))
            ->get();

        // NEVER trust client filename! Analyze actual image pixels (+ Gemini Vision if configured).
        $queryFp = $this->extractVisualFingerprintFromFile($image->getRealPath());
        $queryColor = $this->sampleDominantColor($image->getRealPath());

        $visionAttrs = null;
        $engine = 'pixel_cv';
        if ($this->hasGeminiKey()) {
            $visionAttrs = $this->callGeminiVisionListing($image);
            if ($visionAttrs !== null) {
                $engine = 'gemini_vision';
            }
        }

        if ($catalog->isEmpty()) {
            return [
                'engine'   => $engine,
                'detected' => [
                    'product_type' => $visionAttrs['product_type'] ?? 'Terdeteksi dari Pixel',
                    'color'        => $visionAttrs['color'] ?? $queryColor,
                    'style_type'   => $visionAttrs['style_type'] ?? 'Visual',
                    'brand'        => $visionAttrs['brand'] ?? null,
                ],
                'summary'  => 'Belum ada produk aktif yang tersedia di katalog untuk dicocokkan.',
                'products' => [],
            ];
        }

        // Pre-warm uncached external product thumbnails in parallel over IPv4 so pixel CV is fast
        $this->warmProductVisualFingerprints($catalog);

        $targetType  = strtolower((string) ($visionAttrs['product_type'] ?? ''));
        $targetColor = strtolower((string) ($visionAttrs['color'] ?? $queryColor));
        $targetStyle = strtolower((string) ($visionAttrs['style_type'] ?? ''));
        $targetBrand = strtolower((string) ($visionAttrs['brand'] ?? ''));

        $ranked = $catalog->map(function (Product $p) use ($queryFp, $visionAttrs, $targetType, $targetColor, $targetStyle, $targetBrand) {
            $prodFp = $this->getProductVisualFingerprint($p);
            $pixelSim = ($queryFp && $prodFp) ? $this->compareVisualFingerprints($queryFp, $prodFp) : null;

            // Semantic bonus ONLY from real Gemini Vision (never from filename!)
            $semanticScore = null;
            if ($visionAttrs !== null) {
                $s = 40.0;
                if ($targetType !== '' && strtolower((string) $p->product_type) === $targetType) {
                    $s += 38.0;
                }
                $pColor = strtolower((string) $p->color);
                if ($targetColor !== '' && $pColor !== '' && (str_contains($pColor, $targetColor) || str_contains($targetColor, $pColor))) {
                    $s += 12.0;
                }
                if ($targetStyle !== '' && strtolower((string) $p->style_type) === $targetStyle) {
                    $s += 5.0;
                }
                if ($targetBrand !== '' && !in_array($targetBrand, ['unbranded', 'vintage pilihan'], true) && str_contains(strtolower((string) $p->brand), $targetBrand)) {
                    $s += 5.0;
                }
                $semanticScore = min(99.0, $s);
            }

            if ($pixelSim !== null && $semanticScore !== null) {
                // Fuse real pixel similarity + Gemini Vision semantics:
                // - Exact/near-identical catalog photo (pixelSim >= 88%) keeps strong pixel weight
                // - Different photo from web/Pinterest leans heavily on Gemini Vision category/brand/color semantics
                $combined = $pixelSim >= 88.0
                    ? ($pixelSim * 0.72 + $semanticScore * 0.28)
                    : ($pixelSim * 0.30 + $semanticScore * 0.70);
            } elseif ($pixelSim !== null) {
                // Pure pixel computer vision + dominant color tie-breaker
                $pColor = strtolower((string) $p->color);
                $colorBonus = ($targetColor !== '' && $pColor !== '' && (str_contains($pColor, $targetColor) || str_contains($targetColor, $pColor))) ? 4.0 : 0.0;
                $combined = min(99.0, $pixelSim + $colorBonus);
            } elseif ($semanticScore !== null) {
                $combined = $semanticScore;
            } else {
                // Offline fallback without GD/image fetch: compare dominant color only (never filename)
                $pColor = strtolower((string) $p->color);
                $combined = ($targetColor !== '' && $pColor !== '' && (str_contains($pColor, $targetColor) || str_contains($targetColor, $pColor))) ? 72.0 : 50.0;
            }

            return [
                'product'    => $p,
                'similarity' => (int) round(max(35, min(99, $combined))),
                'pixel_sim'  => $pixelSim,
            ];
        })->sortByDesc('similarity')->take(4)->values();

        $topMatch = $ranked->first();
        $typeLabels = config('catalog.product_types', []);

        // Derive detected category from Gemini Vision OR from high-confidence top pixel match (never filename!)
        $inferredTypeKey = $visionAttrs['product_type']
            ?? (($topMatch && ($topMatch['pixel_sim'] ?? 0) >= 68.0) ? $topMatch['product']->product_type : null);
        $detectedTypeLabel = $inferredTypeKey
            ? ($typeLabels[$inferredTypeKey]['label'] ?? ucfirst((string) $inferredTypeKey))
            : 'Analisa Visual Pixel';
        $detectedColor = $visionAttrs['color'] ?? $queryColor;
        $detectedStyle = !empty($visionAttrs['style_type'])
            ? ucfirst((string) $visionAttrs['style_type'])
            : ($topMatch && ($topMatch['pixel_sim'] ?? 0) >= 68.0 ? 'Cocok Visual' : 'Warna & Struktur');

        $modeHint = $engine === 'gemini_vision'
            ? "Analisa Gemini Vision & kemiripan pixel mendeteksi {$detectedTypeLabel} bernuansa {$detectedColor}."
            : "Analisa kemiripan pixel & warna (tanpa membaca nama file) mencocokkan foto kamu dengan {$ranked->count()} produk paling mirip — teratas: {$detectedTypeLabel} ({$detectedColor}).";

        return [
            'engine'   => $engine,
            'detected' => [
                'product_type' => $detectedTypeLabel,
                'color'        => $detectedColor,
                'style_type'   => $detectedStyle,
                'brand'        => $visionAttrs['brand'] ?? null,
            ],
            'summary'  => $modeHint,
            'products' => $ranked->map(function ($row) {
                $card = $this->formatProductCard($row['product']);
                $card['similarity'] = $row['similarity'];
                return $card;
            })->all(),
        ];
    }

    /**
     * Extract a real pixel-based visual fingerprint (ignoring filename completely):
     * - 64-bit structural perceptual dHash (9x8 grayscale gradient)
     * - 64-cell (8x8) spatial RGB vector (192 floats)
     * - 64-bin (4x4x4) normalized RGB color histogram
     */
    private function extractVisualFingerprintFromFile(string $path): ?array
    {
        if (!extension_loaded('gd') || !file_exists($path)) {
            return null;
        }

        $bytes = @file_get_contents($path);
        if (!$bytes) {
            return null;
        }

        return $this->extractVisualFingerprintFromBytes($bytes);
    }

    private function extractVisualFingerprintFromBytes(string $bytes): ?array
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return null;
        }

        // 1. 9x8 grayscale for 64-bit perceptual dHash
        $tiny9x8 = imagecreatetruecolor(9, 8);
        imagecopyresampled($tiny9x8, $src, 0, 0, 0, 0, 9, 8, $w, $h);
        $dhashBits = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgbL = imagecolorat($tiny9x8, $x, $y);
                $rgbR = imagecolorat($tiny9x8, $x + 1, $y);
                $lumL = (($rgbL >> 16) & 0xFF) * 0.299 + (($rgbL >> 8) & 0xFF) * 0.587 + ($rgbL & 0xFF) * 0.114;
                $lumR = (($rgbR >> 16) & 0xFF) * 0.299 + (($rgbR >> 8) & 0xFF) * 0.587 + ($rgbR & 0xFF) * 0.114;
                $dhashBits[] = $lumL > $lumR ? 1 : 0;
            }
        }
        imagedestroy($tiny9x8);

        // 2. 8x8 spatial RGB fingerprint (192 values)
        $grid8 = imagecreatetruecolor(8, 8);
        imagecopyresampled($grid8, $src, 0, 0, 0, 0, 8, 8, $w, $h);
        $spatial = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgb = imagecolorat($grid8, $x, $y);
                $spatial[] = round((($rgb >> 16) & 0xFF) / 255.0, 4);
                $spatial[] = round((($rgb >> 8) & 0xFF) / 255.0, 4);
                $spatial[] = round(($rgb & 0xFF) / 255.0, 4);
            }
        }
        imagedestroy($grid8);

        // 3. 32x32 -> 4x4x4 (64-bin) normalized color histogram
        $histImg = imagecreatetruecolor(32, 32);
        imagecopyresampled($histImg, $src, 0, 0, 0, 0, 32, 32, $w, $h);
        $bins = array_fill(0, 64, 0.0);
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $rgb = imagecolorat($histImg, $x, $y);
                $rBin = (($rgb >> 16) & 0xFF) >> 6; // 0..3
                $gBin = (($rgb >> 8) & 0xFF) >> 6;  // 0..3
                $bBin = ($rgb & 0xFF) >> 6;         // 0..3
                $bins[($rBin << 4) | ($gBin << 2) | $bBin] += 1.0;
            }
        }
        imagedestroy($histImg);
        imagedestroy($src);

        $totalPx = 32.0 * 32.0;
        foreach ($bins as $i => $v) {
            $bins[$i] = round($v / $totalPx, 5);
        }

        return [
            'dhash'   => $dhashBits,
            'spatial' => $spatial,
            'hist'    => $bins,
        ];
    }

    private function getProductVisualFingerprint(Product $product): ?array
    {
        // Prefer local uploaded image_path if available
        if ($product->image_path) {
            $localStoragePath = storage_path('app/public/' . ltrim($product->image_path, '/'));
            if (file_exists($localStoragePath)) {
                $cacheKey = 'visual_fp_v1_local_' . md5($localStoragePath . '|' . filemtime($localStoragePath));
                return Cache::remember($cacheKey, 86400, fn() => $this->extractVisualFingerprintFromFile($localStoragePath));
            }
            $localPublicPath = public_path(ltrim($product->image_path, '/'));
            if (file_exists($localPublicPath)) {
                $cacheKey = 'visual_fp_v1_pub_' . md5($localPublicPath . '|' . filemtime($localPublicPath));
                return Cache::remember($cacheKey, 86400, fn() => $this->extractVisualFingerprintFromFile($localPublicPath));
            }
        }

        $raw = (string) ($product->image ?? '');
        if ($raw === '') {
            return null;
        }

        // Local relative path inside public/
        if (!str_starts_with($raw, 'http')) {
            $candidate = public_path(ltrim($raw, '/'));
            if (file_exists($candidate)) {
                $cacheKey = 'visual_fp_v1_raw_' . md5($candidate . '|' . filemtime($candidate));
                return Cache::remember($cacheKey, 86400, fn() => $this->extractVisualFingerprintFromFile($candidate));
            }
            return null;
        }

        // External image URL — skip real network requests during automated unit tests
        if (app()->runningUnitTests()) {
            return null;
        }

        $cacheKey = 'visual_fp_v1_url_' . md5($raw);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $fetchUrl = $this->optimizeExternalThumbUrl($raw);
            $resp = Http::withOptions($this->curlIpv4Options())
                ->timeout(6)
                ->get($fetchUrl);
            if ($resp->successful() && strlen($resp->body()) > 100) {
                $fp = $this->extractVisualFingerprintFromBytes($resp->body());
                if ($fp !== null) {
                    Cache::put($cacheKey, $fp, 86400);
                    return $fp;
                }
            }
        } catch (\Throwable $e) {
            // Silently ignore unreachable external images
        }

        return null;
    }

    /**
     * Fetch uncached external catalog thumbnails concurrently over IPv4 so cold-cache Visual Search stays snappy.
     */
    private function warmProductVisualFingerprints($catalog): void
    {
        if (!extension_loaded('gd') || app()->runningUnitTests()) {
            return;
        }

        $pending = [];
        foreach ($catalog as $product) {
            if ($product->image_path) {
                if (file_exists(storage_path('app/public/' . ltrim($product->image_path, '/')))
                    || file_exists(public_path(ltrim($product->image_path, '/')))) {
                    continue;
                }
            }

            $raw = (string) ($product->image ?? '');
            if (!str_starts_with($raw, 'http')) {
                continue;
            }

            $cacheKey = 'visual_fp_v1_url_' . md5($raw);
            if (is_array(Cache::get($cacheKey))) {
                continue;
            }

            $pending[$cacheKey] = $this->optimizeExternalThumbUrl($raw);
        }

        if (empty($pending)) {
            return;
        }

        try {
            $opts = $this->curlIpv4Options();
            $responses = Http::pool(function ($pool) use ($pending, $opts) {
                foreach ($pending as $cacheKey => $url) {
                    $pool->as($cacheKey)->withOptions($opts)->timeout(6)->get($url);
                }
            });

            foreach ($responses as $cacheKey => $resp) {
                if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful() && strlen($resp->body()) > 100) {
                    $fp = $this->extractVisualFingerprintFromBytes($resp->body());
                    if ($fp !== null) {
                        Cache::put($cacheKey, $fp, 86400);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::debug('Parallel thumbnail warm skipped', ['error' => $e->getMessage()]);
        }
    }

    private function optimizeExternalThumbUrl(string $url): string
    {
        if (str_contains($url, 'images.unsplash.com')) {
            if (preg_match('/([?&])w=\d+/', $url)) {
                $url = (string) preg_replace('/([?&])w=\d+/', '$1w=256', $url);
            } else {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'w=256';
            }
            if (preg_match('/([?&])q=\d+/', $url)) {
                $url = (string) preg_replace('/([?&])q=\d+/', '$1q=60', $url);
            }
        }

        return $url;
    }

    /**
     * Downscale large photos to max 768px JPEG before sending to Gemini Vision for fast responses.
     *
     * @return array{0: ?string, 1: string}
     */
    private function prepareImageForVision(UploadedFile $image): array
    {
        $bytes = @file_get_contents($image->getRealPath());
        $mime = $image->getMimeType() ?: 'image/jpeg';
        if ($bytes === false || $bytes === '') {
            return [null, $mime];
        }

        if (!extension_loaded('gd')) {
            return [$bytes, $mime];
        }

        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return [$bytes, $mime];
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $maxSide = 768;

        $scale = ($w > $maxSide || $h > $maxSide)
            ? min($maxSide / max(1, $w), $maxSide / max(1, $h))
            : 1.0;
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        // Always flatten onto a clean white canvas & encode as JPEG so transparent PNG/WebP/JFIF work reliably with Gemini
        $dst = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        unset($src);

        ob_start();
        imagejpeg($dst, null, 82);
        $jpeg = ob_get_clean();
        unset($dst);

        if (is_string($jpeg) && strlen($jpeg) > 100) {
            return [$jpeg, 'image/jpeg'];
        }

        // Normalize fallback MIME to Gemini-supported image types
        $safeMime = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? $mime : 'image/jpeg';
        return [$bytes, $safeMime];
    }

    private function curlIpv4Options(): array
    {
        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
            return ['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]];
        }

        return [];
    }

    /**
     * Compare two visual fingerprints -> 0..100 similarity score.
     */
    private function compareVisualFingerprints(array $a, array $b): float
    {
        // 1. Perceptual dHash Hamming similarity (0..1)
        $sameBits = 0;
        for ($i = 0; $i < 64; $i++) {
            if (($a['dhash'][$i] ?? 0) === ($b['dhash'][$i] ?? 0)) {
                $sameBits++;
            }
        }
        $dhashSim = $sameBits / 64.0;

        // 2. Spatial RGB normalized L1 similarity (0..1, sensitive to exact layout & color regions)
        $diffSum = 0.0;
        $n = min(count($a['spatial']), count($b['spatial']));
        for ($i = 0; $i < $n; $i++) {
            $diffSum += abs($a['spatial'][$i] - $b['spatial'][$i]);
        }
        $spatialSim = $n > 0 ? max(0.0, 1.0 - ($diffSum / $n)) : 0.0;

        // 3. Color histogram intersection (0..1, invariant to minor crop/rotation)
        $histSim = 0.0;
        for ($i = 0; $i < 64; $i++) {
            $histSim += min($a['hist'][$i] ?? 0.0, $b['hist'][$i] ?? 0.0);
        }

        // Weighted fusion: structure + spatial layout + color distribution
        $score = ($dhashSim * 0.35) + ($spatialSim * 0.40) + ($histSim * 0.25);

        return round(max(0.0, min(99.0, $score * 100.0)), 1);
    }

    // ─── 5. AI RINGKASAN ULASAN TOKO MITRA ─────────────────────────────────

    public function summarizePartnerReviews(Partner $partner): array
    {
        $reviews = Review::whereHas('product', fn($q) => $q->where('partner_id', $partner->id))
            ->latest()
            ->take(30)
            ->get();

        if ($reviews->isEmpty()) {
            return [
                'engine'        => 'smart_local',
                'review_count'  => 0,
                'avg_rating'    => 0,
                'summary'       => 'Toko ini belum memiliki ulasan pembeli.',
                'highlights'    => [],
                'watchouts'     => [],
            ];
        }

        $avg = round((float) $reviews->avg('rating'), 1);

        if ($this->hasGeminiKey()) {
            try {
                $lines = $reviews->map(fn($r) => "- Rating {$r->rating}/5: " . trim((string) $r->comment))->implode("\n");
                $prompt = "Ringkas ulasan pembeli untuk toko thrift \"{$partner->store_name}\" (rata-rata {$avg}/5 dari {$reviews->count()} ulasan) dalam bahasa Indonesia yang jujur dan ringkas:\n{$lines}\n"
                    . 'Kembalikan HANYA JSON valid: {"summary":"1-2 kalimat ringkasan","highlights":["poin positif 1","poin positif 2"],"watchouts":["catatan jika ada atau array kosong"]}';

                $data = $this->postGemini([
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

                if (is_array($data) && !empty($data['summary'])) {
                    return [
                        'engine'       => 'gemini',
                        'review_count' => $reviews->count(),
                        'avg_rating'   => $avg,
                        'summary'      => trim((string) $data['summary']),
                        'highlights'   => array_values(array_slice((array) ($data['highlights'] ?? []), 0, 3)),
                        'watchouts'    => array_values(array_slice((array) ($data['watchouts'] ?? []), 0, 2)),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini review summary fallback triggered', ['error' => $e->getMessage()]);
            }
        }

        // Smart local theme extraction
        $allText = strtolower($reviews->pluck('comment')->implode(' '));
        $positiveThemes = [
            'wangi|dicuci|bersih|laundry' => 'Barang bersih, wangi, dan siap langsung dipakai',
            'tebal|bagus|mulus|rapi|lembut' => 'Kualitas bahan & jahitan sesuai deskripsi',
            'cepat|aman|pengemasan|bungkus' => 'Pengiriman cepat dan pengemasan rapi',
            'jujur|sesuai|ramah|pas' => 'Penjual jujur dan ukuran pas di badan',
        ];
        $highlights = [];
        foreach ($positiveThemes as $pattern => $label) {
            if (preg_match("/({$pattern})/i", $allText)) {
                $highlights[] = $label;
            }
        }
        if (empty($highlights)) {
            $highlights[] = "Mayoritas pembeli memberi rating tinggi ({$avg}/5)";
        }

        $watchouts = [];
        if (preg_match('/(lipatan|pudar|minus|kecil|kependekan|lama)/i', $allText)) {
            $watchouts[] = 'Periksa kembali detail ukuran (cm) & catatan minus sebelum checkout';
        }

        $sentiment = $avg >= 4.5 ? 'sangat memuaskan' : ($avg >= 3.8 ? 'baik dan terpercaya' : 'cukup beragam');
        $summary = "Dari {$reviews->count()} ulasan (rata-rata {$avg}/5), pengalaman belanja di {$partner->store_name} dinilai {$sentiment}. "
            . 'Pembeli paling sering memuji: ' . implode(', ', array_slice($highlights, 0, 2)) . '.';

        return [
            'engine'       => 'smart_local',
            'review_count' => $reviews->count(),
            'avg_rating'   => $avg,
            'summary'      => $summary,
            'highlights'   => array_slice($highlights, 0, 3),
            'watchouts'    => $watchouts,
        ];
    }

    // ─── 6. AI SARAN BATAS HARGA NEGO (PORTAL MITRA) ───────────────────────

    public function adviseOfferPrice(ProductOffer $offer): array
    {
        $offer->loadMissing('product', 'partner');
        $orig = max(1, (int) $offer->original_price);
        $bid = max(0, (int) $offer->offered_price);
        $discountPct = round((($orig - $bid) / $orig) * 100, 1);

        $commRate = $offer->partner?->commission_rate !== null
            ? (float) $offer->partner->commission_rate
            : 5.0;
        $fee = (int) round($bid * ($commRate / 100));
        $netReceive = max(0, $bid - $fee);
        $suggestedCounter = (int) (round(($orig * 0.90) / 5000) * 5000);
        $views = (int) ($offer->product?->total_views ?? 0);

        if ($discountPct <= 12) {
            $decision = 'Layak Diterima';
            $tone = 'good';
            $reason = "Diskon {$discountPct}% masih sangat wajar untuk transaksi thrift. Setelah komisi {$commRate}% (Rp " . number_format($fee, 0, ',', '.') . "), kamu menerima bersih Rp " . number_format($netReceive, 0, ',', '.') . '.';
            $reply = 'Halo kak, penawarannya cocok! Saya setujui harga Rp ' . number_format($bid, 0, ',', '.') . ', silakan langsung checkout ya kak.';
        } elseif ($discountPct <= 22) {
            $decision = $views < 100 ? 'Boleh Diterima / Tawar Balik' : 'Tawar Balik Disarankan';
            $tone = 'info';
            $reason = "Potongan {$discountPct}% cukup besar (produk sudah dilihat {$views}x). Terima jika ingin stok cepat berputar, atau tawar balik di kisaran Rp " . number_format($suggestedCounter, 0, ',', '.') . '.';
            $reply = 'Halo kak, terima kasih tawarannya! Untuk Rp ' . number_format($bid, 0, ',', '.') . ' belum masuk nih, gimana kalau ketemu tengah di Rp ' . number_format($suggestedCounter, 0, ',', '.') . '?';
        } else {
            $decision = 'Sebaiknya Tolak / Nego Ulang';
            $tone = 'warning';
            $reason = "Diskon {$discountPct}% terlalu jauh di bawah harga jual (margin tergerus). Lebih baik tolak sopan dan tawarkan harga minimal Rp " . number_format($suggestedCounter, 0, ',', '.') . '.';
            $reply = 'Maaf kak, tawaran Rp ' . number_format($bid, 0, ',', '.') . ' masih jauh di bawah modal kami. Paling mentok bisa di Rp ' . number_format($suggestedCounter, 0, ',', '.') . ' ya kak.';
        }

        return [
            'engine'            => 'smart_local',
            'decision'          => $decision,
            'tone'              => $tone,
            'discount_pct'      => $discountPct,
            'commission_rate'   => $commRate,
            'net_receive'       => $netReceive,
            'suggested_counter' => $suggestedCounter,
            'reason'            => $reason,
            'suggested_reply'   => $reply,
        ];
    }

    // ─── 7. AI MODERASI UGC KOMUNITAS (ADMIN) ──────────────────────────────

    public function moderateUgc(UgcPhoto $ugc): array
    {
        $caption = trim((string) $ugc->caption);
        $lower = strtolower($caption);

        $redFlags = [];
        if (preg_match('/(judi|slot|gacor|togel|pinjol|bokep|porn|wa\.me\/\d|bit\.ly|http:\/\/|https:\/\/)/i', $lower)) {
            $redFlags[] = 'Terdeteksi kata spam/tautan promosi mencurigakan pada caption';
        }
        if (preg_match('/(anjing|bangsat|kontol|memek|goblog|tolol)/i', $lower)) {
            $redFlags[] = 'Terdeteksi bahasa kasar pada caption';
        }
        if (strlen($caption) < 5) {
            $redFlags[] = 'Caption terlalu singkat / kosong';
        }

        $fashionRelevant = (bool) preg_match('/(hoodie|jaket|kaos|kemeja|celana|sepatu|blazer|sweater|thrift|outfit|ootd|nyaman|bagus|keren|pakai|baju|toko|thrifthub)/i', $lower);

        $engine = 'smart_local';
        if ($this->hasGeminiKey()) {
            try {
                $prompt = "Evaluasi keamanan dan kelayakan kiriman UGC komunitas fashion thrift berikut:\n"
                    . "Pengirim: {$ugc->submitter_name}\nCaption: \"{$caption}\"\n"
                    . 'Kembalikan HANYA JSON valid: {"recommendation":"Aman Disetujui|Perlu Tinjauan Manual|Sebaiknya Ditolak","score":92,"reason":"1 kalimat alasan bahasa Indonesia"}';

                $data = $this->postGemini([
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

                if (is_array($data) && !empty($data['recommendation'])) {
                    $rec = (string) $data['recommendation'];
                    $tone = str_contains(strtolower($rec), 'tolak') ? 'warning' : (str_contains(strtolower($rec), 'aman') ? 'good' : 'info');
                    return [
                        'engine'         => 'gemini',
                        'recommendation' => $rec,
                        'tone'           => $tone,
                        'safety_score'   => max(0, min(100, (int) ($data['score'] ?? 85))),
                        'reason'         => trim((string) ($data['reason'] ?? 'Hasil pemeriksaan keamanan konten.')),
                        'flags'          => $redFlags,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini UGC moderation fallback triggered', ['error' => $e->getMessage()]);
            }
        }

        if (!empty($redFlags)) {
            return [
                'engine'         => $engine,
                'recommendation' => count($redFlags) >= 2 || str_contains($redFlags[0], 'spam') || str_contains($redFlags[0], 'kasar')
                    ? 'Sebaiknya Ditolak'
                    : 'Perlu Tinjauan Manual',
                'tone'           => 'warning',
                'safety_score'   => 25,
                'reason'         => implode('; ', $redFlags) . '.',
                'flags'          => $redFlags,
            ];
        }

        $score = $fashionRelevant ? 96 : 82;
        return [
            'engine'         => $engine,
            'recommendation' => $fashionRelevant ? 'Aman Disetujui' : 'Perlu Tinjauan Manual',
            'tone'           => $fashionRelevant ? 'good' : 'info',
            'safety_score'   => $score,
            'reason'         => $fashionRelevant
                ? 'Caption sopan, bebas spam, dan relevan dengan komunitas outfit ThriftHub.'
                : 'Caption aman dari spam, namun cek visual foto secara singkat sebelum menyetujui.',
            'flags'          => [],
        ];
    }

    // ─── 8. AI PRIORITAS & ANALISA KOMPLAIN (ADMIN) ────────────────────────

    public function triageDispute(OrderDispute $dispute): array
    {
        $dispute->loadMissing('order', 'user');
        $text = strtolower($dispute->reason . ' ' . $dispute->description);
        $amount = (int) ($dispute->order?->total_amount ?? 0);
        $hasEvidence = !empty($dispute->evidence_path);

        $isSevereDefect = (bool) preg_match('/(sobek|bolong|rusak|palsu|kw|beda barang|salah kirim|tidak sampai|hilang|cacat berat|noda parah)/i', $text);
        $isSizingIssue  = (bool) preg_match('/(ukuran|kebesaran|kekecilan|kependekan|panjang|sempit|longgar)/i', $text);

        if ($isSevereDefect || $amount >= 400000) {
            $priority = 'Tinggi';
            $tone = 'warning';
            $action = $hasEvidence ? 'Rekomendasi: Setujui Refund' : 'Rekomendasi: Verifikasi Bukti Foto/Unboxing';
            $noteTemplate = $hasEvidence
                ? 'Komplain disetujui karena kondisi barang tidak sesuai deskripsi berdasarkan bukti yang dilampirkan. Dana akan diproses refund.'
                : 'Mohon lampirkan foto detail kerusakan atau video unboxing agar kami dapat memproses pengembalian dana dengan cepat.';
        } elseif ($isSizingIssue) {
            $priority = 'Sedang';
            $tone = 'info';
            $action = 'Rekomendasi: Cek Kesesuaian Tabel Ukuran (cm)';
            $noteTemplate = 'Terima kasih atas laporannya. Setelah dicek, ukuran lingkar dada/panjang sudah sesuai deskripsi produk, namun kami bantu koordinasikan solusi terbaik bersama mitra.';
        } else {
            $priority = 'Rendah';
            $tone = 'good';
            $action = 'Rekomendasi: Mediasi Ringan dengan Mitra';
            $noteTemplate = 'Laporan telah diterima admin. Kami sedang mengonfirmasi dengan toko mitra terkait agar kendala segera terselesaikan.';
        }

        $reason = match (true) {
            $isSevereDefect => 'Terdeteksi indikasi kerusakan/ketidaksesuaian barang serius' . ($hasEvidence ? ' disertai bukti foto.' : ' (belum ada foto bukti).'),
            $isSizingIssue  => 'Keluhan terkait preferensi/kecocokan ukuran — bandingkan dengan angka LD/P (cm) yang tercantum di produk.',
            default         => 'Keluhan umum dengan tingkat risiko rendah; cukup mediasi administratif.',
        };

        return [
            'engine'        => 'smart_local',
            'priority'      => $priority,
            'tone'          => $tone,
            'action'        => $action,
            'has_evidence'  => $hasEvidence,
            'order_amount'  => $amount,
            'reason'        => $reason,
            'note_template' => $noteTemplate,
        ];
    }

    // ─── 9. AI DATA INSIGHT BISNIS UMKM (MINGGU 3 & 5) ────────────────────

    public function analyzeSalesInsights(array $insights, string $scopeName = 'Toko Anda'): array
    {
        $categories = collect($insights['salesByCategory'] ?? []);
        $topQty = collect($insights['topProductsByQty'] ?? []);
        $topVal = collect($insights['topProductsByValue'] ?? []);
        $daily = collect($insights['dailyTrend'] ?? []);
        $customers = collect($insights['topCustomers'] ?? []);

        $totalRevenue = (float) $categories->sum('total_sales');
        $totalUnits = (int) $categories->sum('total_qty');

        if ($totalRevenue <= 0 && $totalUnits <= 0) {
            return [
                'engine'           => 'smart_local',
                'highlight_metric' => 'Belum ada transaksi berbayar',
                'summary'          => "{$scopeName} belum memiliki transaksi berbayar pada periode ini. Mulai dorong konversi dengan melengkapi ukuran (cm), mengaktifkan status sudah dicuci, dan membuat konten promosi sosmed.",
                'recommendations'  => [
                    'Unggah minimal 5–10 item kategori populer (Hoodie, Jaket, atau Kemeja) dengan foto terang.',
                    'Gunakan fitur AI Generator Caption Promosi untuk membagikan produk unggulan ke Instagram & TikTok.',
                    'Aktifkan respon cepat pada fitur Tawar Harga (Make an Offer) agar pembeli pertama cepat closing.',
                ],
            ];
        }

        $topCat = $categories->first();
        $topItemVal = $topVal->first();
        $topItemQty = $topQty->first();
        $topCust = $customers->first();
        $peakDay = $daily->sortByDesc('total_sales')->first();

        $topCatShare = ($topCat && $totalRevenue > 0)
            ? round(($topCat['total_sales'] / $totalRevenue) * 100, 1)
            : 0.0;

        if ($this->hasGeminiKey()) {
            try {
                $digest = json_encode([
                    'scope'               => $scopeName,
                    'total_revenue'       => $totalRevenue,
                    'total_units'         => $totalUnits,
                    'sales_by_category'   => $categories->take(5)->all(),
                    'top_products_by_qty' => $topQty->take(5)->all(),
                    'top_products_value'  => $topVal->take(5)->all(),
                    'daily_trend_count'   => $daily->count(),
                    'peak_day'            => $peakDay,
                    'top_customers'       => $customers->take(3)->map(fn($c) => [
                        'name'         => $c['name'],
                        'transactions' => $c['transactions'],
                        'total_spent'  => $c['total_spent'],
                    ])->all(),
                ], JSON_UNESCAPED_UNICODE);

                $prompt = "Kamu adalah konsultan bisnis & data analyst khusus UMKM fashion thrift Indonesia.\n"
                    . "Analisa ringkasan 5 metrik transaksi berikut secara objektif tanpa mengarang angka di luar data:\n{$digest}\n"
                    . 'Kembalikan HANYA JSON valid: {"highlight_metric":"1 frasa sorotan utama singkat","summary":"2 kalimat ringkasan performa berbasis angka nyata","recommendations":["rekomendasi aksi 1 (stok/kategori)","rekomendasi aksi 2 (promo/bundling)","rekomendasi aksi 3 (retensi pelanggan)"]}';

                $data = $this->postGemini([
                    'contents'         => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

                if (is_array($data) && !empty($data['summary']) && !empty($data['recommendations'])) {
                    return [
                        'engine'           => 'gemini',
                        'highlight_metric' => Str::limit(trim((string) ($data['highlight_metric'] ?? ($topCat['label'] ?? 'Performa Positif'))), 90, ''),
                        'summary'          => trim((string) $data['summary']),
                        'recommendations'  => array_values(array_slice(array_map('strval', (array) $data['recommendations']), 0, 3)),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini sales insight fallback triggered', ['error' => $e->getMessage()]);
            }
        }

        $topCatName = $topCat['label'] ?? 'Produk Utama';
        $topCatSalesFmt = 'Rp ' . number_format((float) ($topCat['total_sales'] ?? 0), 0, ',', '.');
        $totalRevFmt = 'Rp ' . number_format($totalRevenue, 0, ',', '.');

        $summary = "{$scopeName} membukukan omzet bersih berbayar {$totalRevFmt} ({$totalUnits} item terjual). "
            . "Kategori terkuat saat ini adalah {$topCatName} dengan kontribusi {$topCatShare}% ({$topCatSalesFmt})"
            . ($topItemVal ? " dan produk penyumbang nilai tertinggi: {$topItemVal['name']}." : '.');

        $recs = [
            "Perbanyak kurasi stok di kategori {$topCatName} (kontribusi {$topCatShare}% omzet) dengan variasi ukuran L/XL yang paling cepat laku.",
            $topItemQty
                ? "Buat paket bundling atau promo lintas-kategori bersama item terlaris ({$topItemQty['name']}) untuk menaikkan nilai rata-rata keranjang."
                : 'Coba strategi bundling atasan + bawahan dengan voucher potongan agar nilai transaksi per order meningkat.',
            $topCust
                ? "Jaga retensi pelanggan paling aktif seperti {$topCust['name']} ({$topCust['transactions']} transaksi) lewat kabar New Arrival lebih awal di chat."
                : 'Dorong repeat order pembeli lama dengan menginformasikan stok baru yang sudah dicuci via fitur pengikut toko.',
        ];

        return [
            'engine'           => 'smart_local',
            'highlight_metric' => "Kategori Terkuat: {$topCatName} ({$topCatShare}%)",
            'summary'          => $summary,
            'recommendations'  => $recs,
        ];
    }

    // ─── 10. AI GENERATOR KONTEN PROMOSI INSTAN UMKM (MINGGU 5) ───────────

    public function generatePromoCaption(Product $product, string $platform = 'instagram', string $tone = 'santai'): array
    {
        $product->loadMissing('partner');
        $platform = in_array($platform, ['instagram', 'tiktok', 'whatsapp'], true) ? $platform : 'instagram';
        $tone = in_array($tone, ['santai', 'persuasif', 'profesional'], true) ? $tone : 'santai';

        $priceFmt = 'Rp ' . number_format((float) $product->price, 0, ',', '.');
        $washedText = $product->is_washed ? 'Sudah dicuci & wangi, siap langsung pakai' : 'Kondisi terawat';
        $measureText = ($product->chest_cm || $product->length_cm)
            ? 'LD ' . ($product->chest_cm ?: '-') . ' cm / P ' . ($product->length_cm ?: '-') . ' cm'
            : 'Ukuran ' . ($product->size ?: 'All Size');
        $storeName = $product->partner?->store_name ?? 'ThriftHub';
        $productUrl = route('catalog.show', $product->slug);

        if ($this->hasGeminiKey()) {
            try {
                $prompt = "Kamu adalah copywriter media sosial spesialis UMKM fashion thrift Indonesia.\n"
                    . "Buatkan konten promosi siap unggah untuk platform {$platform} dengan gaya bahasa {$tone} untuk produk thrift nyata berikut:\n"
                    . "- Nama: {$product->name}\n"
                    . "- Brand: " . ($product->brand ?: 'Vintage Pilihan') . "\n"
                    . "- Harga: {$priceFmt}\n"
                    . "- Ukuran: {$product->size} ({$measureText})\n"
                    . "- Kondisi: {$product->condition} ({$washedText})\n"
                    . "- Toko: {$storeName} di ThriftHub\n"
                    . "- Tautan: {$productUrl}\n"
                    . 'Kembalikan HANYA JSON valid: {"hook":"1 kalimat pembuka mencuri perhatian","caption":"isi caption 2-4 kalimat natural bahasa Indonesia dengan info penting produk","cta":"1 kalimat ajakan beli / nego cepat karena stok cuma 1","hashtags":["#ThriftHub","#ThriftIndonesia","...6-8 hashtag relevan"]}';

                $data = $this->postGemini([
                    'contents'         => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

                if (is_array($data) && !empty($data['caption'])) {
                    $hook = trim((string) ($data['hook'] ?? 'Stok cuma 1, siapa cepat dia dapat!'));
                    $caption = trim((string) $data['caption']);
                    $cta = trim((string) ($data['cta'] ?? "Langsung cek & nego aman di ThriftHub: {$productUrl}"));
                    $hashtags = array_values(array_slice(array_filter(array_map(function ($h) {
                        $h = trim((string) $h);
                        return $h !== '' ? (str_starts_with($h, '#') ? $h : '#' . ltrim($h, '#')) : null;
                    }, (array) ($data['hashtags'] ?? []))), 0, 8));

                    if (empty($hashtags)) {
                        $hashtags = ['#ThriftHub', '#ThriftIndonesia', '#PrelovedFashion', '#OOTDKampus'];
                    }

                    $fullCopy = "{$hook}\n\n{$caption}\n\n{$cta}\n\n" . implode(' ', $hashtags);

                    return [
                        'engine'    => 'gemini',
                        'platform'  => $platform,
                        'tone'      => $tone,
                        'hook'      => $hook,
                        'caption'   => $caption,
                        'cta'       => $cta,
                        'hashtags'  => $hashtags,
                        'full_copy' => $fullCopy,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini promo caption fallback triggered', ['error' => $e->getMessage()]);
            }
        }

        $brandTag = preg_replace('/[^A-Za-z0-9]/', '', (string) ($product->brand ?: 'Thrift'));
        $typeTag = ucfirst(preg_replace('/[^A-Za-z0-9]/', '', (string) ($product->product_type ?: 'Fashion')));

        $hook = match ($platform) {
            'tiktok'   => "POV: Nemu {$product->name} kondisi {$product->condition} cuma {$priceFmt} — stok cuma 1!",
            'whatsapp' => "Halo kak! Stok baru mendarat di {$storeName}: {$product->name} ({$priceFmt})!",
            default    => "Cuma ada 1 di {$storeName}! {$product->name} siap bikin outfit harianmu makin standout.",
        };

        $caption = match ($tone) {
            'profesional' => "Hadir koleksi terkurasi {$product->name} dari {$storeName}. Detail ukuran jelas ({$measureText}), kondisi {$product->condition}, dan {$washedText}. Harga resmi {$priceFmt} — fitur tawar harga tersedia langsung di ThriftHub.",
            'persuasif'   => "Jangan sampai keduluan yang lain! {$product->name} ukuran {$product->size} ({$measureText}) ini kondisinya {$product->condition} dan {$washedText}. Dengan {$priceFmt} saja, kamu sudah dapat item ori thrift yang jarang ada kembarannya!",
            default       => "Lagi cari outfit kece tapi tetap ramah kantong mahasiswa? Cek {$product->name} ini: size {$product->size} ({$measureText}), kondisi {$product->condition}, {$washedText}. Harganya cuma {$priceFmt} dan masih bisa nego sopan langsung di chat!",
        };

        $cta = match ($platform) {
            'tiktok'   => "Klik link di bio / cek langsung sebelum sold out: {$productUrl}",
            'whatsapp' => "Mau langsung checkout atau tawar harga aman? Klik di sini ya kak: {$productUrl}",
            default    => "Minat? Langsung cek detail & checkout aman (bisa COD / Transfer / Nego) di {$productUrl}",
        };

        $hashtags = array_values(array_unique(array_filter([
            '#ThriftHub',
            '#ThriftIndonesia',
            '#' . ($brandTag ?: 'VintageThrift') . 'Second',
            '#Thrift' . ($typeTag ?: 'Wear'),
            '#OOTDMahasiswa',
            '#SustainableFashion',
            '#PrelovedBerkualitas',
        ])));

        $fullCopy = "{$hook}\n\n{$caption}\n\n{$cta}\n\n" . implode(' ', $hashtags);

        return [
            'engine'    => 'smart_local',
            'platform'  => $platform,
            'tone'      => $tone,
            'hook'      => $hook,
            'caption'   => $caption,
            'cta'       => $cta,
            'hashtags'  => $hashtags,
            'full_copy' => $fullCopy,
        ];
    }

    // ─── 11. ASISTEN BELANJA & FAQ CEPAT 24 JAM (MINGGU 5) ────────────────

    public function answerStorefrontAssistant(string $question): array
    {
        $cleanQ = trim($question);
        $lower = strtolower($cleanQ);

        $activeCount = Product::where('is_active', true)->where('is_sold', false)->where('stock', '>', 0)->count();
        $washedCount = Product::where('is_active', true)->where('is_sold', false)->where('stock', '>', 0)->where('is_washed', true)->count();
        $partnerCount = Partner::where('status', 'approved')->count();

        $suggestStylist = (bool) preg_match('/(outfit|padu padan|rekomendasi|cariin|carikan|budget|kuliah|ngantor|streetwear|vintage)/i', $lower);

        $topic = 'Panduan Belanja ThriftHub';
        $quickLinks = [
            ['label' => 'Jelajahi Katalog', 'url' => route('catalog.index')],
        ];

        if (preg_match('/(mitra|partner|penjual|seller|buka toko|daftar toko|jualan|komisi|pencairan|payout)/i', $lower)) {
            $topic = 'Mekanisme & Biaya Gabung Mitra Toko';
            $localAnswer = "Mitra di ThriftHub adalah pemilik UMKM / toko thrift yang berjualan di platform ini (saat ini ada {$partnerCount} toko terverifikasi). Pendaftaran Mitra 100% GRATIS tanpa biaya di awal atau langganan bulanan. Mekanismenya: daftar & verifikasi Admin → unggah produk (dibantu AI Auto-Listing & AI Caption Promo) → saat pesanan laku & dibayar pembeli, dana ditampung aman oleh platform lalu bisa kamu cairkan kapan saja (minimal Rp 50.000) dengan potongan komisi layanan 5% hanya dari transaksi yang berhasil.";
            $quickLinks[] = ['label' => 'Daftar Mitra Toko (Gratis)', 'url' => route('partner.register')];
        } elseif (preg_match('/(nego|tawar|diskon|murah|offer)/i', $lower)) {
            $topic = 'Cara Tawar Harga (Make an Offer)';
            $localAnswer = 'Di ThriftHub kamu bisa menawar harga secara resmi langsung di dalam aplikasi: buka halaman produk → klik "Chat Toko" → masukkan harga tawaran di kotak Tawar Harga. Jika penjual menyetujui, klik "Checkout Harga Deal" maka harga kesepakatan otomatis terpasang sekali pakai di halaman Checkout (dan tetap bisa digabung dengan Voucher Promo).';
        } elseif (preg_match('/(ongkir|cod|kirim|ekspedisi|kurir|resi|antar)/i', $lower)) {
            $topic = 'Pengiriman, Ongkir & COD';
            $localAnswer = 'Ongkir dihitung otomatis dari kota asal masing-masing toko mitra (jika belanja dari 2 toko sekaligus, pesanan otomatis dipecah per toko agar pelacakan resi jelas). Layanan COD (Bayar di Tempat) tersedia otomatis untuk alamat dalam zona dekat, sedangkan luar kota tersedia ekspedisi dengan nomor resi resmi.';
        } elseif (preg_match('/(cuci|laundry|bersih|bau|minus|cacat|kondisi)/i', $lower)) {
            $topic = 'Kebersihan & Kondisi Produk Thrift';
            $localAnswer = "Saat ini tersedia {$washedCount} dari {$activeCount} produk aktif yang berstatus \"Sudah Dicuci / Siap Pakai\". Setiap produk juga wajib mencantumkan rating kondisi (misal 9/10), galeri multi-foto, serta catatan minus jujur bila ada agar kamu belanja tanpa ragu.";
            $quickLinks[] = ['label' => 'Filter Sudah Dicuci', 'url' => route('catalog.index', ['washed' => 1])];
        } elseif (preg_match('/(ukuran|size|ld|lingkar dada|panjang|kekecilan|kebesaran|fit)/i', $lower)) {
            $topic = 'Cek Kecocokan Ukuran (AI Fit Advisor)';
            $localAnswer = 'Karena ukuran thrift impor sering berbeda dengan ukuran lokal, ThriftHub mencantumkan ukuran pasti Lingkar Dada (LD) & Panjang (P) dalam sentimeter di setiap detail produk. Kamu juga bisa memakai fitur "AI Fit Advisor" di halaman detail produk — cukup masukkan tinggi & berat badan untuk langsung melihat kecocokannya.';
        } elseif (preg_match('/(bayar|transfer|midtrans|refund|komplain|batal|dispute|aman|tipu)/i', $lower)) {
            $topic = 'Pembayaran Aman, Pembatalan & Komplain';
            $localAnswer = 'Pembayaran di ThriftHub (Transfer Bank + unggah bukti, COD zona dekat, atau Midtrans) ditampung aman oleh platform sebelum dicairkan ke toko mitra. Pesanan berstatus Pending dapat dibatalkan kapan saja (stok otomatis kembali), dan bila barang diterima tidak sesuai deskripsi, kamu dapat mengajukan Komplain/Dispute berlampiran foto bukti untuk ditinjau Admin.';
        } elseif ($suggestStylist) {
            $topic = 'Rekomendasi Outfit & Budget';
            $localAnswer = "Untuk mencarikan kombinasi outfit sesuai gaya, ukuran, dan budget dari {$activeCount} produk aktif kami, langsung gunakan tab \"AI Stylist (Teks)\" di sebelah kiri ya — AI akan langsung merangkai paket produk asli dari katalog ThriftHub!";
        } else {
            $localAnswer = "Halo! Saya Asisten Belanja ThriftHub. Saat ini tersedia {$activeCount} item thrift aktif ({$washedCount} sudah dicuci) dari {$partnerCount} toko terverifikasi. Kamu bisa bertanya seputar cara tawar harga (nego), ongkir & COD, cek ukuran cm, jaminan kebersihan, pembayaran/komplain, atau mekanisme daftar menjadi mitra toko (gratis).";
        }

        if ($this->hasGeminiKey()) {
            try {
                $prompt = "Kamu adalah Asisten Layanan Pelanggan 24 Jam (CS) ramah untuk platform marketplace fashion thrift Indonesia bernama ThriftHub.\n"
                    . "Fakta sistem resmi ThriftHub (jangan mengarang fitur di luar ini):\n"
                    . "- Total produk aktif: {$activeCount} ({$washedCount} sudah dicuci), mitra terverifikasi: {$partnerCount}.\n"
                    . "- Fitur pembeli: Filter Sudah Dicuci, ukuran LD/P (cm), AI Fit Advisor, AI Stylist (cari outfit budget), Visual Search (cari dari foto), Tawar Harga resmi (Make an Offer) di chat yg langsung berlaku 1x di checkout, COD zona dekat, Transfer Bank (+ bukti), Voucher Promo, Komplain/Dispute + Refund.\n"
                    . "- Mekanisme & biaya Mitra UMKM: Mitra adalah pemilik toko thrift yang berjualan di ThriftHub. Pendaftaran 100% GRATIS tanpa biaya di awal/bulanan. Alur: daftar -> verifikasi Admin -> unggah produk (dibantu AI Auto-Listing & AI Caption Promo) -> jual & proses pesanan -> dana ditampung aman di platform -> ajukan pencairan dana kapan saja (min Rp 50.000) dengan komisi layanan 5% hanya dari transaksi yang berhasil.\n"
                    . "Pertanyaan pengguna: \"{$cleanQ}\"\n"
                    . 'Jawab ramah, ringkas (2-4 kalimat bahasa Indonesia), dan langsung menjawab inti pertanyaan pengguna. Kembalikan HANYA JSON valid: {"topic":"judul topik singkat","answer":"jawaban ramah & jelas"}';

                $data = $this->postGemini([
                    'contents'         => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

                if (is_array($data) && !empty($data['answer'])) {
                    return [
                        'engine'          => 'gemini',
                        'topic'           => Str::limit(trim((string) ($data['topic'] ?? $topic)), 80, ''),
                        'answer'          => trim((string) $data['answer']),
                        'quick_links'     => $quickLinks,
                        'suggest_stylist' => $suggestStylist,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini storefront FAQ assistant fallback triggered', ['error' => $e->getMessage()]);
            }
        }

        return [
            'engine'          => 'smart_local',
            'topic'           => $topic,
            'answer'          => $localAnswer,
            'quick_links'     => $quickLinks,
            'suggest_stylist' => $suggestStylist,
        ];
    }

    // ─── GEMINI HTTP HELPER ────────────────────────────────────────────────

    private function postGemini(array $payload): ?array
    {
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            return null;
        }

        $configured = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $configured = trim((string) preg_replace('/^(?:GEMINI_MODEL=|models\/)+/i', '', $configured));
        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $configured)) {
            $configured = 'gemini-3.5-flash-lite';
        }
        $candidates = array_values(array_unique(array_filter([
            $configured,
            'gemini-3.5-flash-lite',
            'gemini-3.8-flash',
            'gemini-flash-lite-latest',
        ])));

        $isUnitTest = app()->runningUnitTests();
        $opts = $this->curlIpv4Options();

        foreach ($candidates as $index => $model) {
            $cooldownKey = 'gemini_model_cooldown_' . md5($model);
            if (!$isUnitTest && Cache::has($cooldownKey)) {
                continue;
            }

            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
            $hasFallbackLeft = $index < (count($candidates) - 1);
            $timeout = ($model === 'gemini-3.5-flash-lite' || !$hasFallbackLeft) ? 18 : 10;

            try {
                $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                    ->withOptions($opts)
                    ->timeout($timeout)
                    ->post($url, $payload);

                if (!$response->successful()) {
                    $status = $response->status();
                    Log::warning('Gemini API HTTP error', ['model' => $model, 'status' => $status]);
                    if (!$isUnitTest && in_array($status, [400, 404, 429, 503], true)) {
                        Cache::put($cooldownKey, true, 1800);
                    }
                    // Invalid key (401/403) won't succeed on another model either
                    if (in_array($status, [401, 403], true)) {
                        return null;
                    }
                    continue;
                }

                $parts = data_get($response->json(), 'candidates.0.content.parts', []);
                $text = null;
                if (is_array($parts)) {
                    foreach ($parts as $part) {
                        if (!empty($part['thought'])) {
                            continue;
                        }
                        if (isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                            $text = $part['text'];
                            break;
                        }
                    }
                    if ($text === null && isset($parts[0]['text']) && is_string($parts[0]['text'])) {
                        $text = $parts[0]['text'];
                    }
                }
                if (!is_string($text) || trim($text) === '') {
                    Log::warning('Gemini API returned empty text', [
                        'model'         => $model,
                        'finish_reason' => data_get($response->json(), 'candidates.0.finishReason'),
                    ]);
                    continue;
                }

                // Strip accidental markdown fences and extract JSON object if surrounded by extra prose
                $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
                $decoded = json_decode($clean, true);
                if (!is_array($decoded) && preg_match('/\{[\s\S]*\}/', $clean, $m)) {
                    $decoded = json_decode($m[0], true);
                }

                // Unwrap single-element JSON list [{...}] if Gemini wraps the object in an array
                if (is_array($decoded) && array_is_list($decoded) && isset($decoded[0]) && is_array($decoded[0])) {
                    $decoded = $decoded[0];
                }

                if (is_array($decoded)) {
                    return $decoded;
                }

                Log::warning('Gemini API returned unparseable JSON', [
                    'model'   => $model,
                    'snippet' => Str::limit($clean, 200),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gemini API request exception', ['model' => $model, 'error' => $e->getMessage()]);
                if (!$isUnitTest) {
                    Cache::put($cooldownKey, true, 1800);
                }
            }
        }

        return null;
    }

    private function normalizeProductType(string $rawType, array $validTypes): string
    {
        $clean = strtolower(trim($rawType));
        if (in_array($clean, $validTypes, true)) {
            return $clean;
        }

        $aliases = [
            'shoes'  => ['sepatu', 'shoe', 'sneaker', 'sneakers', 'footwear', 'boot', 'boots', 'sandal', 'loafers'],
            'hat'    => ['topi', 'cap', 'beanie', 'bucket hat', 'headwear'],
            'bag'    => ['tas', 'backpack', 'tote', 'sling bag', 'ransel', 'waistbag'],
            'jacket' => ['jaket', 'outer', 'outerwear', 'coat', 'parka', 'windbreaker', 'varsity', 'blazer', 'denim jacket'],
            'hoodie' => ['sweater', 'crewneck', 'sweatshirt', 'pullover', 'fleece', 'zip hoodie'],
            'shirt'  => ['kemeja', 'flanel', 'flannel', 'oxford', 'blouse'],
            'tshirt' => ['kaos', 't-shirt', 'tee', 'knit', 'rajut', 'polo'],
            'pants'  => ['celana', 'jeans', 'chino', 'cargo', 'trouser', 'trousers', 'denim pants'],
            'shorts' => ['celana pendek', 'short', 'boardshort'],
            'dress'  => ['gaun', 'rok', 'skirt', 'midi dress'],
            'scarf'  => ['syal', 'shawl', 'bandana'],
        ];

        foreach ($aliases as $canonical => $words) {
            if (!in_array($canonical, $validTypes, true)) {
                continue;
            }
            foreach ($words as $w) {
                if (str_contains($clean, $w)) {
                    return $canonical;
                }
            }
        }

        return in_array('hoodie', $validTypes, true) ? 'hoodie' : ($validTypes[0] ?? 'hoodie');
    }
}
