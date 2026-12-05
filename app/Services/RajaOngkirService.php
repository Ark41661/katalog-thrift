<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optional RajaOngkir V2 (Komerce) integration.
 * Strict 5s timeout & full try/catch — always falls back gracefully to ShippingService regional rates.
 */
class RajaOngkirService
{
    public const DEFAULT_WEIGHT_GRAMS = 500;

    public static function isConfigured(): bool
    {
        return (bool) config('services.rajaongkir.v2_enabled', false)
            && !empty(config('services.rajaongkir.key'));
    }

    private static function baseUrl(): string
    {
        return rtrim((string) config('services.rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1'), '/');
    }

    /**
     * Search destination ID on Komerce RajaOngkir V2.
     */
    public static function findDestinationId(string $query): ?string
    {
        if (!self::isConfigured()) {
            return null;
        }

        $needle = trim($query);
        if ($needle === '') {
            return null;
        }

        $cacheKey = 'rajaongkir_v2_dest_' . md5(strtolower($needle));

        return Cache::remember($cacheKey, 86400 * 7, function () use ($needle) {
            try {
                $response = Http::timeout(5)
                    ->withHeaders(['key' => config('services.rajaongkir.key')])
                    ->get(self::baseUrl() . '/destination/domestic-destination', [
                        'search' => $needle,
                        'limit'  => 5,
                        'offset' => 0,
                    ]);

                if ($response->failed()) {
                    return null;
                }

                $first = $response->json('data.0');
                return isset($first['id']) ? (string) $first['id'] : null;
            } catch (\Throwable $e) {
                Log::warning('RajaOngkir V2 destination lookup failed', ['error' => $e->getMessage()]);
                return null;
            }
        });
    }

    /**
     * Get domestic shipping costs via Komerce RajaOngkir V2.
     * Returns empty array on any failure so ShippingService falls back cleanly.
     */
    public static function getCosts(string $city, ?string $province = null, int $weightGrams = self::DEFAULT_WEIGHT_GRAMS): array
    {
        if (!self::isConfigured()) {
            return [];
        }

        $destQuery = IndonesiaRegionService::stripCityPrefix($city);
        $destId = self::findDestinationId($destQuery);
        if (!$destId && $province) {
            $destId = self::findDestinationId($province);
        }
        if (!$destId) {
            return [];
        }

        $originId = (string) config('services.rajaongkir.origin_city_id', '152');
        $weight = max(100, $weightGrams);
        $cacheKey = "rajaongkir_v2_cost_{$originId}_{$destId}_{$weight}";

        return Cache::remember($cacheKey, 3600, function () use ($originId, $destId, $weight) {
            try {
                $response = Http::timeout(5)
                    ->asForm()
                    ->withHeaders(['key' => config('services.rajaongkir.key')])
                    ->post(self::baseUrl() . '/calculate/domestic-cost', [
                        'origin'      => $originId,
                        'destination' => $destId,
                        'weight'      => $weight,
                        'courier'     => 'jne:jnt:sicepat:pos',
                    ]);

                if ($response->failed()) {
                    return [];
                }

                $rows = $response->json('data') ?? [];
                if (!is_array($rows) || empty($rows)) {
                    return [];
                }

                $services = [];
                foreach ($rows as $row) {
                    $cost = (int) ($row['cost'] ?? 0);
                    if ($cost <= 0) {
                        continue;
                    }
                    $code = strtolower((string) ($row['code'] ?? 'ekspedisi'));
                    $serviceCode = (string) ($row['service'] ?? 'REG');
                    $services[] = [
                        'key'          => "{$code}_{$serviceCode}",
                        'courier'      => $code,
                        'courier_name' => (string) ($row['name'] ?? strtoupper($code)),
                        'service'      => $serviceCode,
                        'description'  => (string) ($row['description'] ?? 'Pengiriman Reguler'),
                        'cost'         => $cost,
                        'etd'          => (string) ($row['etd'] ?? '2-4 hari'),
                        'source'       => 'rajaongkir_v2',
                    ];
                }

                usort($services, fn($a, $b) => $a['cost'] <=> $b['cost']);
                return array_slice($services, 0, 6);
            } catch (\Throwable $e) {
                Log::warning('RajaOngkir V2 cost lookup failed', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }
}
