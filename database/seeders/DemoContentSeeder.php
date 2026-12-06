<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AdminAccessLog;
use App\Models\Article;
use App\Models\Conversation;
use App\Models\Follower;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderItem;
use App\Models\Outfit;
use App\Models\OutfitItem;
use App\Models\Partner;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\ProductQuestion;
use App\Models\Review;
use App\Models\UgcPhoto;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\Voucher;
use App\Models\WebReport;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@thrifthub.id')->first();
        $andi  = User::where('email', 'andi@thrifthub.id')->first();
        $nadia = User::where('email', 'nadia@thrifthub.id')->first();
        $reza  = User::where('email', 'reza@thrifthub.id')->first();
        $dewi  = User::where('email', 'dewi@thrifthub.id')->first();

        $bandung = Partner::where('store_slug', 'gudang-vintage-bandung')->first();
        $jakarta = Partner::where('store_slug', 'lapak-jalanan-jkt')->first();
        $jogja   = Partner::where('store_slug', 'lemari-lama-jogja')->first();

        if (!$andi || !$nadia || !$reza || !$dewi || !$bandung || !$jakarta || !$jogja) {
            return;
        }

        $pDickies  = Product::where('slug', 'hoodie-dickies-biru-dongker')->first();
        $pCarhartt = Product::where('slug', 'hoodie-carhartt-hitam-klasik')->first();
        $pNikeJkt  = Product::where('slug', 'jaket-nike-windrunner-merah')->first();
        $pAdidas   = Product::where('slug', 'hoodie-adidas-biru-trefoil')->first();
        $pLevis    = Product::where('slug', 'jaket-denim-levis-biru-pudar')->first();
        $pStussy   = Product::where('slug', 'hoodie-stussy-abu-abu')->first();
        $pAf1      = Product::where('slug', 'sepatu-nike-air-force-1-putih')->first();
        $pCap      = Product::where('slug', 'topi-new-era-yankees-hitam')->first();
        $pVans     = Product::where('slug', 'sepatu-vans-old-skool-hitam-putih')->first();
        $pOxford   = Product::where('slug', 'kemeja-oxford-uniqlo-biru-muda')->first();
        $pChino    = Product::where('slug', 'celana-chino-uniqlo-krem')->first();
        $pBlazer   = Product::where('slug', 'blazer-zara-hitam-rapi')->first();
        $pSweater  = Product::where('slug', 'sweater-rajut-mango-krem')->first();

        // 1. LOOKBOOK / OUTFIT KURASI
        $outfitsData = [
            [
                'title'       => 'Santai Ngopi Sore di Bandung',
                'description' => 'Paduan hoodie biru dongker yang hangat dengan celana chino krem dan sepatu kanvas klasik. Nyaman buat jalan santai atau nongkrong sore bareng teman.',
                'style_type'  => 'Casual',
                'partner_id'  => $bandung->id,
                'cover_image' => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=900&q=80',
                'items'       => [
                    [$pDickies, 'Atasan utama hoodie fleece tebal', 48, 35],
                    [$pChino,   'Bawahan chino krem santai', 50, 68],
                    [$pVans,    'Sepatu kanvas nyaman dipakai jalan', 52, 90],
                ],
            ],
            [
                'title'       => 'Gaya Rapi Ngantor & Ketemu Klien',
                'description' => 'Setelan semi-formal yang nggak kaku. Blazer hitam slim fit dipadu kemeja Oxford biru muda dan celana chino biar tetap percaya diri seharian.',
                'style_type'  => 'Smart Casual',
                'partner_id'  => $jogja->id,
                'cover_image' => 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?auto=format&fit=crop&w=900&q=80',
                'items'       => [
                    [$pBlazer, 'Outer blazer hitam potongan rapi', 46, 36],
                    [$pOxford, 'Dalaman kemeja katun adem', 52, 42],
                    [$pChino,  'Celana panjang chino netral', 49, 72],
                ],
            ],
            [
                'title'       => 'Streetwear Harian Anak Jakarta',
                'description' => 'Tampilan simpel tapi tetap mencuri perhatian: hoodie abu-abu netral, topi baseball hitam, dan sepatu putih bersih.',
                'style_type'  => 'Streetwear',
                'partner_id'  => $jakarta->id,
                'cover_image' => 'https://images.unsplash.com/photo-1523398002811-999ca8dec234?auto=format&fit=crop&w=900&q=80',
                'items'       => [
                    [$pCap,    'Topi baseball hitam pelengkap gaya', 50, 14],
                    [$pStussy, 'Hoodie abu fleece tebal', 49, 40],
                    [$pAf1,    'Sneakers putih klasik', 50, 88],
                ],
            ],
        ];

        foreach ($outfitsData as $oData) {
            $outfit = Outfit::firstOrCreate(
                ['title' => $oData['title']],
                [
                    'description'     => $oData['description'],
                    'style_type'      => $oData['style_type'],
                    'created_by_type' => 'partner',
                    'created_by_id'   => $oData['partner_id'],
                    'partner_id'      => $oData['partner_id'],
                    'cover_image'     => $oData['cover_image'],
                    'is_active'       => true,
                ]
            );

            foreach ($oData['items'] as $idx => [$prod, $note, $hx, $hy]) {
                if (!$prod) continue;
                OutfitItem::firstOrCreate(
                    ['outfit_id' => $outfit->id, 'product_id' => $prod->id],
                    [
                        'sort_order' => $idx + 1,
                        'note'       => $note,
                        'hotspot_x'  => $hx,
                        'hotspot_y'  => $hy,
                    ]
                );
            }
        }

        // 2. ARTIKEL EDITORIAL (Bahasa Indonesia Sehari-hari)
        $articlesData = [
            [
                'slug'        => 'cara-cek-kondisi-hoodie-thrift-biar-tidak-salah-pilih',
                'title'       => 'Cara Cek Kondisi Hoodie Thrift Biar Nggak Salah Pilih',
                'category'    => 'panduan',
                'author'      => 'Tim Kurasi ThriftHub',
                'cover_image' => 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=1000&q=80',
                'excerpt'     => 'Sebelum checkout hoodie bekas incaranmu, cek 4 hal penting ini: lingkar dada, kondisi karet lengan, ketebalan bahan, dan catatan minus.',
                'content'     => "Belanja hoodie thrift itu seru karena sering dapat bahan jauh lebih tebal dibanding hoodie baru di harga yang sama. Tapi biar nggak kecewa pas paket datang, biasakan cek empat hal ini dulu:\n\n1. Jangan cuma patokan huruf S/M/L.\nUkuran luar negeri biasanya lebih besar satu tingkat dari ukuran lokal. Selalu lihat angka lebar/lingkar dada (cm) dan panjang baju di kolom detail produk ThriftHub.\n\n2. Perhatikan karet pergelangan dan pinggang.\nKaret yang masih kencang bikin hoodie jatuh lebih rapi saat dipakai. Kalau sudah melar, biasanya penjual yang jujur bakal menuliskannya di catatan minus.\n\n3. Cek label status sudah dicuci.\nProduk dengan label 'Sudah Dicuci' artinya sudah dibersihkan dan wangi, jadi tinggal langsung kamu pakai begitu paket sampai.\n\n4. Manfaatkan fitur Chat & Tawar Harga.\nMasih ragu soal warna atau ukuran? Tanya langsung ke toko mitra lewat fitur chat di halaman produk sebelum bayar.",
                'related_product_ids' => array_values(array_filter([$pDickies?->id, $pCarhartt?->id, $pStussy?->id])),
            ],
            [
                'slug'        => 'tips-cuci-dan-rawat-jaket-kanvas-supaya-awet',
                'title'       => 'Tips Cuci dan Rawat Jaket Kanvas & Denim Supaya Awet Bertahun-tahun',
                'category'    => 'tips-perawatan',
                'author'      => 'Rina Wulandari',
                'cover_image' => 'https://images.unsplash.com/photo-1576995853123-5a10305d93c0?auto=format&fit=crop&w=1000&q=80',
                'excerpt'     => 'Jaket denim dan kanvas makin keren kalau dirawat dengan cara yang benar. Ini cara mencuci supaya warnanya nggak cepat kusam.',
                'content'     => "Jaket kanvas dan denim punya karakter kain yang makin lama dipakai justru makin nyaman mengikuti bentuk badan. Supaya awet bertahun-tahun, coba ikuti kebiasaan sederhana ini:\n\n- Jangan dicuci setiap habis dipakai.\nKalau cuma dipakai sebentar dan nggak kena kotoran, cukup diangin-anginkan di tempat teduh supaya bau apek hilang.\n\n- Balik bagian dalam ke luar saat mencuci.\nGunakan air dingin dan deterjen cair secukupnya. Hindari pemutih supaya warna asli nggak belang.\n\n- Jemur di tempat teduh.\nSinar matahari terik langsung bikin warna hitam atau biru tua cepat pudar. Cukup gantung di tempat yang kena angin.\n\nDengan perawatan ringan seperti ini, jaket preloved kesayanganmu bisa tetap gagah dipakai bertahun-tahun.",
                'related_product_ids' => array_values(array_filter([$pLevis?->id, $pNikeJkt?->id])),
            ],
            [
                'slug'        => 'padu-padan-baju-preloved-untuk-kuliah-dan-kerja',
                'title'       => 'Padu Padan Baju Preloved untuk Kuliah dan Kerja Tanpa Ribet',
                'category'    => 'mix-match',
                'author'      => 'Sari Kusuma',
                'cover_image' => 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=1000&q=80',
                'excerpt'     => 'Cukup punya 4 item warna netral dari koleksi thrift, kamu sudah bisa bikin belasan kombinasi gaya rapi buat ngampus dan ngantor.',
                'content'     => "Nggak perlu lemari penuh untuk tampil rapi setiap hari. Kuncinya ada di pilihan warna netral yang gampang dicocokkan satu sama lain:\n\n1. Kemeja Oxford biru muda + Celana chino krem.\nKombinasi paling aman buat kuliah, presentasi, sampai kerja harian.\n\n2. Tambahkan blazer hitam pas ada acara penting.\nTinggal pakai luaran blazer hitam di atas kemeja atau kaos polos, penampilan langsung naik kelas buat wawancara atau ketemu klien.\n\n3. Ganti sepatu sesuai suasana.\nPakai sepatu kanvas putih untuk gaya santai, atau loafers kulit saat butuh kesan lebih formal.\n\nSelain lebih hemat, memilih pakaian preloved berkualitas juga ikut mengurangi limbah tekstil setiap tahunnya.",
                'related_product_ids' => array_values(array_filter([$pOxford?->id, $pChino?->id, $pBlazer?->id, $pSweater?->id])),
            ],
        ];

        foreach ($articlesData as $art) {
            Article::firstOrCreate(
                ['slug' => $art['slug']],
                array_merge($art, [
                    'is_published' => true,
                    'published_at' => now()->subDays(rand(2, 12)),
                ])
            );
        }

        // 3. KOMUNITAS UGC (3 Approved + 1 Pending)
        $ugcData = [
            [
                'user_id'             => $andi->id,
                'product_id'          => $pDickies?->id,
                'submitter_name'      => 'Andi Wijaya',
                'submitter_instagram' => '@andiwjy',
                'photo'               => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=800&q=80',
                'caption'             => 'Hoodie Dickies dari Gudang Vintage Bandung beneran tebal dan pas banget di badan. Dipakai ngopi sore di Kemang adem pol!',
                'status'              => 'approved',
                'is_featured'         => true,
            ],
            [
                'user_id'             => $nadia->id,
                'product_id'          => $pBlazer?->id,
                'submitter_name'      => 'Nadia Putri',
                'submitter_instagram' => '@nadiaputri.id',
                'photo'               => 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=800&q=80',
                'caption'             => 'Dapat blazer Zara mulus banget di Lemari Lama Jogja, harga jauh lebih hemat tapi tampilan tetap rapi buat meeting kantor.',
                'status'              => 'approved',
                'is_featured'         => true,
            ],
            [
                'user_id'             => $reza->id,
                'product_id'          => $pAf1?->id,
                'submitter_name'      => 'Reza Mahendra',
                'submitter_instagram' => '@rezamhndr',
                'photo'               => 'https://images.unsplash.com/photo-1552374196-1ab2a1c593e8?auto=format&fit=crop&w=800&q=80',
                'caption'             => 'AF1 putih dari Lapak Jalanan JKT bersih banget, langsung dipakai jalan akhir pekan!',
                'status'              => 'approved',
                'is_featured'         => false,
            ],
            [
                'user_id'             => $dewi->id,
                'product_id'          => $pSweater?->id,
                'submitter_name'      => 'Dewi Lestari',
                'submitter_instagram' => '@dewilestari_',
                'photo'               => 'https://images.unsplash.com/photo-1485230895905-ec40ba36b9bc?auto=format&fit=crop&w=800&q=80',
                'caption'             => 'Sweater rajut kremnya lembut banget nggak bikin gerah. Baru kirim foto buat ikut meramaikan komunitas ThriftHub.',
                'status'              => 'pending',
                'is_featured'         => false,
            ],
        ];

        foreach ($ugcData as $u) {
            UgcPhoto::firstOrCreate(
                ['submitter_name' => $u['submitter_name'], 'product_id' => $u['product_id']],
                $u
            );
        }

        // 4. ULASAN PRODUK (Reviews)
        $reviewsData = [
            [$andi,  $pDickies,  5, 'Barangnya udah sampai Bekasi dengan aman. Wangi banget karena sudah dicuci, bahan fleece tebal sesuai deskripsi!'],
            [$nadia, $pOxford,   5, 'Kemejanya masih mulus seperti baru, warna biru mudanya kalem. Pengiriman dari Jogja juga cepat.'],
            [$reza,  $pAf1,      4, 'Sepatu bersih dan sol masih tebal. Ada lipatan tipis di depan sesuai catatan minus penjual, sangat jujur.'],
            [$dewi,  $pSweater,  5, 'Rajutannya rapi dan lembut banget, ukuran M pas di badan. Bakal langganan belanja di sini!'],
            [$andi,  $pStussy,   5, 'Sablon masih bagus banget, pengemasan rapi pakai plastik bening. Mantap Lapak Jalanan JKT!'],
        ];

        foreach ($reviewsData as [$user, $prod, $rating, $comment]) {
            if (!$prod) continue;
            Review::firstOrCreate(
                ['user_id' => $user->id, 'product_id' => $prod->id],
                ['rating' => $rating, 'comment' => $comment]
            );
        }

        // 5. TANYA JAWAB PRODUK (ProductQuestion)
        $questionsData = [
            [$pDickies,  $andi,  'Kak, ini lingkar dadanya 116 cm ya? Buat tinggi 172 cm berat 68 kg pas nggak?', 'Pas banget kak! Jatuhnya agak santai (regular fit), nyaman buat dipakai harian atau dobel kaos.', $bandung->user_id],
            [$pCarhartt, $reza,  'Karet di pergelangan tangan masih kencang kak? Ada noda atau lubang kecil?', 'Masih kencang semua kak, nggak ada lubang. Cuma warna hitam sedikit turun wajar pemakaian.', $bandung->user_id],
            [$pChino,    $nadia, 'Pinggang ukuran 32 ini sekitar berapa cm ya kak?', 'Sekitar 82 cm kak, bahannya agak sedikit melar jadi tetap nyaman saat duduk.', $jogja->user_id],
            [$pLevis,    $dewi,  'Kak, jaket denim ini kalau dikirim ke Sleman pakai JNE kira-kira sampai berapa hari?', null, null],
        ];

        foreach ($questionsData as [$prod, $asker, $q, $ans, $ansBy]) {
            if (!$prod) continue;
            ProductQuestion::firstOrCreate(
                ['product_id' => $prod->id, 'user_id' => $asker->id, 'question' => $q],
                [
                    'answer'      => $ans,
                    'answered_by' => $ansBy,
                    'answered_at' => $ans ? now()->subHours(6) : null,
                ]
            );
        }

        // 6. VOUCHER PROMO
        $vouchersData = [
            [
                'code'         => 'HEMATTHRIFT',
                'name'         => 'Diskon 10% Belanja Thrift',
                'type'         => 'percent',
                'value'        => 10,
                'max_discount' => 35000,
                'min_order'    => 150000,
                'usage_limit'  => 100,
                'used_count'   => 12,
                'expires_at'   => now()->addMonths(3),
                'is_active'    => true,
            ],
            [
                'code'         => 'ONGKIRGRATIS',
                'name'         => 'Potongan Ongkir Rp 20.000',
                'type'         => 'fixed',
                'value'        => 20000,
                'max_discount' => null,
                'min_order'    => 200000,
                'usage_limit'  => 50,
                'used_count'   => 7,
                'expires_at'   => now()->addMonths(2),
                'is_active'    => true,
            ],
            [
                'code'         => 'NEWMEMBER15',
                'name'         => 'Potongan Pembeli Baru Rp 15.000',
                'type'         => 'fixed',
                'value'        => 15000,
                'max_discount' => null,
                'min_order'    => 100000,
                'usage_limit'  => 200,
                'used_count'   => 19,
                'expires_at'   => now()->addMonths(6),
                'is_active'    => true,
            ],
        ];

        foreach ($vouchersData as $v) {
            Voucher::firstOrCreate(['code' => $v['code']], $v);
        }

        // 7. PESANAN DEMO LENGKAP (Selesai, Dikirim, Diproses/Dibayar, Menunggu Bayar)
        $ordersSeed = [
            [
                'order_number'       => 'INV/20261201/TH001',
                'user'               => $andi,
                'product'            => $pDickies,
                'status'             => 'completed',
                'recipient'          => 'Andi Wijaya',
                'phone'              => '081298765432',
                'address'            => 'Jl. Kalimalang Raya No. 48, RT 04/RW 07',
                'city'               => 'Kota Bekasi',
                'province'           => 'Jawa Barat',
                'postal_code'        => '17144',
                'notes'              => 'Tolong bungkus rapi ya kak, buat dipakai besok.',
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 14000,
                'expedition_courier' => 'JNE',
                'expedition_service' => 'REG',
                'expedition_etd'     => '2-3 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => 'JNE0829104412',
                'paid_at'            => now()->subDays(5),
                'shipped_at'         => now()->subDays(4),
                'delivered_at'       => now()->subDays(2),
                'voucher_code'       => 'NEWMEMBER15',
                'discount_amount'    => 15000,
            ],
            [
                'order_number'       => 'INV/20261204/TH002',
                'user'               => $nadia,
                'product'            => $pOxford,
                'status'             => 'shipped',
                'recipient'          => 'Nadia Putri',
                'phone'              => '085712349876',
                'address'            => 'Jl. Buah Batu No. 115, Kel. Cijagra',
                'city'               => 'Kota Bandung',
                'province'           => 'Jawa Barat',
                'postal_code'        => '40265',
                'notes'              => 'Titip di pos satpam kalau rumah kosong.',
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 18000,
                'expedition_courier' => 'SiCepat',
                'expedition_service' => 'REG',
                'expedition_etd'     => '2-3 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => 'SICEPAT99182736',
                'paid_at'            => now()->subDays(2),
                'shipped_at'         => now()->subDay(),
                'delivered_at'       => null,
                'voucher_code'       => null,
                'discount_amount'    => 0,
            ],
            [
                'order_number'       => 'INV/20261205/TH003',
                'user'               => $dewi,
                'product'            => $pStussy,
                'status'             => 'paid',
                'recipient'          => 'Dewi Lestari',
                'phone'              => '082199887766',
                'address'            => 'Jl. Kaliurang KM 7,5 Gg. Cempaka No. 9',
                'city'               => 'Kabupaten Sleman',
                'province'           => 'DI Yogyakarta',
                'postal_code'        => '55281',
                'notes'              => 'Mohon dicek lagi resleting dan saku sebelum kirim.',
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 22000,
                'expedition_courier' => 'J&T Express',
                'expedition_service' => 'EZ',
                'expedition_etd'     => '2-4 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => null,
                'paid_at'            => now()->subHours(5),
                'shipped_at'         => null,
                'delivered_at'       => null,
                'voucher_code'       => 'HEMATTHRIFT',
                'discount_amount'    => 29500,
            ],
            [
                'order_number'       => 'INV/20261206/TH004',
                'user'               => $reza,
                'product'            => $pCarhartt,
                'status'             => 'pending',
                'recipient'          => 'Reza Mahendra',
                'phone'              => '081344556677',
                'address'            => 'Jl. Dharmawangsa Dalam No. 27, Gubeng',
                'city'               => 'Kota Surabaya',
                'province'           => 'Jawa Timur',
                'postal_code'        => '60286',
                'notes'              => null,
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 24000,
                'expedition_courier' => 'JNE',
                'expedition_service' => 'REG',
                'expedition_etd'     => '2-4 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => null,
                'paid_at'            => null,
                'shipped_at'         => null,
                'delivered_at'       => null,
                'voucher_code'       => null,
                'discount_amount'    => 0,
            ],
            [
                'order_number'       => 'INV/20261125/TH005',
                'user'               => $nadia,
                'product'            => $pLevis,
                'status'             => 'completed',
                'recipient'          => 'Nadia Putri',
                'phone'              => '085712349876',
                'address'            => 'Jl. Buah Batu No. 115, Kel. Cijagra',
                'city'               => 'Kota Bandung',
                'province'           => 'Jawa Barat',
                'postal_code'        => '40265',
                'notes'              => 'Pengiriman dalam kota Bandung.',
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 10000,
                'expedition_courier' => 'JNE',
                'expedition_service' => 'REG',
                'expedition_etd'     => '1-2 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => 'JNE0821009911',
                'paid_at'            => now()->subDays(11),
                'shipped_at'         => now()->subDays(10),
                'delivered_at'       => now()->subDays(9),
                'voucher_code'       => null,
                'discount_amount'    => 0,
            ],
            [
                'order_number'       => 'INV/20261127/TH006',
                'user'               => $reza,
                'product'            => $pAdidas,
                'status'             => 'completed',
                'recipient'          => 'Reza Mahendra',
                'phone'              => '081344556677',
                'address'            => 'Jl. Dharmawangsa Dalam No. 27, Gubeng',
                'city'               => 'Kota Surabaya',
                'province'           => 'Jawa Timur',
                'postal_code'        => '60286',
                'notes'              => null,
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 24000,
                'expedition_courier' => 'SiCepat',
                'expedition_service' => 'REG',
                'expedition_etd'     => '2-3 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => 'SICEPAT77120045',
                'paid_at'            => now()->subDays(9),
                'shipped_at'         => now()->subDays(8),
                'delivered_at'       => now()->subDays(6),
                'voucher_code'       => null,
                'discount_amount'    => 0,
            ],
            [
                'order_number'       => 'INV/20261129/TH007',
                'user'               => $andi,
                'product'            => $pAf1,
                'status'             => 'completed',
                'recipient'          => 'Andi Wijaya',
                'phone'              => '081298765432',
                'address'            => 'Jl. Kemang Timur Gg. Mawar No. 12B',
                'city'               => 'Kota Jakarta Selatan',
                'province'           => 'DKI Jakarta',
                'postal_code'        => '12730',
                'notes'              => 'Kirim sore ya bang.',
                'shipping_method'    => 'cod',
                'shipping_cost'      => 12000,
                'expedition_courier' => null,
                'expedition_service' => null,
                'expedition_etd'     => 'Hari ini',
                'payment_method'     => 'cod',
                'tracking_number'    => null,
                'paid_at'            => now()->subDays(7),
                'shipped_at'         => now()->subDays(7),
                'delivered_at'       => now()->subDays(7),
                'voucher_code'       => null,
                'discount_amount'    => 0,
            ],
            [
                'order_number'       => 'INV/20261202/TH008',
                'user'               => $dewi,
                'product'            => $pBlazer,
                'status'             => 'completed',
                'recipient'          => 'Dewi Lestari',
                'phone'              => '082199887766',
                'address'            => 'Jl. Kaliurang KM 7,5 Gg. Cempaka No. 9',
                'city'               => 'Kabupaten Sleman',
                'province'           => 'DI Yogyakarta',
                'postal_code'        => '55281',
                'notes'              => null,
                'shipping_method'    => 'ekspedisi',
                'shipping_cost'      => 12000,
                'expedition_courier' => 'JNE',
                'expedition_service' => 'REG',
                'expedition_etd'     => '1-2 hari',
                'payment_method'     => 'transfer',
                'tracking_number'    => 'JNE0829901122',
                'paid_at'            => now()->subDays(4),
                'shipped_at'         => now()->subDays(3),
                'delivered_at'       => now()->subDays(2),
                'voucher_code'       => null,
                'discount_amount'    => 0,
            ],
        ];

        $seededOrders = [];
        foreach ($ordersSeed as $o) {
            if (!$o['product']) continue;
            $prod = $o['product'];
            $subtotal = (int) $prod->price;
            $total = max(0, $subtotal + $o['shipping_cost'] - $o['discount_amount']);
            $commission = (int) round($subtotal * 0.05);
            $partnerEarn = $subtotal - $commission;

            $order = Order::firstOrCreate(
                ['order_number' => $o['order_number']],
                [
                    'user_id'            => $o['user']->id,
                    'status'             => $o['status'],
                    'total_amount'       => $total,
                    'recipient'          => $o['recipient'],
                    'phone'              => $o['phone'],
                    'address'            => $o['address'],
                    'city'               => $o['city'],
                    'province'           => $o['province'],
                    'postal_code'        => $o['postal_code'],
                    'notes'              => $o['notes'],
                    'shipping_method'    => $o['shipping_method'],
                    'distance_km'        => 0,
                    'shipping_cost'      => $o['shipping_cost'],
                    'expedition_courier' => $o['expedition_courier'],
                    'expedition_cost'    => $o['shipping_cost'],
                    'expedition_service' => $o['expedition_service'],
                    'expedition_etd'     => $o['expedition_etd'],
                    'payment_method'     => $o['payment_method'],
                    'tracking_number'    => $o['tracking_number'],
                    'paid_at'            => $o['paid_at'],
                    'shipped_at'         => $o['shipped_at'],
                    'delivered_at'       => $o['delivered_at'],
                    'voucher_code'       => $o['voucher_code'],
                    'discount_amount'    => $o['discount_amount'],
                ]
            );

            OrderItem::firstOrCreate(
                ['order_id' => $order->id, 'product_id' => $prod->id],
                [
                    'product_name'      => $prod->name,
                    'product_price'     => $subtotal,
                    'product_image'     => $prod->image,
                    'size'              => $prod->size,
                    'quantity'          => 1,
                    'subtotal'          => $subtotal,
                    'commission_amount' => $commission,
                    'partner_earnings'  => $partnerEarn,
                ]
            );

            $seededOrders[$o['order_number']] = $order;
        }

        // 8. CHAT PEMBELI <-> MITRA + FITUR TAWAR HARGA
        $conv1 = Conversation::firstOrCreate(
            ['user_id' => $andi->id, 'partner_id' => $bandung->id],
            ['last_message_at' => now()->subHours(2)]
        );
        if ($conv1->messages()->count() === 0) {
            Message::create([
                'conversation_id' => $conv1->id,
                'sender_id'       => $andi->id,
                'sender_type'     => 'member',
                'message'         => 'Halo kak, jaket denim Levis-nya masih ada? Boleh nego dikit jadi Rp 310.000 nggak kak?',
                'is_read'         => true,
                'read_at'         => now()->subHours(3),
            ]);
            Message::create([
                'conversation_id' => $conv1->id,
                'sender_id'       => $bandung->user_id,
                'sender_type'     => 'partner',
                'message'         => 'Halo Kak Andi, masih ready ya! Boleh banget Rp 310.000, saya terima penawarannya sekarang ya kak.',
                'is_read'         => true,
                'read_at'         => now()->subHours(2),
            ]);
        }

        if ($pLevis) {
            ProductOffer::firstOrCreate(
                ['conversation_id' => $conv1->id, 'product_id' => $pLevis->id, 'buyer_id' => $andi->id],
                [
                    'partner_id'     => $bandung->id,
                    'original_price' => (int) $pLevis->price,
                    'offered_price'  => 310000,
                    'status'         => 'accepted',
                    'responded_at'   => now()->subHours(2),
                ]
            );
        }

        $conv2 = Conversation::firstOrCreate(
            ['user_id' => $reza->id, 'partner_id' => $jakarta->id],
            ['last_message_at' => now()->subMinutes(40)]
        );
        if ($conv2->messages()->count() === 0) {
            Message::create([
                'conversation_id' => $conv2->id,
                'sender_id'       => $reza->id,
                'sender_type'     => 'member',
                'message'         => 'Permisi bang, sepatu Vans Old Skool ukuran 41 boleh di harga Rp 385.000? Kalau deal langsung saya checkout hari ini.',
                'is_read'         => false,
            ]);
        }

        if ($pVans) {
            ProductOffer::firstOrCreate(
                ['conversation_id' => $conv2->id, 'product_id' => $pVans->id, 'buyer_id' => $reza->id],
                [
                    'partner_id'     => $jakarta->id,
                    'original_price' => (int) $pVans->price,
                    'offered_price'  => 385000,
                    'status'         => 'pending',
                ]
            );
        }

        // 9. PENCAIRAN DANA MITRA (1 Selesai Dibayar + 1 Menunggu Persetujuan Admin, komisi konsisten 5%)
        Payout::firstOrCreate(
            ['payout_number' => 'PAY/20261128/001'],
            [
                'partner_id'   => $bandung->id,
                'amount'       => 400000,
                'admin_fee'    => 20000,
                'net_amount'   => 380000,
                'status'       => 'paid',
                'bank_name'    => $bandung->bank_name,
                'bank_account' => $bandung->bank_account,
                'bank_holder'  => $bandung->bank_holder,
                'notes'        => 'Pencairan hasil penjualan akhir November.',
                'admin_notes'  => 'Sudah ditransfer ke BCA a.n. Rina Wulandari.',
                'requested_at' => now()->subDays(8),
                'approved_at'  => now()->subDays(7),
                'paid_at'      => now()->subDays(7),
            ]
        );

        Payout::firstOrCreate(
            ['payout_number' => 'PAY/20261205/002'],
            [
                'partner_id'   => $jakarta->id,
                'amount'       => 350000,
                'admin_fee'    => 17500,
                'net_amount'   => 332500,
                'status'       => 'pending',
                'bank_name'    => $jakarta->bank_name,
                'bank_account' => $jakarta->bank_account,
                'bank_holder'  => $jakarta->bank_holder,
                'notes'        => 'Mohon pencairan minggu pertama Desember ya min.',
                'requested_at' => now()->subHours(10),
            ]
        );

        // 10. KOMPLAIN / RETUR (1 Contoh Open untuk Demo Admin)
        if (isset($seededOrders['INV/20261204/TH002'])) {
            OrderDispute::firstOrCreate(
                ['order_id' => $seededOrders['INV/20261204/TH002']->id, 'user_id' => $nadia->id],
                [
                    'reason'      => 'Ukuran sedikit berbeda dari perkiraan',
                    'description' => 'Halo admin, kemeja sudah saya terima dalam kondisi bersih dan rapi, tapi bagian lengannya agak kependekan di saya. Apakah bisa dibantu diskusi tukar atau potongan voucher?',
                    'status'      => 'open',
                ]
            );
        }

        // 11. LAPORAN / SARAN WEB
        WebReport::firstOrCreate(
            ['email' => 'andi@thrifthub.id', 'category' => 'saran'],
            [
                'user_id' => $andi->id,
                'name'    => 'Andi Wijaya',
                'message' => 'Tampilan filter katalog sekarang sudah enak banget dipakai di HP! Kalau bisa nanti ditambah filter khusus warna baju ya min.',
                'status'  => 'pending',
            ]
        );

        // 12. FOLLOW TOKO, WISHLIST, BADGES & RIWAYAT POIN
        Follower::firstOrCreate(['user_id' => $andi->id, 'partner_id' => $bandung->id]);
        Follower::firstOrCreate(['user_id' => $andi->id, 'partner_id' => $jakarta->id]);
        Follower::firstOrCreate(['user_id' => $nadia->id, 'partner_id' => $jogja->id]);

        if ($pCarhartt) Wishlist::firstOrCreate(['user_id' => $andi->id, 'product_id' => $pCarhartt->id]);
        if ($pLevis)    Wishlist::firstOrCreate(['user_id' => $andi->id, 'product_id' => $pLevis->id]);
        if ($pBlazer)   Wishlist::firstOrCreate(['user_id' => $nadia->id, 'product_id' => $pBlazer->id]);

        UserBadge::firstOrCreate(
            ['user_id' => $andi->id, 'badge_name' => 'Pembeli Pertama'],
            ['badge_type' => 'order', 'badge_icon' => '★', 'criteria' => 'Menyelesaikan pesanan pertama di ThriftHub']
        );
        UserBadge::firstOrCreate(
            ['user_id' => $andi->id, 'badge_name' => 'Reviewer Aktif'],
            ['badge_type' => 'review', 'badge_icon' => '★', 'criteria' => 'Memberikan ulasan jujur untuk membantu pembeli lain']
        );

        if (ActivityLog::where('user_id', $andi->id)->count() === 0) {
            ActivityLog::create([
                'user_id'       => $andi->id,
                'activity_type' => 'order_completed',
                'description'   => 'Menyelesaikan pesanan #INV/20261201/TH001',
                'points_earned' => 50,
            ]);
            ActivityLog::create([
                'user_id'       => $andi->id,
                'activity_type' => 'review_posted',
                'description'   => 'Memberikan ulasan untuk Hoodie Dickies Biru Dongker Tebal',
                'points_earned' => 25,
            ]);
        }

        // 13. LOG AKTIVITAS ADMIN (Minimalis + Rincian untuk Demo)
        if (AdminAccessLog::count() === 0) {
            $logs = [
                [
                    'actor_name' => 'Budi Santoso (admin)',
                    'actor_role' => 'admin',
                    'action'     => 'Login Admin',
                    'summary'    => 'Masuk ke panel Admin ThriftHub',
                    'method'     => 'POST',
                    'path'       => '/admin/login',
                    'ip_address' => '103.145.22.14',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0',
                    'details'    => ['route' => 'admin.login.submit', 'http_status' => 302],
                    'created_at' => now()->subHours(6),
                ],
                [
                    'actor_name' => 'Budi Santoso (admin)',
                    'actor_role' => 'admin',
                    'action'     => 'Buat Voucher Promo',
                    'summary'    => 'Admin membuat voucher HEMATTHRIFT (Diskon 10%)',
                    'method'     => 'POST',
                    'path'       => '/admin/voucher',
                    'ip_address' => '103.145.22.14',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0',
                    'details'    => ['route' => 'admin.vouchers.store', 'http_status' => 302, 'input' => ['code' => 'HEMATTHRIFT', 'type' => 'percent', 'value' => 10]],
                    'created_at' => now()->subHours(4),
                ],
                [
                    'actor_name' => 'Gudang Vintage Bandung (rina@thrifthub.id)',
                    'actor_role' => 'partner',
                    'action'     => 'Tambah Produk',
                    'summary'    => 'Mitra menambahkan Jaket Denim Levis Trucker Biru Pudar',
                    'method'     => 'POST',
                    'path'       => '/mitra/produk',
                    'ip_address' => '114.122.88.51',
                    'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Mobile Chrome/131.0',
                    'details'    => ['route' => 'partner.products.store', 'http_status' => 302, 'input' => ['name' => 'Jaket Denim Levis Trucker Biru Pudar', 'price' => 340000]],
                    'created_at' => now()->subHours(2),
                ],
                [
                    'actor_name' => 'Reza Mahendra (reza@thrifthub.id)',
                    'actor_role' => 'member',
                    'action'     => 'Buat Pesanan',
                    'summary'    => 'Pembeli membuat pesanan #INV/20261206/TH004',
                    'method'     => 'POST',
                    'path'       => '/checkout',
                    'ip_address' => '180.244.160.19',
                    'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0) Safari/604.1',
                    'details'    => ['route' => 'checkout.store', 'http_status' => 302, 'input' => ['city' => 'Kota Surabaya', 'payment_method' => 'transfer']],
                    'created_at' => now()->subMinutes(35),
                ],
            ];

            foreach ($logs as $row) {
                AdminAccessLog::create($row);
            }
        }
    }
}
