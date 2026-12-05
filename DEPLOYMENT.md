# Panduan Upgrade Lokal & Hosting Gratis — KatalogThrift (Laravel 13 + MySQL)

Stack hosting gratis yang disiapkan:
- **Aplikasi Web:** [Render](https://render.com) — Free Web Service (Docker **PHP 8.4 + Apache**, 750 jam/bulan, HTTPS otomatis, tanpa kartu kredit)
- **Database MySQL:** [TiDB Cloud Serverless](https://tidbcloud.com) — Kompatibel penuh dengan MySQL, gratis selamanya (*forever-free*), SSL aktif

---

## Langkah 1 — Finalisasi Upgrade Laravel 13 di Lokal

Buka PowerShell di folder proyek `C:\Users\Daffa\Documents\Laravel\KatalogThrift`, pastikan PHP lokal sudah **minimal PHP 8.3** (`php -v`), lalu jalankan perintah berikut:

### 1.1 Hapus file boilerplate legacy Laravel 10 (sudah digantikan `bootstrap/app.php`)
```powershell
Remove-Item -Force -ErrorAction SilentlyContinue `
  app/Http/Kernel.php, `
  app/Console/Kernel.php, `
  app/Exceptions/Handler.php, `
  app/Http/Middleware/Authenticate.php, `
  app/Http/Middleware/EncryptCookies.php, `
  app/Http/Middleware/PreventRequestsDuringMaintenance.php, `
  app/Http/Middleware/RedirectIfAuthenticated.php, `
  app/Http/Middleware/TrimStrings.php, `
  app/Http/Middleware/TrustHosts.php, `
  app/Http/Middleware/TrustProxies.php, `
  app/Http/Middleware/ValidateSignature.php, `
  app/Http/Middleware/VerifyCsrfToken.php, `
  app/Providers/AuthServiceProvider.php, `
  app/Providers/BroadcastServiceProvider.php, `
  app/Providers/EventServiceProvider.php, `
  app/Providers/RouteServiceProvider.php, `
  tests/CreatesApplication.php
```

### 1.2 Update Composer ke Laravel 13 & Verifikasi
```powershell
composer update --with-all-dependencies
php artisan optimize:clear
php artisan --version
php artisan route:list
php artisan test
```
Pastikan `php artisan --version` menampilkan **Laravel Framework 13.x** dan `php artisan test` lulus semua (endpoint `/up` dan `/`).

### 1.3 Buat `APP_KEY` untuk Server Produksi
Salin output perintah berikut (mulai dari `base64:...`) untuk dimasukkan ke Render nanti:
```powershell
php artisan key:generate --show
```

---

## Langkah 2 — Buat Database MySQL Gratis (TiDB Cloud Serverless)

1. Daftar / login gratis di https://tidbcloud.com.
2. Klik **Create Cluster** → pilih **Serverless (Free)** → pilih region terdekat (mis. **Singapore / ap-southeast-1**).
3. Setelah cluster aktif, klik **Connect** → pilih **Connect With: General** (atau **PHP**).
4. Klik **Generate Password** dan catat kredensial berikut:
   - `DB_HOST` (contoh: `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
   - `DB_PORT` (`4000`)
   - `DB_DATABASE` (`test`, atau buat database baru mis. `katalog_thrift` via SQL Editor TiDB)
   - `DB_USERNAME`
   - `DB_PASSWORD`

---

## Langkah 3 — Push ke GitHub

Commit seluruh perubahan (termasuk `composer.lock` hasil `composer update`, `Dockerfile`, `docker/entrypoint.sh`, `render.yaml`) lalu push ke repository GitHub Anda:
```powershell
git add .
git commit -m "Upgrade to Laravel 13 and add Render + TiDB Cloud Docker deployment"
git push origin main
```

---

## Langkah 4 — Deploy 1-Klik di Render (Gratis)

1. Login ke https://dashboard.render.com (bisa pakai akun GitHub).
2. Klik **New +** → pilih **Blueprint**.
3. Hubungkan repository GitHub `KatalogThrift` Anda. Render otomatis membaca file `render.yaml`.
4. Isi Environment Variables yang diminta Render:
   - `APP_KEY` → hasil `php artisan key:generate --show` (format `base64:...`)
   - `APP_URL` → URL Render Anda (contoh: `https://katalog-thrift.onrender.com`)
   - `DB_HOST`, `DB_PORT` (`4000`), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` → dari TiDB Cloud
   - `ADMIN_ENTRY_PATH` → jalur login admin rahasia (mis. `portal-rahasia-toko`)
   - `ADMIN_USERNAME` & `ADMIN_PASSWORD` → gunakan password kuat (bukan `admin123`)
   - `WHATSAPP_NUMBER` → format `628xxxxxxxxxx`
   - *(Opsional)* `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` (`https://<domain-anda>/auth/google/callback`), dan `RAJAONGKIR_API_KEY`
5. Klik **Apply**. Render akan mem-build `Dockerfile` (PHP 8.4 + Apache), menjalankan migrasi database otomatis, dan mengecek health endpoint `/up`.

### Inisialisasi Data Awal (Opsional, Sekali Saja)
Jika ingin mengisi data contoh dari `DatabaseSeeder`:
1. Di dashboard Render → **Environment**, ubah `RUN_SEED` menjadi `true`, lalu simpan (Render akan redeploy & menjalankan seed).
2. Setelah selesai, **segera kembalikan `RUN_SEED` ke `false`** dan ubah password akun default hasil seed.

---

## Catatan Penting Free Tier

- **Cold Start:** Render Free menidurkan container setelah 15 menit tanpa kunjungan. Akses pertama setelah tidur membutuhkan ±20–45 detik.
- **Penyimpanan Upload Gambar:** Filesystem container Render bersifat sementara (*ephemeral*) — file yang diunggah ke `storage/app/public` akan hilang setiap kali redeploy. Untuk menyimpan foto produk/UGC secara permanen, di sprint berikutnya disarankan menghubungkan **Cloudflare R2** (gratis 10 GB/bulan, kompatibel driver `s3` Laravel).
- **Keamanan P0:** Sebelum promosi besar ke publik, jadwalkan *Track A (Security & Financial Hotfix)* dari laporan audit untuk menutup celah manipulasi harga/ongkir, IDOR struk, upload SVG, dan race condition payout.
