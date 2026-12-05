<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DistanceService
{
    public const STORE_LAT = -6.1839;
    public const STORE_LNG = 106.8698;
    public const STORE_CITY = 'Cempaka Putih, Jakarta Pusat';
    public const EARTH_RADIUS_KM = 6371;

    public static function storeLat(): float
    {
        return (float) config('catalog.store_lat', self::STORE_LAT);
    }

    public static function storeLng(): float
    {
        return (float) config('catalog.store_lng', self::STORE_LNG);
    }

    private static function userAgent(): string
    {
        $appName = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) config('app.name', 'KatalogThrift')) ?: 'KatalogThrift';
        $appUrl = (string) config('app.url', 'https://thrifthub.alwaysdata.net');
        return "{$appName}/2.0 ({$appUrl})";
    }

    /**
     * Search address suggestions (Geoapify if configured, else cached Nominatim via backend).
     * Never call Nominatim directly from client browsers on-type.
     */
    public static function searchAddresses(string $query, int $limit = 5): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 3) {
            return [];
        }

        $cacheKey = 'addr_search_v2_' . md5(strtolower($q) . '_' . $limit);

        return Cache::remember($cacheKey, 86400 * 7, function () use ($q, $limit) {
            $geoapifyKey = config('services.geoapify.key');

            // 1. Prefer Geoapify Autocomplete (free 3k/day, built for search-as-you-type)
            if (!empty($geoapifyKey)) {
                try {
                    $response = Http::timeout(4)->get('https://api.geoapify.com/v1/geocode/autocomplete', [
                        'text'    => $q,
                        'filter'  => 'countrycode:id',
                        'lang'    => 'id',
                        'limit'   => $limit,
                        'apiKey'  => $geoapifyKey,
                    ]);

                    if ($response->successful()) {
                        $features = $response->json('features') ?? [];
                        $results = [];
                        foreach ($features as $f) {
                            $p = $f['properties'] ?? [];
                            if (!isset($p['lat'], $p['lon'])) {
                                continue;
                            }
                            $results[] = [
                                'lat'          => (float) $p['lat'],
                                'lng'          => (float) $p['lon'],
                                'display_name' => $p['formatted'] ?? $q,
                                'city'         => $p['city'] ?? $p['county'] ?? $p['suburb'] ?? null,
                                'province'     => IndonesiaRegionService::normalizeProvince($p['state'] ?? null),
                                'postal_code'  => $p['postcode'] ?? null,
                                'source'       => 'geoapify',
                            ];
                        }
                        if (!empty($results)) {
                            return $results;
                        }
                    }
                } catch (\Throwable $e) {
                    // Fall back to Nominatim
                }
            }

            // 2. Backend-proxied Nominatim fallback (cached 7 days)
            try {
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => self::userAgent()])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q'              => $q,
                        'countrycodes'   => 'id',
                        'format'         => 'json',
                        'addressdetails' => 1,
                        'limit'          => $limit,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (is_array($data)) {
                        return array_values(array_filter(array_map(function ($item) {
                            if (!isset($item['lat'], $item['lon'])) {
                                return null;
                            }
                            $addr = $item['address'] ?? [];
                            [$city, $province] = self::extractIndonesiaCityProvince($addr, $item['display_name'] ?? '');

                            return [
                                'lat'          => (float) $item['lat'],
                                'lng'          => (float) $item['lon'],
                                'display_name' => $item['display_name'] ?? '',
                                'city'         => $city,
                                'province'     => $province,
                                'postal_code'  => $addr['postcode'] ?? null,
                                'source'       => 'nominatim',
                            ];
                        }, $data)));
                    }
                }
            } catch (\Throwable $e) {
                // Gracefully return empty
            }

            return [];
        });
    }

    /** Geocode city/address → [lat, lng] */
    public static function geocode(string $city): array
    {
        $results = self::searchAddresses($city, 1);
        if (!empty($results)) {
            return [
                'lat'          => $results[0]['lat'],
                'lng'          => $results[0]['lng'],
                'display_name' => $results[0]['display_name'] ?? null,
                'city'         => $results[0]['city'] ?? null,
                'province'     => $results[0]['province'] ?? null,
                'postal_code'  => $results[0]['postal_code'] ?? null,
            ];
        }

        return ['lat' => null, 'lng' => null];
    }

    /**
     * Get driving distance via OSRM (FIXED: lng,lat order!), fallback to road-adjusted Haversine.
     */
    public static function getDistance(float $destLat, float $destLng): array
    {
        $originLat = self::storeLat();
        $originLng = self::storeLng();

        // Cache rounded to ~110m precision to minimize external OSRM calls
        $cacheKey = sprintf('dist_v2_%.3f_%.3f_%.3f_%.3f', $originLat, $originLng, $destLat, $destLng);

        return Cache::remember($cacheKey, 86400 * 14, function () use ($originLat, $originLng, $destLat, $destLng) {
            // OSRM strictly expects {longitude},{latitude};{longitude},{latitude}
            $origin = "{$originLng},{$originLat}";
            $dest   = "{$destLng},{$destLat}";

            try {
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => self::userAgent()])
                    ->get("https://router.project-osrm.org/route/v1/driving/{$origin};{$dest}", [
                        'overview'     => 'false',
                        'alternatives' => 'false',
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (($data['code'] ?? '') === 'Ok' && !empty($data['routes'][0]['distance'])) {
                        $distanceMeters = (float) $data['routes'][0]['distance'];
                        $durationSecs   = (float) ($data['routes'][0]['duration'] ?? 0);

                        return [
                            'distance_km' => max(1, (int) round($distanceMeters / 1000)),
                            'duration'    => self::formatDuration($durationSecs),
                            'source'      => 'osrm',
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Fallback to Haversine
            }

            // Road-adjusted Haversine fallback (straight-line × 1.3 approximates urban road network)
            $lat1 = deg2rad($originLat);
            $lat2 = deg2rad($destLat);
            $dlat = $lat2 - $lat1;
            $dlng = deg2rad($destLng - $originLng);

            $a = sin($dlat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dlng / 2) ** 2;
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $straightKm = self::EARTH_RADIUS_KM * $c;
            $roadKm = $straightKm < 0.3 ? 1 : max(1, (int) round($straightKm * 1.3));

            $avgSpeed = $roadKm > 80 ? 55 : 25;
            $mins = max(5, (int) round($roadKm / $avgSpeed * 60));

            if ($mins < 60) {
                $duration = '~' . $mins . ' menit';
            } else {
                $h = (int) floor($mins / 60);
                $m = $mins % 60;
                $duration = '~' . $h . ' jam' . ($m > 0 ? " {$m} menit" : '');
            }

            return [
                'distance_km' => $roadKm,
                'duration'    => $duration,
                'source'      => 'haversine',
            ];
        });
    }

    /** Get distance + zone by city/province and optional exact coordinates */
    public static function getDistanceAndZone(string $city, ?string $province = null, ?float $lat = null, ?float $lng = null): array
    {
        if ($lat === null || $lng === null) {
            $query = $province ? "{$city}, {$province}" : $city;
            $coords = self::geocode($query);
            $lat = $coords['lat'];
            $lng = $coords['lng'];
        }

        $zone = ShippingService::getZone($city, $province);

        if ($lat === null || $lng === null) {
            // Deterministic fallback distance by zone if geocoder is unreachable
            $fallbackKm = match ($zone['zone']) {
                'pusat'       => 4,
                'jabodetabek' => 18,
                'jawa'        => 180,
                default       => 500,
            };

            return [
                'distance_km'   => $fallbackKm,
                'duration'      => '-',
                'source'        => 'zone_estimate',
                'lat'           => null,
                'lng'           => null,
                'zone'          => $zone,
                'cod_available' => $fallbackKm <= ShippingService::MAX_COD_KM && $zone['toko_available'],
            ];
        }

        $distance = self::getDistance($lat, $lng);
        $codAvailable = $zone['toko_available'] && $distance['distance_km'] > 0 && $distance['distance_km'] <= ShippingService::MAX_COD_KM;
        $zone['cod_available'] = $codAvailable;

        return array_merge($distance, [
            'lat'           => $lat,
            'lng'           => $lng,
            'zone'          => $zone,
            'cod_available' => $codAvailable,
        ]);
    }

    /** Reverse geocode: lat/lng → normalized Indonesian address info */
    public static function reverseGeocode(float $lat, float $lng): array
    {
        $cacheKey = sprintf('revgeo_v2_%.4f_%.4f', $lat, $lng);

        return Cache::remember($cacheKey, 86400 * 30, function () use ($lat, $lng) {
            $geoapifyKey = config('services.geoapify.key');

            // 1. Geoapify if configured
            if (!empty($geoapifyKey)) {
                try {
                    $response = Http::timeout(4)->get('https://api.geoapify.com/v1/geocode/reverse', [
                        'lat'    => $lat,
                        'lon'    => $lng,
                        'lang'   => 'id',
                        'apiKey' => $geoapifyKey,
                    ]);

                    if ($response->successful()) {
                        $p = $response->json('features.0.properties') ?? [];
                        if (!empty($p)) {
                            $province = IndonesiaRegionService::normalizeProvince($p['state'] ?? null);
                            $city = $p['city'] ?? $p['county'] ?? $p['suburb'] ?? null;
                            if ($province === 'DKI Jakarta' && !empty($p['city_district'])) {
                                $city = self::detectJakartaMunicipality($p['formatted'] ?? '') ?? $city;
                            }
                            return [
                                'city'         => $city,
                                'province'     => $province,
                                'postal_code'  => $p['postcode'] ?? null,
                                'display_name' => $p['formatted'] ?? null,
                                'source'       => 'geoapify',
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    // Fallback to Nominatim
                }
            }

            // 2. Nominatim fallback
            try {
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => self::userAgent()])
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'lat'            => $lat,
                        'lon'            => $lng,
                        'format'         => 'json',
                        'addressdetails' => 1,
                        'accept-language'=> 'id',
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $addr = $data['address'] ?? [];
                    $display = $data['display_name'] ?? '';
                    [$city, $province] = self::extractIndonesiaCityProvince($addr, $display);

                    return [
                        'city'         => $city,
                        'province'     => $province,
                        'postal_code'  => $addr['postcode'] ?? null,
                        'display_name' => $display ?: null,
                        'source'       => 'nominatim',
                    ];
                }
            } catch (\Throwable $e) {
                // Gracefully return empty
            }

            return [
                'city'         => null,
                'province'     => null,
                'postal_code'  => null,
                'display_name' => null,
                'source'       => 'unavailable',
            ];
        });
    }

    /** Extract normalized Indonesian [city, province] from Nominatim address object */
    private static function extractIndonesiaCityProvince(array $addr, string $displayName = ''): array
    {
        $rawCity = $addr['city_district'] ?? null;
        $city = $addr['city'] ?? $addr['town'] ?? $addr['county'] ?? $addr['municipality'] ?? $addr['village'] ?? null;
        $rawProvince = $addr['state'] ?? $addr['region'] ?? null;

        // Nominatim often sets city = "Daerah Khusus Ibukota Jakarta" while city_district / display_name has "Jakarta Pusat"
        $jakartaMuni = self::detectJakartaMunicipality(($rawCity ?? '') . ' ' . ($city ?? '') . ' ' . $displayName);
        if ($jakartaMuni) {
            $city = $jakartaMuni;
            $rawProvince = 'DKI Jakarta';
        } elseif ($city && str_contains(strtolower($city), 'daerah khusus ibukota jakarta')) {
            $city = 'Jakarta Pusat';
            $rawProvince = 'DKI Jakarta';
        }

        $province = IndonesiaRegionService::normalizeProvince($rawProvince);
        if (!$province && $city) {
            $province = IndonesiaRegionService::findProvinceByCity($city);
        }

        return [$city, $province];
    }

    private static function detectJakartaMunicipality(string $text): ?string
    {
        $lower = strtolower($text);
        $map = [
            'jakarta pusat'   => 'Jakarta Pusat',
            'central jakarta' => 'Jakarta Pusat',
            'jakarta selatan' => 'Jakarta Selatan',
            'south jakarta'   => 'Jakarta Selatan',
            'jakarta barat'   => 'Jakarta Barat',
            'west jakarta'    => 'Jakarta Barat',
            'jakarta timur'   => 'Jakarta Timur',
            'east jakarta'    => 'Jakarta Timur',
            'jakarta utara'   => 'Jakarta Utara',
            'north jakarta'   => 'Jakarta Utara',
            'kepulauan seribu'=> 'Kepulauan Seribu',
        ];

        foreach ($map as $needle => $label) {
            if (str_contains($lower, $needle)) {
                return $label;
            }
        }

        return null;
    }

    private static function formatDuration(float $seconds): string
    {
        if ($seconds < 60) {
            return max(1, (int) round($seconds)) . ' detik';
        }
        if ($seconds < 3600) {
            return (int) round($seconds / 60) . ' menit';
        }
        $h = (int) floor($seconds / 3600);
        $m = (int) round(($seconds % 3600) / 60);
        return $h . ' jam' . ($m > 0 ? " {$m} menit" : '');
    }
}
