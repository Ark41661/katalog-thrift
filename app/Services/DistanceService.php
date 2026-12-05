<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DistanceService
{
    const STORE_LAT = -6.1839;
    const STORE_LNG = 106.8698;
    const STORE_CITY = 'Cempaka Putih, Jakarta Pusat';

    const EARTH_RADIUS_KM = 6371;

    /** Geocode city name → [lat, lng] via Nominatim (free, no key) */
    public static function geocode(string $city): array
    {
        $cacheKey = 'geocode_' . md5(strtolower(trim($city)));

        return Cache::remember($cacheKey, 86400 * 30, function () use ($city) {
            $response = Http::withHeaders([
                'User-Agent' => 'KatalogThrift/1.0 (https://thrifthub.test)',
            ])->get('https://nominatim.openstreetmap.org/search', [
                'q'      => $city . ', Indonesia',
                'format' => 'json',
                'limit'  => 1,
            ]);

            if ($response->failed()) {
                return ['lat' => null, 'lng' => null];
            }

            $data = $response->json();

            if (empty($data)) {
                return ['lat' => null, 'lng' => null];
            }

            return [
                'lat' => (float) $data[0]['lat'],
                'lng' => (float) $data[0]['lon'],
            ];
        });
    }

    /** Get driving distance via OSRM, fallback to Haversine (straight-line) */
    public static function getDistance(float $destLat, float $destLng): array
    {
        $origin = self::STORE_LAT . ',' . self::STORE_LNG;
        $dest   = $destLat . ',' . $destLng;

        // Try OSRM first (free, no key)
        try {
            $response = Http::timeout(5)->get("https://router.project-osrm.org/route/v1/driving/{$origin};{$dest}", [
                'overview' => 'false',
                'alternatives' => 'false',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (($data['code'] ?? '') === 'Ok' && !empty($data['routes'])) {
                    $distanceMeters = $data['routes'][0]['distance'];
                    $durationSecs   = $data['routes'][0]['duration'];
                    return [
                        'distance_km' => (int) round($distanceMeters / 1000),
                        'duration'    => self::formatDuration($durationSecs),
                        'source'      => 'osrm',
                    ];
                }
            }
        } catch (\Exception $e) {
            // fallback to Haversine
        }

        // Haversine formula fallback
        $lat1 = deg2rad(self::STORE_LAT);
        $lat2 = deg2rad($destLat);
        $dlat = $lat2 - $lat1;
        $dlng = deg2rad($destLng - self::STORE_LNG);

        $a = sin($dlat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dlng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $km = self::EARTH_RADIUS_KM * $c;

        $avgSpeed = $km > 100 ? 60 : 30;
        $mins = round($km / $avgSpeed * 60);
        if ($mins < 60) {
            $duration = '~' . $mins . ' menit';
        } else {
            $duration = '~' . floor($mins / 60) . ' jam ' . ($mins % 60 > 0 ? ($mins % 60) . ' menit' : '');
        }
        return [
            'distance_km' => (int) round($km),
            'duration'    => $duration,
            'source'      => 'haversine',
        ];
    }

    /** Get distance + zone by city name */
    public static function getDistanceAndZone(string $city): array
    {
        $coords = self::geocode($city);

        if ($coords['lat'] === null || $coords['lng'] === null) {
            return [
                'distance_km' => 0,
                'duration'    => '-',
                'source'      => 'unavailable',
                'lat'         => null,
                'lng'         => null,
                'zone'        => ShippingService::getZone($city),
            ];
        }

        $distance = self::getDistance($coords['lat'], $coords['lng']);

        $zone = ShippingService::getZone($city);
        $zone['cod_available'] = $distance['distance_km'] > 0 && $distance['distance_km'] <= 20;

        return array_merge($distance, [
            'lat'  => $coords['lat'],
            'lng'  => $coords['lng'],
            'zone' => $zone,
        ]);
    }

    /** Reverse geocode: lat/lng → address info */
    public static function reverseGeocode(float $lat, float $lng): array
    {
        $cacheKey = 'revgeo_' . md5("{$lat},{$lng}");

        return Cache::remember($cacheKey, 86400 * 30, function () use ($lat, $lng) {
            $response = Http::withHeaders([
                'User-Agent' => 'KatalogThrift/1.0 (https://thrifthub.test)',
            ])->get('https://nominatim.openstreetmap.org/reverse', [
                'lat'    => $lat,
                'lon'    => $lng,
                'format' => 'json',
                'addressdetails' => 1,
            ]);

            if ($response->failed()) {
                return ['city' => null, 'province' => null, 'display_name' => null];
            }

            $data = $response->json();
            $addr = $data['address'] ?? [];

            $city = $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['county'] ?? null;
            $province = $addr['state'] ?? $addr['region'] ?? null;

            // Jakarta is sometimes in 'county' instead of 'city' in Nominatim
            if (!$city && isset($addr['county'])) {
                $city = $addr['county'];
            }
            // For Jakarta, state might not exist — use 'Daerah Khusus Ibukota Jakarta'
            if (!$province && $city && str_contains($city, 'Jakarta')) {
                $province = 'Daerah Khusus Ibukota Jakarta';
            }

            return [
                'city'         => $city,
                'province'     => $province,
                'postal_code'  => $addr['postcode'] ?? null,
                'display_name' => $data['display_name'] ?? null,
            ];
        });
    }

    private static function formatDuration(float $seconds): string
    {
        if ($seconds < 60) return round($seconds) . ' detik';
        if ($seconds < 3600) return round($seconds / 60) . ' menit';
        $h = floor($seconds / 3600);
        $m = round(($seconds % 3600) / 60);
        return $h . ' jam ' . ($m > 0 ? $m . ' menit' : '');
    }
}
