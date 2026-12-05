<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RajaOngkirService
{
    const BASE_URL = 'https://api.rajaongkir.com/starter';
    const ORIGIN_CITY_ID = '152'; // Jakarta Pusat
    const DEFAULT_WEIGHT_GRAMS = 500; // ~500g per clothing item

    /** Get all cities (cached 24h) */
    public static function getCities(): array
    {
        return Cache::remember('rajaongkir_cities', 86400, function () {
            $response = Http::withHeaders([
                'key' => config('services.rajaongkir.key'),
            ])->get(self::BASE_URL . '/city');

            if ($response->failed()) {
                Log::error('RajaOngkir: failed to fetch cities', ['status' => $response->status()]);
                return [];
            }

            $data = $response->json();
            return $data['rajaongkir']['results'] ?? [];
        });
    }

    /** Find city ID by name (case-insensitive, partial match) */
    public static function findCityId(string $cityName): ?string
    {
        $cities = self::getCities();
        $needle = strtolower(trim($cityName));

        foreach ($cities as $city) {
            $cityNameLower = strtolower($city['city_name']);
            $type = strtolower($city['type'] ?? '');
            $fullName = $type . ' ' . $cityNameLower;

            if (
                $cityNameLower === $needle ||
                $fullName === $needle ||
                str_contains($cityNameLower, $needle) ||
                str_contains($fullName, $needle)
            ) {
                return (string) $city['city_id'];
            }
        }

        return null;
    }

    /** Get shipping cost from RajaOngkir */
    public static function getCost(string $destCityId, string $courier, int $weight = self::DEFAULT_WEIGHT_GRAMS): array
    {
        $cacheKey = "rajaongkir_cost_{$destCityId}_{$courier}_{$weight}";

        return Cache::remember($cacheKey, 3600, function () use ($destCityId, $courier, $weight) {
            $response = Http::withHeaders([
                'key' => config('services.rajaongkir.key'),
            ])->post(self::BASE_URL . '/cost', [
                'origin'      => self::ORIGIN_CITY_ID,
                'destination' => $destCityId,
                'weight'      => $weight,
                'courier'     => $courier,
            ]);

            if ($response->failed()) {
                Log::error('RajaOngkir: failed to get cost', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return [];
            }

            $data = $response->json();
            $results = $data['rajaongkir']['results'][0] ?? null;

            if (!$results) return [];

            $services = [];
            foreach ($results['costs'] ?? [] as $cost) {
                $value = $cost['cost'][0]['value'] ?? 0;
                $etd = $cost['cost'][0]['etd'] ?? '';
                $services[] = [
                    'service'     => $cost['service'],
                    'description' => $cost['description'],
                    'cost'        => (int) $value,
                    'etd'         => $etd,
                    'courier'     => $results['code'],
                    'courier_name'=> $results['name'],
                ];
            }

            return $services;
        });
    }

    /** Get costs for multiple couriers */
    public static function getCostsForCouriers(string $destCityId, array $couriers, int $weight = self::DEFAULT_WEIGHT_GRAMS): array
    {
        $all = [];
        foreach ($couriers as $courier) {
            $services = self::getCost($destCityId, $courier, $weight);
            $all = array_merge($all, $services);
        }
        // Sort by cost ascending
        usort($all, fn($a, $b) => $a['cost'] <=> $b['cost']);
        return $all;
    }

    /** Check if API key is configured */
    public static function isConfigured(): bool
    {
        return !empty(config('services.rajaongkir.key'));
    }
}