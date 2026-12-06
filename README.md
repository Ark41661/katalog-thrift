<p align="center">
  <img src="public/images/thrifthub-logo.jpg" width="140" alt="ThriftHub Logo" style="border-radius: 16px;" />
</p>

<h1 align="center">ThriftHub</h1>

<p align="center">
  <strong>Platform Katalog & Marketplace Thrift Multi-Mitra Terkurasi</strong><br />
  Belanja pakaian preloved pilihan yang sudah dicek, bersih, transparan ukurannya, dan siap langsung dipakai.
</p>

<p align="center">
  <a href="https://thrifthub.alwaysdata.net">Live Demo</a> ·
  <a href="#fitur-utama">Fitur Utama</a> ·
  <a href="#instalasi-lokal">Instalasi Lokal</a> ·
  <a href="#akun-demo--voucher">Akun Demo</a> ·
  <a href="#pengujian-otomatis">Pengujian</a>
</p>

---

## Tentang ThriftHub

**ThriftHub** adalah aplikasi web marketplace *thrift & preloved fashion* berbasis **Laravel 13** dan **Tailwind CSS v4** yang menghubungkan toko-toko thrift lokal terverifikasi di Indonesia dengan pembeli dalam satu platform terpadu.

### Tujuan Platform
- **Untuk Pembeli:** Memudahkan pencarian pakaian thrift berkualitas dengan transparansi ukuran nyata (`cm`), label status *Sudah Dicuci*, foto multi-sudut, catatan minus jujur, hingga fitur tawar harga langsung dengan penjual.
- **Untuk Mitra Toko (UMKM Thrift):** Menyediakan portal manajemen produk, pesanan, input resi, chat pelanggan, laporan penjualan, hingga pencairan dana yang teratur dan transparan.
- **Untuk Lingkungan:** Mendukung gaya hidup *slow fashion* untuk memperpanjang usia pakai pakaian dan mengurangi limbah tekstil.

---

## Analisa Kelebihan & Keterbatasan (Beserta Solusinya)

| Aspek | Kelebihan ThriftHub | Keterbatasan Alami Thrift & Solusi Sistem |
|---|---|---|
| **Stok & Ketersediaan** | Filter katalog e-commerce modern (kategori, rentang harga, ukuran, brand, status cuci, toko mitra) dengan active chips & scroll mandiri. | Mayoritas item thrift unik (1 barang 1 ukuran) → ditangani dengan **atomic stock lock (`lockForUpdate`)** saat checkout dan pengembalian stok otomatis jika pesanan dibatalkan/kedaluwarsa. |
| **Kualitas & Transparansi** | Detail lingkar dada/panjang (`cm`), label *Sudah Dicuci*, galeri multi-foto + zoom lightbox, dan ulasan pembeli. | Barang preloved bisa memiliki tanda pakai wajar → penjual wajib mengisi **catatan minus transparan** serta tersedia alur **Komplain & Retur** yang diawasi Admin. |
| **Pengiriman & Ongkir** | Mendukung 38 provinsi Indonesia, estimasi ongkir hybrid (berbasis kota asal mitra), dan COD area terjangkau. | Belanja dari beberapa toko beda kota → sistem otomatis **memecah pesanan (order split)** per toko mitra agar ongkir, resi, dan saldo tiap toko akurat. |
| **Pembayaran & Keamanan** | Mendukung Transfer Bank (unggah bukti bayar), COD, Voucher Promo, dan harga deal Tawar Harga 1x pakai. | Pembayaran manual perlu verifikasi → seluruh kalkulasi harga/ongkir divalidasi **server-side (anti-tampering)** dan siap diaktifkan otomatis via **Midtrans Snap + Webhook SHA-512**. |

---

## Fitur Utama

### 1. Pengunjung & Pembeli (Member)
- **Storefront & Filter Katalog Modern:** Pencarian inline, sidebar filter sticky dengan scroll independen, preset rentang harga, grid ukuran, pencarian brand, filter *Sudah Dicuci*, active filter chips, sort otomatis, dan drawer filter mobile.
- **Detail Produk Lengkap:** Multi-foto galeri dengan lightbox, detail ukuran (`cm`), status cuci, catatan minus, rekomendasi *pairing outfit*, Tanya Jawab (Q&A), dan ulasan pembeli.
- **Lookbook, Editorial & Komunitas UGC:** Inspirasi *mix & match* dengan hotspot produk, artikel panduan perawatan/gaya, dan galeri OOTD dari pembeli.
- **Checkout & Transaksi:** Buku alamat lengkap, kalkulasi ongkir otomatis, kode voucher promo, **Tawar Harga (Make-an-Offer)** di chat yang otomatis berlaku 1x saat checkout, upload bukti bayar, lacak resi, konfirmasi barang diterima, pembatalan pesanan + restore stok, dan pengajuan komplain/retur.
- **Autentikasi:** Email/password, Reset Password, dan **Google OAuth (Socialite)**.

### 2. Portal Mitra Toko (Partner)
- **Sidebar Text-Only Collapsible:** Navigasi bersih tanpa ikon berlebih yang dapat di-collapse/expand serta grup menu accordion.
- **Manajemen Produk & Lookbook:** CRUD produk + upload multi-foto galeri, detail thrift (*Sudah Dicuci*, lingkar dada/panjang, catatan minus), filter status & pencarian.
- **Pesanan & Pengiriman:** Konfirmasi pesanan, validasi wajib input nomor resi untuk ekspedisi, laporan penjualan + cetak struk (terproteksi IDOR), dan analitik toko.
- **Pencairan Dana:** Saldo tersedia otomatis sinkron dengan penjualan valid (`komisi 5%`), auto-fill rekening bank dari Profil Toko, dan kunci transaksi anti-overdraft.
- **Interaksi Pelanggan:** Chat real-time dengan pembeli, terima/tolak penawaran harga, dan jawab pertanyaan produk (Q&A).

### 3. Panel Super Admin
- **Moderasi Platform:** Persetujuan pendaftaran mitra baru, moderasi produk, foto komunitas UGC, ulasan, laporan produk, dan laporan/saran web.
- **Keuangan & Treasury:** Pantau omzet bersih (mengecualikan pesanan batal/refund), komisi platform, persetujuan & pembayaran pencairan dana mitra, serta manajemen **Voucher Promo**.
- **Komplain & Retur:** Tinjau bukti komplain pembeli dan putuskan *Refund* atau *Tolak* secara teraudit.
- **Log Aktivitas Admin:** Pencatatan otomatis aktivitas penting (siapa, peran, waktu, keterangan) dengan tampilan tabel minimalis + modal **Rincian** (IP, route, status HTTP, payload ter-sanitasi).
- **Pengaturan Toko Ringkas:** Pengaturan identitas platform, WhatsApp admin, kota asal toko, dan rekening transfer resmi dalam satu form sederhana.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3+, Laravel 13, Laravel Socialite (Google OAuth), Laravel Sanctum
- **Frontend:** Blade Components, Tailwind CSS v4, Vite 6, Vanilla JS ringan (tanpa framework berat)
- **Database:** MySQL (Produksi/Lokal) & SQLite in-memory (Pengujian Otomatis)
- **Integrasi Opsional:** Google OAuth, Midtrans Snap (Webhook SHA-512), Brevo/Gmail SMTP, Komerce RajaOngkir V2 / OSRM

---

## Instalasi Lokal

### Prasyarat
- PHP >= 8.3 (dengan ekstensi `pdo_mysql`, `gd`, `mbstring`, `openssl`, `curl`)
- Composer & Node.js >= 18 + npm
- MySQL / MariaDB (misal Laragon atau XAMPP)

### Langkah Menjalankan

```bash
# 1. Clone repositori
git clone https://github.com/Ark41661/katalog-thrift.git
cd katalog-thrift

# 2. Instal dependensi PHP & Frontend
composer install
npm install

# 3. Salin file konfigurasi lingkungan
cp .env.example .env
php artisan key:generate
```

Atur koneksi database pada `.env`:
```env
APP_NAME="ThriftHub"
STORE_NAME="ThriftHub"
BANK_HOLDER="ThriftHub"
CATALOG_TITLE="ThriftHub Catalog"

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan migrasi, seed data demo Indonesia, build aset, dan jalankan server:
```bash
php artisan storage:link
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Buka di browser: `http://127.0.0.1:8000`

---

## Akun Demo & Voucher

Setelah menjalankan `php artisan migrate:fresh --seed`, seluruh data demo Indonesia siap dipakai:

| Role | Nama | Email / Username | Password | URL Login |
|---|---|---|---|---|
| **Super Admin** | Budi Santoso | `admin@thrifthub.id` | `admin123` | `/admin/login` *(sesuai `ADMIN_ENTRY_PATH`)* |
| **Mitra (Gold)** | Rina Wulandari *(Gudang Vintage Bandung)* | `rina@thrifthub.id` | `partner123` | `/mitra/login` |
| **Mitra (Platinum)** | Dimas Pratama *(Lapak Jalanan JKT)* | `dimas@thrifthub.id` | `partner123` | `/mitra/login` |
| **Mitra (Silver)** | Sari Kusuma *(Lemari Lama Jogja)* | `sari@thrifthub.id` | `partner123` | `/mitra/login` |
| **Mitra (Pending)** | Fajar Nugroho *(Kios Bekas Surabaya)* | `fajar@thrifthub.id` | `partner123` | `/mitra/login` *(untuk demo persetujuan Admin)* |
| **Pembeli (Gold)** | Andi Wijaya | `andi@thrifthub.id` | `member123` | `/login` |
| **Pembeli (Silver)** | Nadia Putri | `nadia@thrifthub.id` | `member123` | `/login` |
| **Pembeli** | Reza Mahendra | `reza@thrifthub.id` | `member123` | `/login` |
| **Pembeli** | Dewi Lestari | `dewi@thrifthub.id` | `member123` | `/login` |

### Kode Voucher Aktif
- `HEMATTHRIFT` — Diskon 10% (maks Rp 35.000, min. belanja Rp 150.000)
- `ONGKIRGRATIS` — Potongan Rp 20.000 (min. belanja Rp 200.000)
- `NEWMEMBER15` — Potongan Rp 15.000 (min. belanja Rp 100.000)

---

## Konfigurasi Opsional (`.env`)

### 1. Google Login (OAuth 2.0)
Daftarkan Authorized Redirect URI `https://<domain-anda>/auth/google/callback` di Google Cloud Console, lalu isi di `.env`:
```env
GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxx
GOOGLE_REDIRECT_URI=https://thrifthub.alwaysdata.net/auth/google/callback
```

### 2. Midtrans Snap (Opsional)
```env
MIDTRANS_ENABLED=true
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx
```
Endpoint webhook (otomatis mengecualikan CSRF & memverifikasi SHA-512 signature): `POST /webhooks/midtrans`.

### 3. Email SMTP Transaksional (Opsional)
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=xxxx@smtp-brevo.com
MAIL_PASSWORD=xsmtpsib-xxxx
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@thrifthub.id
MAIL_FROM_NAME="ThriftHub"
```

---

## Pengujian Otomatis

ThriftHub dilengkapi **53 pengujian otomatis (428 assertions)** mencakup alur checkout, keamanan IDOR, anti-tampering ongkir, pencairan dana, voucher, komplain, nego harga, Google OAuth, filter katalog, log aktivitas admin, dan seluruh rute sidebar:

```bash
php artisan test
```

Untuk perintah scheduler kedaluwarsa pesanan pending (otomatis kembalikan stok jika melewati batas bayar):
```bash
php artisan orders:expire-pending
```

---

## Deploy ke Alwaysdata (Produksi)

```bash
cd ~/katalog-thrift && git pull origin main && php artisan migrate --force && php artisan optimize:clear && php artisan optimize
```
*(Gunakan `php artisan migrate:fresh --seed --force` hanya jika ingin mereset database produksi dengan data demo awal.)*

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
