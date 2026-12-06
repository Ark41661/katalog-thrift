<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Hybrid AI Engine for ThriftHub (Tahap 1):
 * - Uses Google Gemini 2.0 Flash when GEMINI_API_KEY is configured.
 * - Seamlessly falls back to a deterministic Smart Local Engine when offline / unconfigured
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
            $bytes = file_get_contents($image->getRealPath());
            if ($bytes === false) {
                return null;
            }

            $mime = $image->getMimeType() ?: 'image/jpeg';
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
                    'temperature'      => 0.3,
                    'responseMimeType' => 'application/json',
                ],
            ];

            $data = $this->postGemini($payload);
            if (!is_array($data) || empty($data['name'])) {
                return null;
            }

            $validTypes = array_keys(config('catalog.product_types', []));
            $type = in_array($data['product_type'] ?? '', $validTypes, true) ? $data['product_type'] : 'hoodie';
            $validStyles = ['casual', 'streetwear', 'vintage', 'formal', 'sporty'];
            $style = in_array(strtolower((string) ($data['style_type'] ?? '')), $validStyles, true)
                ? strtolower((string) $data['style_type'])
                : 'casual';

            return [
                'name'         => Str::limit(trim((string) $data['name']), 120, ''),
                'brand'        => Str::limit(trim((string) ($data['brand'] ?? 'Preloved Pilihan')), 60, ''),
                'product_type' => $type,
                'style_type'   => $style,
                'color'        => Str::limit(trim((string) ($data['color'] ?? 'Netral')), 40, ''),
                'size'         => Str::limit(trim((string) ($data['size'] ?? 'L')), 20, ''),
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
                    'temperature'      => 0.4,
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
                    'temperature'      => 0.3,
                    'responseMimeType' => 'application/json',
                ],
            ]);

            $text = trim((string) ($data['summary'] ?? ''));
            return $text !== '' ? $text : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ─── GEMINI HTTP HELPER ────────────────────────────────────────────────

    private function postGemini(array $payload): ?array
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-2.0-flash');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $response = Http::timeout(15)->post($url, $payload);
        if (!$response->successful()) {
            Log::warning('Gemini API HTTP error', ['status' => $response->status()]);
            return null;
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (!is_string($text) || trim($text) === '') {
            return null;
        }

        // Strip accidental markdown fences
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
        $decoded = json_decode($clean, true);

        return is_array($decoded) ? $decoded : null;
    }
}
