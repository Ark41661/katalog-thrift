<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Partner;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan identitas platform ThriftHub
        $defaultSettings = [
            'store_name'      => 'ThriftHub',
            'store_tagline'   => 'Belanja thrift pilihan yang sudah dicek, bersih, dan siap langsung dipakai.',
            'store_city'      => 'Jakarta Pusat',
            'whatsapp_number' => '6281288990011',
            'bank_name'       => 'BCA',
            'bank_account'    => '8841209876',
            'bank_holder'     => 'PT ThriftHub Nusantara',
        ];

        Setting::setMany($defaultSettings);

        // 2. Akun Super Admin
        User::firstOrCreate(
            ['email' => 'admin@thrifthub.id'],
            [
                'name'              => 'Budi Santoso',
                'password'          => Hash::make('admin123'),
                'role'              => 'admin',
                'phone'             => '081288990011',
                'bio'               => 'Pengelola utama platform kurasi thrift ThriftHub.',
                'email_verified_at' => now(),
            ]
        );

        // 3. Akun Mitra & Toko Thrift Indonesia (3 Aktif + 1 Menunggu Persetujuan untuk demo Admin)
        $partners = [
            [
                'name'            => 'Rina Wulandari',
                'email'           => 'rina@thrifthub.id',
                'phone'           => '081212345678',
                'store_name'      => 'Gudang Vintage Bandung',
                'store_slug'      => 'gudang-vintage-bandung',
                'description'     => 'Kurasi hoodie tebal dan jaket kerja klasik sejak 2021. Semua barang sudah dicek detail jahitan, dicuci bersih, dan wangi siap pakai.',
                'location'        => 'Kota Bandung, Jawa Barat',
                'origin_province' => 'Jawa Barat',
                'origin_city'     => 'Kota Bandung',
                'bank_name'       => 'BCA',
                'bank_account'    => '4370112233',
                'bank_holder'     => 'Rina Wulandari',
                'whatsapp'        => '6281212345678',
                'instagram_url'   => 'https://www.instagram.com/gudangvintage.bdg',
                'status'          => 'approved',
                'is_verified'     => true,
                'tier'            => 'gold',
                'total_views'       => 1480,
                'total_wa_clicks'   => 112,
                'follower_count'    => 24,
                'pending_payout'    => 0,
                'total_earnings'    => 1385000,
            ],
            [
                'name'            => 'Dimas Pratama',
                'email'           => 'dimas@thrifthub.id',
                'phone'           => '081312345678',
                'store_name'      => 'Lapak Jalanan JKT',
                'store_slug'      => 'lapak-jalanan-jkt',
                'description'     => 'Spesialis streetwear harian, topi, dan sepatu original second buat nongkrong. Foto asli sesuai kondisi tanpa edit berlebihan.',
                'location'        => 'Kota Jakarta Selatan, DKI Jakarta',
                'origin_province' => 'DKI Jakarta',
                'origin_city'     => 'Kota Jakarta Selatan',
                'bank_name'       => 'Mandiri',
                'bank_account'    => '1240098765432',
                'bank_holder'     => 'Dimas Pratama',
                'whatsapp'        => '6281312345678',
                'instagram_url'   => 'https://www.instagram.com/lapakjalanan.jkt',
                'status'          => 'approved',
                'is_verified'     => true,
                'tier'            => 'platinum',
                'total_views'       => 2310,
                'total_wa_clicks'   => 195,
                'follower_count'    => 41,
                'pending_payout'    => 350000,
                'total_earnings'    => 2640000,
            ],
            [
                'name'            => 'Sari Kusuma',
                'email'           => 'sari@thrifthub.id',
                'phone'           => '081412345678',
                'store_name'      => 'Lemari Lama Jogja',
                'store_slug'      => 'lemari-lama-jogja',
                'description'     => 'Pilihan kemeja santai, celana chino, blazer rapi, dan tas preloved buat ngampus maupun kerja. Harga ramah mahasiswa.',
                'location'        => 'Kota Yogyakarta, DI Yogyakarta',
                'origin_province' => 'DI Yogyakarta',
                'origin_city'     => 'Kota Yogyakarta',
                'bank_name'       => 'BNI',
                'bank_account'    => '0822334455',
                'bank_holder'     => 'Sari Kusuma',
                'whatsapp'        => '6281412345678',
                'instagram_url'   => 'https://www.instagram.com/lemarilama.jogja',
                'status'          => 'approved',
                'is_verified'     => true,
                'tier'            => 'silver',
                'total_views'       => 980,
                'total_wa_clicks'   => 78,
                'follower_count'    => 18,
                'pending_payout'    => 0,
                'total_earnings'    => 890000,
            ],
            [
                'name'            => 'Fajar Nugroho',
                'email'           => 'fajar@thrifthub.id',
                'phone'           => '081523456789',
                'store_name'      => 'Kios Bekas Surabaya',
                'store_slug'      => 'kios-bekas-surabaya',
                'description'     => 'Jual jaket denim, kemeja flanel, dan celana kargo bekas pilihan dari Surabaya. Baru mendaftar sebagai mitra ThriftHub.',
                'location'        => 'Kota Surabaya, Jawa Timur',
                'origin_province' => 'Jawa Timur',
                'origin_city'     => 'Kota Surabaya',
                'bank_name'       => 'BRI',
                'bank_account'    => '009801023456501',
                'bank_holder'     => 'Fajar Nugroho',
                'whatsapp'        => '6281523456789',
                'instagram_url'   => 'https://www.instagram.com/kiosbekas.sby',
                'status'          => 'pending',
                'is_verified'     => false,
                'tier'            => 'bronze',
                'total_views'       => 0,
                'total_wa_clicks'   => 0,
                'follower_count'    => 0,
                'pending_payout'    => 0,
                'total_earnings'    => 0,
            ],
        ];

        foreach ($partners as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'              => $data['name'],
                    'password'          => Hash::make('partner123'),
                    'role'              => 'partner',
                    'phone'             => $data['phone'],
                    'email_verified_at' => now(),
                ]
            );

            $partner = Partner::firstOrCreate(
                ['store_slug' => $data['store_slug']],
                [
                    'user_id'         => $user->id,
                    'store_name'      => $data['store_name'],
                    'description'     => $data['description'],
                    'location'        => $data['location'],
                    'origin_province' => $data['origin_province'],
                    'origin_city'     => $data['origin_city'],
                    'bank_name'       => $data['bank_name'],
                    'bank_account'    => $data['bank_account'],
                    'bank_holder'     => $data['bank_holder'],
                    'whatsapp'        => $data['whatsapp'],
                    'instagram_url'   => $data['instagram_url'],
                    'status'          => $data['status'],
                    'is_verified'     => $data['is_verified'],
                    'approved_at'     => $data['status'] === 'approved' ? now()->subDays(30) : null,
                    'tier'            => $data['tier'],
                    'total_views'     => $data['total_views'],
                    'total_wa_clicks' => $data['total_wa_clicks'],
                    'follower_count'  => $data['follower_count'],
                ]
            );

            $partner->forceFill([
                'pending_payout' => $data['pending_payout'],
                'total_earnings' => $data['total_earnings'],
            ])->save();
        }

        // 4. Akun Pembeli / Member (Nama Indonesia Sehari-hari + Buku Alamat)
        $members = [
            [
                'name'   => 'Andi Wijaya',
                'email'  => 'andi@thrifthub.id',
                'phone'  => '081298765432',
                'bio'    => 'Suka berburu hoodie tebal dan jaket kanvas buat dipakai kuliah & nongkrong sore.',
                'points' => 540,
                'tier'   => 'gold',
                'addresses' => [
                    [
                        'label'       => 'Rumah Bekasi',
                        'recipient'   => 'Andi Wijaya',
                        'phone'       => '081298765432',
                        'street'      => 'Jl. Kalimalang Raya No. 48, RT 04/RW 07, Dekat Masjid Al-Ikhlas',
                        'city'        => 'Kota Bekasi',
                        'province'    => 'Jawa Barat',
                        'postal_code' => '17144',
                        'is_default'  => true,
                    ],
                    [
                        'label'       => 'Kost Kemang',
                        'recipient'   => 'Andi Wijaya',
                        'phone'       => '081298765432',
                        'street'      => 'Jl. Kemang Timur Gg. Mawar No. 12B, Kamar 204',
                        'city'        => 'Kota Jakarta Selatan',
                        'province'    => 'DKI Jakarta',
                        'postal_code' => '12730',
                        'is_default'  => false,
                    ],
                ],
            ],
            [
                'name'   => 'Nadia Putri',
                'email'  => 'nadia@thrifthub.id',
                'phone'  => '085712349876',
                'bio'    => 'Cari baju rapi buat kerja yang nyaman dipakai seharian tapi tetap hemat di kantong.',
                'points' => 215,
                'tier'   => 'silver',
                'addresses' => [
                    [
                        'label'       => 'Rumah Buah Batu',
                        'recipient'   => 'Nadia Putri',
                        'phone'       => '085712349876',
                        'street'      => 'Jl. Buah Batu No. 115, Kel. Cijagra, Kec. Lengkong',
                        'city'        => 'Kota Bandung',
                        'province'    => 'Jawa Barat',
                        'postal_code' => '40265',
                        'is_default'  => true,
                    ],
                ],
            ],
            [
                'name'   => 'Reza Mahendra',
                'email'  => 'reza@thrifthub.id',
                'phone'  => '081344556677',
                'bio'    => 'Penggemar jaket parasut lawas dan sepatu kanvas klasik.',
                'points' => 85,
                'tier'   => 'regular',
                'addresses' => [
                    [
                        'label'       => 'Rumah Gubeng',
                        'recipient'   => 'Reza Mahendra',
                        'phone'       => '081344556677',
                        'street'      => 'Jl. Dharmawangsa Dalam No. 27, Gubeng',
                        'city'        => 'Kota Surabaya',
                        'province'    => 'Jawa Timur',
                        'postal_code' => '60286',
                        'is_default'  => true,
                    ],
                ],
            ],
            [
                'name'   => 'Dewi Lestari',
                'email'  => 'dewi@thrifthub.id',
                'phone'  => '082199887766',
                'bio'    => 'Senang padu padan baju preloved berkualitas supaya lebih ramah lingkungan.',
                'points' => 60,
                'tier'   => 'regular',
                'addresses' => [
                    [
                        'label'       => 'Rumah Sleman',
                        'recipient'   => 'Dewi Lestari',
                        'phone'       => '082199887766',
                        'street'      => 'Jl. Kaliurang KM 7,5 Gg. Cempaka No. 9, Depok',
                        'city'        => 'Kabupaten Sleman',
                        'province'    => 'DI Yogyakarta',
                        'postal_code' => '55281',
                        'is_default'  => true,
                    ],
                ],
            ],
        ];

        foreach ($members as $m) {
            $user = User::firstOrCreate(
                ['email' => $m['email']],
                [
                    'name'              => $m['name'],
                    'password'          => Hash::make('member123'),
                    'role'              => 'member',
                    'phone'             => $m['phone'],
                    'bio'               => $m['bio'],
                    'points'            => $m['points'],
                    'tier'              => $m['tier'],
                    'email_verified_at' => now(),
                ]
            );

            foreach ($m['addresses'] as $addr) {
                Address::firstOrCreate(
                    ['user_id' => $user->id, 'label' => $addr['label']],
                    $addr
                );
            }
        }

        // 5. Seed 18 Produk + Konten & Transaksi Demo Lengkap
        $this->call([
            ProductSeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
