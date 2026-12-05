<?php
namespace App\Services;

class ShippingService
{
    const FREE_KM = 4;
    const MIN_FLAT = 5000;
    const MAX_FLAT = 12000;
    const PER_KM = 2500;
    const MAX_PER_KM = 3000;
    const MAX_WEIGHT = 20;

    /** Store city for zone detection */
    const STORE_CITY = 'Jakarta Pusat';

    /** Detect delivery zone by city name */
    public static function getZone(string $city): array
    {
        $cityLower = strtolower(trim($city));

        $jabodetabek = [
            'jakarta pusat', 'jakarta', 'jakarta barat', 'jakarta timur',
            'jakarta utara', 'jakarta selatan',
            'bogor', 'depok', 'tangerang', 'tangerang selatan', 'bekasi',
        ];

        $jawaCities = [
            'bandung', 'cimahi', 'cirebon', 'sukabumi', 'tasikmalaya', 'banjar',
            'semarang', 'salatiga', 'surakarta', 'pekalongan', 'tegal', 'magelang',
            'surabaya', 'malang', 'madiun', 'kediri', 'blitar', 'pasuruan', 'probolinggo', 'batu', 'mojokerto',
            'yogyakarta', 'sleman', 'bantul', 'kulon progo', 'gunung kidul',
            'serang', 'cilegon', 'tanggerang', 'pangkal pinang',
            'jember', 'situbondo', 'bondowoso', 'banyuwangi', 'lumajang',
            'purwokerto', 'solo', 'klaten', 'boyolali', 'sragen', 'karanganyar', 'wonogiri', 'sukoharjo',
        ];

        if (in_array($cityLower, ['jakarta pusat'])) {
            return [
                'zone'         => 'pusat',
                'courier_type' => 'toko',
                'label'        => 'Jakarta Pusat',
                'courier_label' => 'Armada Sepeda Motor (Kurir Toko)',
            ];
        }

        if (in_array($cityLower, $jabodetabek)) {
            return [
                'zone'         => 'jabodetabek',
                'courier_type' => 'toko',
                'label'        => 'Jabodetabek',
                'courier_label' => 'Armada Sepeda Motor (Kurir Toko)',
            ];
        }

        if (in_array($cityLower, $jawaCities)) {
            return [
                'zone'         => 'jawa',
                'courier_type' => 'ekspedisi',
                'label'        => 'Pulau Jawa',
                'courier_label' => 'Ekspedisi (JNE / J&T / SiCepat)',
            ];
        }

        // Default: outside Java / unknown
        return [
            'zone'         => 'luar_pulau',
            'courier_type' => 'ekspedisi',
            'label'        => 'Luar Pulau Jawa',
            'courier_label' => 'Ekspedisi (JNE / J&T / SiCepat)',
        ];
    }

    public static function calculate(int $distanceKm): array
    {
        $distanceKm = max(0, $distanceKm);

        if ($distanceKm <= self::FREE_KM) {
            $cost = self::MIN_FLAT;
        } else {
            $extra = ($distanceKm - self::FREE_KM) * self::PER_KM;
            $cost = self::MIN_FLAT + $extra;
        }

        $cost = min($cost, self::MAX_FLAT + (max(0, $distanceKm - self::FREE_KM) * self::MAX_PER_KM));

        return [
            'cost' => (int) round($cost),
            'distance_km' => $distanceKm,
            'method' => 'motor',
            'method_label' => 'Armada Sepeda Motor (Paket Kecil)',
            'weight_limit' => self::MAX_WEIGHT . ' kg',
        ];
    }

    public static function calculateTotal(int $subtotal, int $distanceKm): array
    {
        $shipping = self::calculate($distanceKm);
        return [
            'shipping_cost' => $shipping['cost'],
            'distance_km' => $shipping['distance_km'],
            'subtotal' => $subtotal,
            'total' => $subtotal + $shipping['cost'],
        ];
    }
}
