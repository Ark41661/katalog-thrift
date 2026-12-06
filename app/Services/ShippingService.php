<?php

namespace App\Services;

class ShippingService
{
    public const FREE_KM = 4;
    public const BASE_FLAT = 7000;       // 0-4 km flat Rp 7.000 (sinkron Frontend & Backend)
    public const PER_KM = 2500;          // +Rp 2.500 per km setelah 4 km
    public const MAX_TOKO_KM = 25;       // Batas maksimal jarak Kurir Toko
    public const MAX_COD_KM = 20;        // Batas maksimal jarak COD
    public const MAX_WEIGHT_KG = 20;
    public const STORE_CITY = 'Jakarta Pusat';

    /**
     * Detect delivery zone & pricing tier by city AND optional province.
     * Handles prefixes ("Kota Bandung", "Kab. Bekasi") and Nominatim aliases ("Daerah Khusus Ibukota Jakarta").
     */
    public static function getZone(string $city, ?string $province = null): array
    {
        $cleanCity = IndonesiaRegionService::stripCityPrefix($city);
        $normProv = IndonesiaRegionService::normalizeProvince($province)
            ?? IndonesiaRegionService::findProvinceByCity($city);

        $jabodetabekCities = [
            'jakarta pusat', 'central jakarta',
            'jakarta selatan', 'south jakarta',
            'jakarta barat', 'west jakarta',
            'jakarta timur', 'east jakarta',
            'jakarta utara', 'north jakarta',
            'jakarta',
            'bogor', 'depok', 'tangerang', 'tangerang selatan', 'bekasi',
        ];

        // 1. Jakarta Pusat
        if (in_array($cleanCity, ['jakarta pusat', 'central jakarta'], true)) {
            return [
                'zone'           => 'pusat',
                'tier'           => 'pusat',
                'province'       => 'DKI Jakarta',
                'courier_type'   => 'toko',
                'toko_available' => true,
                'label'          => 'Jakarta Pusat',
                'courier_label'  => 'Kurir Toko (Armada Motor) / Ekspedisi',
            ];
        }

        // 2. Jabodetabek
        if (in_array($cleanCity, $jabodetabekCities, true) || $normProv === 'DKI Jakarta') {
            return [
                'zone'           => 'jabodetabek',
                'tier'           => 'jabodetabek',
                'province'       => $normProv ?? 'DKI Jakarta',
                'courier_type'   => 'toko',
                'toko_available' => true,
                'label'          => 'Jabodetabek',
                'courier_label'  => 'Kurir Toko (≤25 km) / Ekspedisi',
            ];
        }

        // 3. Determine tier via IndonesiaRegionService province lookup
        $tier = IndonesiaRegionService::tierForProvince($normProv);

        if (in_array($tier, ['jawa_dekat', 'jawa'], true)) {
            return [
                'zone'           => 'jawa',
                'tier'           => $tier,
                'province'       => $normProv ?? 'Pulau Jawa',
                'courier_type'   => 'ekspedisi',
                'toko_available' => false,
                'label'          => $tier === 'jawa_dekat' ? 'Jawa Barat & Banten' : 'Pulau Jawa',
                'courier_label'  => 'Ekspedisi (JNE / J&T / SiCepat)',
            ];
        }

        $effectiveTier = $tier ?? 'sumatera_bali';
        $label = match ($effectiveTier) {
            'sumatera_bali'       => 'Sumatera, Bali & NTB',
            'kalimantan_sulawesi' => 'Kalimantan & Sulawesi',
            'timur'               => 'NTT, Maluku & Papua',
            default               => 'Luar Pulau Jawa',
        };

        return [
            'zone'           => 'luar_pulau',
            'tier'           => $effectiveTier,
            'province'       => $normProv ?? 'Luar Pulau Jawa',
            'courier_type'   => 'ekspedisi',
            'toko_available' => false,
            'label'          => $label,
            'courier_label'  => 'Ekspedisi (JNE / J&T / SiCepat)',
        ];
    }

    /**
     * Authoritative Kurir Toko cost calculation (single source of truth for backend & frontend).
     */
    public static function calculate(int $distanceKm): array
    {
        $distanceKm = max(0, $distanceKm);

        if ($distanceKm <= self::FREE_KM) {
            $cost = self::BASE_FLAT;
        } else {
            $cost = self::BASE_FLAT + (($distanceKm - self::FREE_KM) * self::PER_KM);
        }

        return [
            'cost'         => (int) round($cost),
            'distance_km'  => $distanceKm,
            'method'       => 'motor',
            'method_label' => 'Kurir Toko (Armada Sepeda Motor)',
            'weight_limit' => self::MAX_WEIGHT_KG . ' kg',
            'formula'      => [
                'free_km'     => self::FREE_KM,
                'base_flat'   => self::BASE_FLAT,
                'per_km'      => self::PER_KM,
                'max_toko_km' => self::MAX_TOKO_KM,
                'max_cod_km'  => self::MAX_COD_KM,
            ],
        ];
    }

    /**
     * Hybrid Expedition Options (origin-aware!):
     * 1) Try live RajaOngkir V2 (Komerce) if explicitly enabled & configured.
     * 2) Fallback (default — 100% reliable, instant, zero cost) to deterministic Indonesian regional rate table × kg,
     *    adjusted when partner ships from the same city or same province as the buyer!
     */
    public static function getExpeditionOptions(
        string $city,
        ?string $province = null,
        int $weightGrams = 500,
        ?string $originCity = null,
        ?string $originProvince = null
    ): array {
        $weightGrams = max(500, $weightGrams);
        $billableKg = max(1, (int) ceil($weightGrams / 1000));

        // Optional live Komerce V2 rates
        $liveServices = RajaOngkirService::getCosts($city, $province, $weightGrams);
        if (!empty($liveServices)) {
            return [
                'source'       => 'rajaongkir_v2',
                'weight_grams' => $weightGrams,
                'billable_kg'  => $billableKg,
                'services'     => $liveServices,
            ];
        }

        $zone = self::getZone($city, $province);
        $tier = self::resolveOriginAwareTier($city, $province, $zone['tier'], $originCity, $originProvince);

        // Per-kg realistic baseline rates from Jakarta Pusat (IDR)
        $ratesByTier = [
            'pusat' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 9000,  'etd' => '1-2 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 10000, 'etd' => '1-2 hari'],
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat', 'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 10500, 'etd' => '1-2 hari'],
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'YES', 'description' => 'Yakin Esok Sampai','rate' => 18000, 'etd' => '1 hari'],
            ],
            'jabodetabek' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 10000, 'etd' => '1-2 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 11000, 'etd' => '1-2 hari'],
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat', 'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 11500, 'etd' => '1-2 hari'],
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'YES', 'description' => 'Yakin Esok Sampai','rate' => 19000, 'etd' => '1 hari'],
            ],
            'jawa_dekat' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 14000, 'etd' => '2-3 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 15000, 'etd' => '2-3 hari'],
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat', 'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 15500, 'etd' => '2-3 hari'],
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'YES', 'description' => 'Yakin Esok Sampai','rate' => 26000, 'etd' => '1 hari'],
            ],
            'jawa' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 19000, 'etd' => '2-4 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 20000, 'etd' => '2-4 hari'],
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat', 'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 21000, 'etd' => '2-4 hari'],
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'YES', 'description' => 'Yakin Esok Sampai','rate' => 34000, 'etd' => '1-2 hari'],
            ],
            'sumatera_bali' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 27000, 'etd' => '3-5 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 28000, 'etd' => '3-5 hari'],
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat', 'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 29000, 'etd' => '3-5 hari'],
            ],
            'kalimantan_sulawesi' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 36000, 'etd' => '4-6 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 38000, 'etd' => '4-6 hari'],
                ['courier' => 'sicepat', 'courier_name' => 'SiCepat', 'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 39000, 'etd' => '4-6 hari'],
            ],
            'timur' => [
                ['courier' => 'jne',     'courier_name' => 'JNE',     'service' => 'REG', 'description' => 'Layanan Reguler',  'rate' => 52000, 'etd' => '5-8 hari'],
                ['courier' => 'jnt',     'courier_name' => 'J&T',     'service' => 'EZ',  'description' => 'Reguler Express',  'rate' => 55000, 'etd' => '5-8 hari'],
            ],
        ];

        $rows = $ratesByTier[$tier] ?? $ratesByTier['sumatera_bali'];
        $services = array_map(function ($row) use ($billableKg) {
            return [
                'key'          => "{$row['courier']}_{$row['service']}",
                'courier'      => $row['courier'],
                'courier_name' => $row['courier_name'],
                'service'      => $row['service'],
                'description'  => $row['description'],
                'cost'         => $row['rate'] * $billableKg,
                'etd'          => $row['etd'],
                'source'       => 'regional_table',
            ];
        }, $rows);

        return [
            'source'       => 'regional_table',
            'weight_grams' => $weightGrams,
            'billable_kg'  => $billableKg,
            'services'     => $services,
        ];
    }

    /**
     * Adjust pricing tier when partner has a custom origin city/province.
     * Same city -> 'pusat' (Rp9.000/kg), same province -> 'jabodetabek' (Rp10.000/kg), etc.
     */
    private static function resolveOriginAwareTier(
        string $destCity,
        ?string $destProvince,
        string $defaultDestTier,
        ?string $originCity,
        ?string $originProvince
    ): string {
        if (!$originCity && !$originProvince) {
            return $defaultDestTier;
        }

        $cleanOriginCity = $originCity ? IndonesiaRegionService::stripCityPrefix($originCity) : '';
        $cleanDestCity = IndonesiaRegionService::stripCityPrefix($destCity);

        $normOriginProv = IndonesiaRegionService::normalizeProvince($originProvince)
            ?? ($originCity ? IndonesiaRegionService::findProvinceByCity($originCity) : null);
        $normDestProv = IndonesiaRegionService::normalizeProvince($destProvince)
            ?? IndonesiaRegionService::findProvinceByCity($destCity);

        // If origin is Jakarta / DKI Jakarta, default table is already Jakarta-centric
        if ($normOriginProv === 'DKI Jakarta') {
            return $defaultDestTier;
        }

        // Same city (e.g. Mitra Kota Bandung -> Pembeli Kota Bandung)
        if ($cleanOriginCity !== '' && $cleanOriginCity === $cleanDestCity) {
            return 'pusat';
        }

        // Same province (e.g. Mitra Bandung -> Pembeli Cirebon, both Jawa Barat)
        if ($normOriginProv && $normDestProv && $normOriginProv === $normDestProv) {
            return 'jabodetabek';
        }

        // Both on Java island
        $originTier = IndonesiaRegionService::tierForProvince($normOriginProv);
        $javaTiers = ['pusat', 'jabodetabek', 'jawa_dekat', 'jawa'];
        if (in_array($originTier, $javaTiers, true) && in_array($defaultDestTier, $javaTiers, true)) {
            return 'jawa';
        }

        // Same outer-island group (e.g. both Sumatera/Bali or both Kalimantan/Sulawesi)
        if ($originTier && $originTier === $defaultDestTier) {
            return 'jawa';
        }

        return $defaultDestTier;
    }

    /**
     * Unified quote payload used by both frontend AJAX quote and authoritative checkout submission.
     */
    public static function buildQuote(
        string $city,
        ?string $province = null,
        int $weightGrams = 500,
        ?float $lat = null,
        ?float $lng = null,
        ?string $originCity = null,
        ?string $originProvince = null
    ): array {
        $distInfo = DistanceService::getDistanceAndZone($city, $province, $lat, $lng);
        $zone = $distInfo['zone'];
        $distanceKm = (int) $distInfo['distance_km'];

        $normOriginProv = IndonesiaRegionService::normalizeProvince($originProvince)
            ?? ($originCity ? IndonesiaRegionService::findProvinceByCity($originCity) : null);
        $isCustomNonJakartaOrigin = $normOriginProv !== null && $normOriginProv !== 'DKI Jakarta';

        if ($isCustomNonJakartaOrigin) {
            $sameCity = $originCity && IndonesiaRegionService::stripCityPrefix($originCity) === IndonesiaRegionService::stripCityPrefix($city);
            $tokoAvailable = $sameCity;
            $codAvailable = $sameCity;
            if ($sameCity) {
                $distanceKm = 4;
            }
        } else {
            $tokoAvailable = (bool) $zone['toko_available'] && $distanceKm <= self::MAX_TOKO_KM;
            $codAvailable = $tokoAvailable && $distanceKm > 0 && $distanceKm <= self::MAX_COD_KM;
        }

        $tokoCalc = self::calculate($distanceKm);
        $expData = self::getExpeditionOptions($city, $province, $weightGrams, $originCity, $originProvince);

        $originLabel = $originCity
            ? ($originProvince ? "{$originCity}, {$originProvince}" : $originCity)
            : config('catalog.store_city', DistanceService::STORE_CITY);

        return [
            'zone'           => $zone,
            'origin_label'   => $originLabel,
            'distance_km'    => $distanceKm,
            'duration'       => $distInfo['duration'] ?? '-',
            'distance_source'=> $distInfo['source'] ?? 'zone_estimate',
            'lat'            => $distInfo['lat'],
            'lng'            => $distInfo['lng'],
            'toko_available' => $tokoAvailable,
            'cod_available'  => $codAvailable,
            'toko_shipping'  => $tokoCalc,
            'expedition'     => $expData,
            'default_courier'=> $tokoAvailable ? 'toko' : 'ekspedisi',
        ];
    }

    /**
     * Authoritative server-side shipping resolution for CheckoutController::store().
     * NEVER trusts client-supplied shipping or expedition costs.
     */
    public static function resolveForCheckout(
        string $city,
        ?string $province,
        int $weightGrams,
        ?string $requestedCourierType,
        ?string $requestedExpeditionCourier,
        ?string $requestedExpeditionService,
        string $requestedPaymentMethod,
        ?float $lat = null,
        ?float $lng = null,
        ?string $originCity = null,
        ?string $originProvince = null
    ): array {
        $quote = self::buildQuote($city, $province, $weightGrams, $lat, $lng, $originCity, $originProvince);

        // Enforce courier eligibility on server
        $courierType = ($requestedCourierType === 'toko' && $quote['toko_available'])
            ? 'toko'
            : 'ekspedisi';

        $shippingCost = 0;
        $expeditionCost = 0;
        $expCourier = null;
        $expService = null;
        $expEtd = null;

        if ($courierType === 'toko') {
            $shippingCost = (int) $quote['toko_shipping']['cost'];
        } else {
            $services = $quote['expedition']['services'] ?? [];
            $matched = null;

            foreach ($services as $srv) {
                if (
                    strtolower($srv['courier']) === strtolower((string) $requestedExpeditionCourier)
                    && strtoupper($srv['service']) === strtoupper((string) $requestedExpeditionService)
                ) {
                    $matched = $srv;
                    break;
                }
            }

            // Fallback to first (cheapest) authoritative option if selection wasn't matched
            $matched = $matched ?? ($services[0] ?? null);

            if ($matched) {
                $expeditionCost = (int) $matched['cost'];
                $expCourier = $matched['courier'];
                $expService = $matched['service'];
                $expEtd = $matched['etd'];
            }
        }

        // COD strictly only allowed for Kurir Toko within MAX_COD_KM
        $codAllowed = $courierType === 'toko' && $quote['cod_available'];
        $paymentMethod = ($requestedPaymentMethod === 'cod' && $codAllowed) ? 'cod' : 'transfer';

        return [
            'zone'               => $quote['zone']['zone'],
            'distance_km'        => $quote['distance_km'],
            'courier_type'       => $courierType,
            'shipping_method'    => $courierType === 'ekspedisi' ? 'ekspedisi' : 'motor',
            'shipping_cost'      => $shippingCost,
            'expedition_cost'    => $expeditionCost,
            'expedition_courier' => $expCourier,
            'expedition_service' => $expService,
            'expedition_etd'     => $expEtd,
            'cod_enabled'        => $paymentMethod === 'cod',
            'payment_method'     => $paymentMethod,
            'lat'                => $quote['lat'],
            'lng'                => $quote['lng'],
        ];
    }

    public static function calculateTotal(int $subtotal, int $distanceKm): array
    {
        $shipping = self::calculate($distanceKm);
        return [
            'shipping_cost' => $shipping['cost'],
            'distance_km'   => $shipping['distance_km'],
            'subtotal'      => $subtotal,
            'total'         => $subtotal + $shipping['cost'],
        ];
    }
}
