<?php

namespace App\Services;

class IndonesiaRegionService
{
    /**
     * Built-in 38 provinces of Indonesia with major cities/regencies and default shipping tier.
     * Always available offline with zero external API latency or rate limits.
     *
     * Tiers:
     * - pusat: Jakarta Pusat
     * - jabodetabek: DKI Jakarta & Bodebek / Tangerang
     * - jawa_dekat: Jawa Barat & Banten (non-Jabodetabek)
     * - jawa: Jawa Tengah, DI Yogyakarta, Jawa Timur
     * - sumatera_bali: Sumatera, Bali, NTB
     * - kalimantan_sulawesi: Kalimantan, Sulawesi
     * - timur: NTT, Maluku, Papua
     */
    public static function all(): array
    {
        return [
            'DKI Jakarta' => [
                'tier' => 'jabodetabek',
                'cities' => [
                    'Jakarta Pusat',
                    'Jakarta Selatan',
                    'Jakarta Barat',
                    'Jakarta Timur',
                    'Jakarta Utara',
                    'Kepulauan Seribu',
                ],
            ],
            'Banten' => [
                'tier' => 'jawa_dekat',
                'cities' => [
                    'Kota Tangerang',
                    'Kota Tangerang Selatan',
                    'Kabupaten Tangerang',
                    'Kota Serang',
                    'Kabupaten Serang',
                    'Kota Cilegon',
                    'Kabupaten Lebak',
                    'Kabupaten Pandeglang',
                ],
            ],
            'Jawa Barat' => [
                'tier' => 'jawa_dekat',
                'cities' => [
                    'Kota Bekasi',
                    'Kabupaten Bekasi',
                    'Kota Depok',
                    'Kota Bogor',
                    'Kabupaten Bogor',
                    'Kota Bandung',
                    'Kabupaten Bandung',
                    'Kabupaten Bandung Barat',
                    'Kota Cimahi',
                    'Kota Cirebon',
                    'Kabupaten Cirebon',
                    'Kota Sukabumi',
                    'Kabupaten Sukabumi',
                    'Kota Tasikmalaya',
                    'Kabupaten Tasikmalaya',
                    'Kabupaten Karawang',
                    'Kabupaten Purwakarta',
                    'Kabupaten Subang',
                    'Kabupaten Garut',
                    'Kabupaten Cianjur',
                    'Kabupaten Indramayu',
                    'Kabupaten Majalengka',
                    'Kabupaten Kuningan',
                    'Kabupaten Sumedang',
                    'Kabupaten Ciamis',
                    'Kota Banjar',
                    'Kabupaten Pangandaran',
                ],
            ],
            'Jawa Tengah' => [
                'tier' => 'jawa',
                'cities' => [
                    'Kota Semarang',
                    'Kabupaten Semarang',
                    'Kota Surakarta (Solo)',
                    'Kota Magelang',
                    'Kabupaten Magelang',
                    'Kota Salatiga',
                    'Kota Pekalongan',
                    'Kota Tegal',
                    'Kabupaten Banyumas (Purwokerto)',
                    'Kabupaten Cilacap',
                    'Kabupaten Kudus',
                    'Kabupaten Jepara',
                    'Kabupaten Pati',
                    'Kabupaten Klaten',
                    'Kabupaten Boyolali',
                    'Kabupaten Sukoharjo',
                    'Kabupaten Karanganyar',
                    'Kabupaten Sragen',
                    'Kabupaten Wonogiri',
                    'Kabupaten Kebumen',
                    'Kabupaten Purworejo',
                    'Kabupaten Brebes',
                    'Kabupaten Pemalang',
                    'Kabupaten Demak',
                    'Kabupaten Kendal',
                    'Kabupaten Wonosobo',
                ],
            ],
            'DI Yogyakarta' => [
                'tier' => 'jawa',
                'cities' => [
                    'Kota Yogyakarta',
                    'Kabupaten Sleman',
                    'Kabupaten Bantul',
                    'Kabupaten Kulon Progo',
                    'Kabupaten Gunungkidul',
                ],
            ],
            'Jawa Timur' => [
                'tier' => 'jawa',
                'cities' => [
                    'Kota Surabaya',
                    'Kabupaten Sidoarjo',
                    'Kabupaten Gresik',
                    'Kota Malang',
                    'Kabupaten Malang',
                    'Kota Batu',
                    'Kota Kediri',
                    'Kabupaten Kediri',
                    'Kota Mojokerto',
                    'Kabupaten Mojokerto',
                    'Kota Madiun',
                    'Kota Blitar',
                    'Kota Pasuruan',
                    'Kota Probolinggo',
                    'Kabupaten Jember',
                    'Kabupaten Banyuwangi',
                    'Kabupaten Lamongan',
                    'Kabupaten Tuban',
                    'Kabupaten Bojonegoro',
                    'Kabupaten Jombang',
                    'Kabupaten Tulungagung',
                    'Kabupaten Nganjuk',
                    'Kabupaten Lumajang',
                    'Kabupaten Bangkalan',
                    'Kabupaten Pamekasan',
                ],
            ],
            'Bali' => [
                'tier' => 'sumatera_bali',
                'cities' => [
                    'Kota Denpasar',
                    'Kabupaten Badung',
                    'Kabupaten Gianyar',
                    'Kabupaten Tabanan',
                    'Kabupaten Buleleng',
                    'Kabupaten Klungkung',
                    'Kabupaten Karangasem',
                    'Kabupaten Bangli',
                    'Kabupaten Jembrana',
                ],
            ],
            'Aceh' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Banda Aceh', 'Kota Lhokseumawe', 'Kota Langsa', 'Kota Sabang', 'Kabupaten Aceh Besar'],
            ],
            'Sumatera Utara' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Medan', 'Kota Binjai', 'Kabupaten Deli Serdang', 'Kota Pematangsiantar', 'Kota Tebing Tinggi', 'Kota Padang Sidempuan'],
            ],
            'Sumatera Barat' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Padang', 'Kota Bukittinggi', 'Kota Payakumbuh', 'Kota Pariaman', 'Kota Solok'],
            ],
            'Riau' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Pekanbaru', 'Kota Dumai', 'Kabupaten Kampar', 'Kabupaten Siak', 'Kabupaten Bengkalis'],
            ],
            'Kepulauan Riau' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Batam', 'Kota Tanjungpinang', 'Kabupaten Bintan', 'Kabupaten Karimun'],
            ],
            'Jambi' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Jambi', 'Kota Sungai Penuh', 'Kabupaten Muaro Jambi', 'Kabupaten Bungo'],
            ],
            'Sumatera Selatan' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Palembang', 'Kota Prabumulih', 'Kota Lubuklinggau', 'Kota Pagar Alam', 'Kabupaten Banyuasin'],
            ],
            'Bangka Belitung' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Pangkalpinang', 'Kabupaten Bangka', 'Kabupaten Belitung'],
            ],
            'Bengkulu' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Bengkulu', 'Kabupaten Rejang Lebong', 'Kabupaten Bengkulu Utara'],
            ],
            'Lampung' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Bandar Lampung', 'Kota Metro', 'Kabupaten Lampung Selatan', 'Kabupaten Lampung Tengah'],
            ],
            'Nusa Tenggara Barat' => [
                'tier' => 'sumatera_bali',
                'cities' => ['Kota Mataram', 'Kabupaten Lombok Barat', 'Kabupaten Lombok Tengah', 'Kabupaten Lombok Timur', 'Kota Bima', 'Kabupaten Sumbawa'],
            ],
            'Nusa Tenggara Timur' => [
                'tier' => 'timur',
                'cities' => ['Kota Kupang', 'Kabupaten Manggarai Barat (Labuan Bajo)', 'Kabupaten Ende', 'Kabupaten Sikka', 'Kabupaten Sumba Timur'],
            ],
            'Kalimantan Barat' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Pontianak', 'Kota Singkawang', 'Kabupaten Kubu Raya', 'Kabupaten Ketapang'],
            ],
            'Kalimantan Tengah' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Palangka Raya', 'Kabupaten Kotawaringin Timur', 'Kabupaten Kotawaringin Barat'],
            ],
            'Kalimantan Selatan' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Banjarmasin', 'Kota Banjarbaru', 'Kabupaten Banjar', 'Kabupaten Tanah Bumbu'],
            ],
            'Kalimantan Timur' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Samarinda', 'Kota Balikpapan', 'Kota Bontang', 'Kabupaten Kutai Kartanegara', 'Kabupaten Penajam Paser Utara'],
            ],
            'Kalimantan Utara' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Tarakan', 'Kabupaten Bulungan', 'Kabupaten Nunukan'],
            ],
            'Sulawesi Utara' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Manado', 'Kota Bitung', 'Kota Tomohon', 'Kota Kotamobagu', 'Kabupaten Minahasa'],
            ],
            'Gorontalo' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Gorontalo', 'Kabupaten Gorontalo', 'Kabupaten Bone Bolango'],
            ],
            'Sulawesi Tengah' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Palu', 'Kabupaten Donggala', 'Kabupaten Morowali', 'Kabupaten Banggai'],
            ],
            'Sulawesi Barat' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kabupaten Mamuju', 'Kabupaten Polewali Mandar', 'Kabupaten Majene'],
            ],
            'Sulawesi Selatan' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Makassar', 'Kabupaten Gowa', 'Kota Parepare', 'Kota Palopo', 'Kabupaten Maros', 'Kabupaten Bone'],
            ],
            'Sulawesi Tenggara' => [
                'tier' => 'kalimantan_sulawesi',
                'cities' => ['Kota Kendari', 'Kota Baubau', 'Kabupaten Konawe', 'Kabupaten Kolaka'],
            ],
            'Maluku' => [
                'tier' => 'timur',
                'cities' => ['Kota Ambon', 'Kota Tual', 'Kabupaten Maluku Tengah'],
            ],
            'Maluku Utara' => [
                'tier' => 'timur',
                'cities' => ['Kota Ternate', 'Kota Tidore Kepulauan', 'Kabupaten Halmahera Utara'],
            ],
            'Papua' => [
                'tier' => 'timur',
                'cities' => ['Kota Jayapura', 'Kabupaten Jayapura', 'Kabupaten Biak Numfor'],
            ],
            'Papua Barat' => [
                'tier' => 'timur',
                'cities' => ['Kabupaten Manokwari', 'Kabupaten Fakfak'],
            ],
            'Papua Barat Daya' => [
                'tier' => 'timur',
                'cities' => ['Kota Sorong', 'Kabupaten Sorong', 'Kabupaten Raja Ampat'],
            ],
            'Papua Tengah' => [
                'tier' => 'timur',
                'cities' => ['Kabupaten Mimika (Timika)', 'Kabupaten Nabire'],
            ],
            'Papua Pegunungan' => [
                'tier' => 'timur',
                'cities' => ['Kabupaten Jayawijaya (Wamena)'],
            ],
            'Papua Selatan' => [
                'tier' => 'timur',
                'cities' => ['Kabupaten Merauke'],
            ],
        ];
    }

    /** Return list of province names */
    public static function provinces(): array
    {
        return array_keys(self::all());
    }

    /** Return province => cities map for frontend dropdown */
    public static function provinceCityMap(): array
    {
        $map = [];
        foreach (self::all() as $province => $info) {
            $map[$province] = $info['cities'];
        }
        return $map;
    }

    /** Return cities for a given province (fuzzy normalized match) */
    public static function citiesForProvince(string $province): array
    {
        $normalized = self::normalizeProvince($province);
        return self::all()[$normalized]['cities'] ?? [];
    }

    /** Normalize province aliases (e.g. Nominatim 'Daerah Khusus Ibukota Jakarta' -> 'DKI Jakarta') */
    public static function normalizeProvince(?string $province): ?string
    {
        if (!$province) {
            return null;
        }

        $clean = strtolower(trim($province));
        $aliases = [
            'daerah khusus ibukota jakarta' => 'DKI Jakarta',
            'dki jakarta'                   => 'DKI Jakarta',
            'jakarta'                       => 'DKI Jakarta',
            'special capital region of jakarta' => 'DKI Jakarta',
            'daerah istimewa yogyakarta'    => 'DI Yogyakarta',
            'di yogyakarta'                 => 'DI Yogyakarta',
            'yogyakarta'                    => 'DI Yogyakarta',
            'west java'                     => 'Jawa Barat',
            'central java'                  => 'Jawa Tengah',
            'east java'                     => 'Jawa Timur',
            'north sumatra'                 => 'Sumatera Utara',
            'west sumatra'                  => 'Sumatera Barat',
            'south sumatra'                 => 'Sumatera Selatan',
            'kepulauan bangka belitung'     => 'Bangka Belitung',
            'west kalimantan'               => 'Kalimantan Barat',
            'central kalimantan'            => 'Kalimantan Tengah',
            'south kalimantan'              => 'Kalimantan Selatan',
            'east kalimantan'               => 'Kalimantan Timur',
            'north kalimantan'              => 'Kalimantan Utara',
            'north sulawesi'                => 'Sulawesi Utara',
            'central sulawesi'              => 'Sulawesi Tengah',
            'south sulawesi'                => 'Sulawesi Selatan',
            'southeast sulawesi'            => 'Sulawesi Tenggara',
            'west sulawesi'                 => 'Sulawesi Barat',
            'west nusa tenggara'            => 'Nusa Tenggara Barat',
            'east nusa tenggara'            => 'Nusa Tenggara Timur',
            'west papua'                    => 'Papua Barat',
            'north maluku'                  => 'Maluku Utara',
        ];

        if (isset($aliases[$clean])) {
            return $aliases[$clean];
        }

        foreach (self::provinces() as $p) {
            if (strtolower($p) === $clean || str_contains($clean, strtolower($p))) {
                return $p;
            }
        }

        return trim($province);
    }

    /** Strip prefixes like 'Kota ', 'Kabupaten ', 'Kab. ' for reliable matching */
    public static function stripCityPrefix(string $city): string
    {
        $clean = strtolower(trim($city));
        $clean = preg_replace('/^(kota administrasi|kota|kabupaten|kab\.?)\s+/i', '', $clean);
        $clean = preg_replace('/\s*\([^)]*\)/', '', $clean); // remove "(Solo)" etc.
        return trim($clean);
    }

    /** Lookup shipping tier by province name */
    public static function tierForProvince(?string $province): ?string
    {
        $norm = self::normalizeProvince($province);
        if (!$norm) {
            return null;
        }
        return self::all()[$norm]['tier'] ?? null;
    }

    /** Infer province name from city name if province wasn't provided */
    public static function findProvinceByCity(string $city): ?string
    {
        $needle = self::stripCityPrefix($city);
        if ($needle === '') {
            return null;
        }

        if (str_contains($needle, 'jakarta') || str_contains($needle, 'seribu')) {
            return 'DKI Jakarta';
        }

        foreach (self::all() as $province => $info) {
            foreach ($info['cities'] as $candidate) {
                $candClean = self::stripCityPrefix($candidate);
                if ($candClean === $needle || str_contains($candClean, $needle) || str_contains($needle, $candClean)) {
                    return $province;
                }
            }
        }

        return null;
    }
}
