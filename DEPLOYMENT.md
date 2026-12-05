# Panduan Hosting Gratis (Tanpa Kartu Kredit) — KatalogThrift (Laravel 13)

Stack hosting gratis yang disarankan tanpa kartu kredit:
- **Platform:** [Alwaysdata](https://www.alwaysdata.com) — Paket **Free** (Gratis selamanya, **tanpa kartu kredit**, 1 GB SSD permanen, sudah termasuk MySQL/MariaDB, PHP 8.3/8.4, SSH, Git, Composer, dan **tidak sleep / tidak ada cold start**).

---

## Langkah 1 — Push Perubahan Terbaru ke GitHub

Pastikan aset frontend sudah ter-build (`npm run build` menghasilkan `public/build/` yang ikut ter-commit agar server Alwaysdata 256 MB RAM tidak perlu menjalankan `npm build`), lalu commit & push dari PowerShell lokal di `C:\Users\Daffa\Documents\Laravel\KatalogThrift`:

```powershell
npm run build
git add .
git commit -m "feat: Laravel 13, Editorial Thrift UI/UX Tailwind v4, pagination fix, and Alwaysdata guide"
git push origin main
```

---

## Langkah 2 — Daftar & Konfigurasi Panel Alwaysdata

1. Buka https://www.alwaysdata.com → klik **Sign up** → pilih paket **Free (100 MB–1 GB, €0)**. Tidak perlu kartu kredit.
2. Catat **Account Name** Anda (misal `katalogthrift` → domain gratis Anda menjadi `https://katalogthrift.alwaysdata.net`).
3. **Atur Versi PHP ke 8.3 atau 8.4:**
   - Di panel kiri Alwaysdata → klik **Environment** → **PHP**.
   - Pilih versi **8.4** (atau **8.3**), lalu klik **Submit**.
4. **Aktifkan Akses SSH:**
   - Klik **Remote access** → **SSH** → klik ikon edit pada user SSH default → atur password (atau tambahkan SSH key) dan pastikan **Password login** dicentang → **Submit**.
5. **Buat Database MySQL:**
   - Klik **Databases** → **MySQL**.
   - Catat **Host** (format: `mysql-<account>.alwaysdata.net`) dan **Username/Password** di tab **Users** (jika belum punya password user MySQL, buat/edit dulu di tab **Users**).
   - Klik **Add a database** → buat nama database, misal `<account>_katalogthrift` → **Submit**.

---

## Langkah 3 — Deploy Laravel via SSH di Alwaysdata

Buka PowerShell di komputer Anda lalu masuk via SSH (ganti `<account>` dengan Account Name Alwaysdata Anda):

```powershell
ssh <account>@ssh-<account>.alwaysdata.net
```

Setelah masuk ke terminal server Alwaysdata, jalankan perintah berikut satu per satu:

```bash
# 1. Clone repository GitHub Anda
git clone https://github.com/Ark41661/katalog-thrift.git katalog-thrift
cd katalog-thrift

# 2. Install dependensi PHP produksi (hemat RAM untuk Free Tier 256 MB)
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --prefer-dist --optimize-autoloader

# 3. Buat file .env produksi
cp .env.example .env
nano .env
```

Isi file `.env` di Alwaysdata seperti berikut (sesuaikan bagian bertanda `<...>`):

```env
APP_NAME="Katalog Thrift"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:dSnrag0sBosJH2jPhv1Pr/jD23zBzign6woKM/6T1uw=
APP_URL=https://<account>.alwaysdata.net

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=mysql-<account>.alwaysdata.net
DB_PORT=3306
DB_DATABASE=<account>_katalogthrift
DB_USERNAME=<user_mysql_anda>
DB_PASSWORD=<password_mysql_anda>

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync

CATALOG_USE_FULLTEXT_SEARCH=false

ADMIN_ENTRY_PATH=portal-admin-secondstore
ADMIN_USERNAME=admin
ADMIN_PASSWORD=<GANTI_PASSWORD_ADMIN_KUAT>

STORE_NAME="Katalog Thrift"
WHATSAPP_NUMBER=6281234567890
```

Simpan di `nano` dengan `Ctrl+O` → `Enter` → `Ctrl+X`, lalu jalankan inisialisasi Laravel:

```bash
# 4. Pastikan folder storage writable & buat symlink storage
chmod -R 775 storage bootstrap/cache
php artisan storage:link

# 5. Jalankan migrasi database
php artisan migrate --force

# (Opsional — hanya sekali jika ingin isi data produk & mitra contoh)
php artisan db:seed --force

# 6. Cache konfigurasi, route, dan view untuk performa maksimal
php artisan optimize
```

---

## Langkah 4 — Arahkan Website Alwaysdata ke Folder `/public`

1. Di panel admin Alwaysdata → klik **Web** → **Sites**.
2. Klik ikon edit pada site default (`<account>.alwaysdata.net`).
3. Pada bagian **Configuration**:
   - **Type:** `PHP`
   - **Root directory:** `/katalog-thrift/public` *(pastikan mengarah ke folder `public`, bukan root repo!)*
4. Di tab **SSL**, pastikan **Force HTTPS** diaktifkan → klik **Submit**.
5. Buka `https://<account>.alwaysdata.net` dan `https://<account>.alwaysdata.net/up` di browser Anda!

---

## Cara Update Web di Masa Depan (Cukup 3 Baris)

Setiap kali Anda mengubah kode di lokal:
1. Di lokal: `npm run build`, lalu `git add . && git commit -m "..." && git push origin main`.
2. Di SSH Alwaysdata:
   ```bash
   cd ~/katalog-thrift
   git pull origin main
   COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize:clear && php artisan optimize
   ```

---

## Alternatif Docker (Jika Suatu Saat Pindah ke Back4App Containers / Render)

File [Dockerfile](Dockerfile), [docker/entrypoint.sh](docker/entrypoint.sh), dan [render.yaml](render.yaml) tetap tersedia di repository ini (termasuk multi-stage Node build untuk Tailwind CSS v4 + Vite + PHP 8.4 + dukungan SSL TiDB Cloud Serverless).
