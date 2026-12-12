# Panduan Deploy Portal SMPN 6 Petarukan

Panduan ini berisi langkah demi langkah untuk memasang portal di server. Ikuti urutannya dari atas ke bawah. Ada dua jalur: **A. VPS / server sendiri** dan **B. Shared hosting (cPanel)**. Bagian lain berlaku untuk keduanya.

## 0. Sebelum mulai (cek dulu)

- [ ] PHP **8.3 atau lebih baru** dengan ekstensi: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`, `curl`, `gd` (atau `imagick`)
- [ ] MySQL / MariaDB
- [ ] Composer (di VPS) atau akses SSH / terminal cPanel
- [ ] Domain sudah diarahkan ke server, dan SSL (HTTPS) aktif
- [ ] Semua perubahan terbaru sudah di-`push` ke GitHub (`https://github.com/dhiarbz/web-sekolah`)
- [ ] `php artisan test` lolos di komputer Anda

> **Tidak perlu `npm install` / `npm run build` di server.** Halaman portal memakai Tailwind dan Font Awesome dari CDN, bukan Vite. Server perlu koneksi internet keluar agar CDN bisa dimuat oleh pengunjung.

## 1. Siapkan database

1. Buat database baru (misalnya `portal_smpn6`).
2. Buat **user MySQL khusus** dengan password kuat dan beri akses hanya ke database itu. Jangan pakai `root`.
3. Catat: nama database, user, password, host (biasanya `127.0.0.1` atau `localhost`).

## 2A. Jalur VPS (Ubuntu + Nginx)

```bash
# 1. Ambil kode
cd /var/www
git clone https://github.com/dhiarbz/web-sekolah.git portal-smpn6
cd portal-smpn6

# 2. Pasang dependensi (tanpa paket dev seperti Boost)
composer install --no-dev --optimize-autoloader

# 3. Siapkan .env
cp .env.example .env
nano .env          # isi sesuai bagian "Isi .env produksi" di bawah
php artisan key:generate

# 4. Buat tabel dan akun admin
php artisan migrate --force
php artisan db:seed --force

# 5. Link penyimpanan foto (WAJIB, kalau tidak foto upload tidak tampil)
php artisan storage:link

# 6. Izin folder
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# 7. Cache untuk performa
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Nginx**: `root` harus mengarah ke folder **`public`**.

```nginx
server {
    server_name namadomain.sch.id;
    root /var/www/portal-smpn6/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* { deny all; }
    client_max_body_size 30M;   # unggah banyak foto sekaligus
}
```

Lalu aktifkan HTTPS: `sudo certbot --nginx -d namadomain.sch.id`.

## 2B. Jalur shared hosting (cPanel)

1. Di komputer Anda jalankan `composer install --no-dev --optimize-autoloader`, lalu kompres project jadi `.zip` **tanpa** folder `node_modules` dan **tanpa** file `.env`.
2. Unggah dan ekstrak lewat File Manager ke folder **di luar** `public_html`, misalnya `/home/USER/portal-smpn6`.
3. Isi `public_html` dengan **isi folder `public`** milik project (`index.php`, `.htaccess`, `Gambar/`, dan seterusnya).
4. Edit `public_html/index.php`, ubah dua jalur ini agar menunjuk ke folder project:
   ```php
   require __DIR__.'/../portal-smpn6/vendor/autoload.php';
   $app = require_once __DIR__.'/../portal-smpn6/bootstrap/app.php';
   ```
5. Buat `.env` di `/home/USER/portal-smpn6/.env` (lihat bagian di bawah).
6. Di **Terminal cPanel** atau SSH, dari folder project:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   ```
7. Link storage: kalau tidak ada akses SSH, buat symlink lewat Terminal cPanel:
   ```bash
   ln -s /home/USER/portal-smpn6/storage/app/public /home/USER/public_html/storage
   ```
8. Pastikan folder `storage` dan `bootstrap/cache` bisa ditulis (izin `775`).
9. Pastikan versi PHP di cPanel (menu *Select PHP Version*) adalah 8.3.

## 3. Isi `.env` produksi

```env
APP_NAME="Portal SMPN 6 Petarukan"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://namadomain.sch.id
APP_KEY=               # diisi otomatis oleh php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portal_smpn6
DB_USERNAME=user_khusus_portal
DB_PASSWORD=PASSWORD_DATABASE_YANG_KUAT

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

ADMIN_NAME="Admin SMPN 6 Petarukan"
ADMIN_EMAIL=emailadmin@sekolah.sch.id
ADMIN_PASSWORD=PASSWORD_ADMIN_YANG_KUAT
```

Yang wajib dicek:
- `APP_DEBUG=false` dan `APP_ENV=production`. Kalau debug menyala, halaman error membocorkan kode dan rahasia.
- `SESSION_SECURE_COOKIE=true` hanya jika situs sudah memakai HTTPS. Kalau HTTPS belum aktif, login admin tidak akan tersimpan.
- `ADMIN_PASSWORD` hanya dibaca saat `php artisan db:seed`. Kalau dikosongkan, seeder membuat password acak dan **menampilkannya satu kali** di terminal, jadi catat saat itu juga.
- **Jangan pernah** meng-commit `.env` ke GitHub. File itu sudah diabaikan oleh `.gitignore`.

### Penting jika situs ada di belakang proxy (Cloudflare, load balancer, Nginx lain)

Laravel hanya percaya alamat IP asli pengunjung kalau proxy-nya didaftarkan. Kalau tidak, **semua pengunjung terlihat berasal dari satu IP (IP proxy)**, sehingga batas komentar (3 per menit) dan batas login berlaku untuk seluruh situs sekaligus, dan satu orang bisa mengunci semua orang. Di `bootstrap/app.php`, dalam `withMiddleware`, tambahkan:

```php
$middleware->trustProxies(at: ['IP.PROXY.ANDA']);   // atau '*' bila proxy memang satu-satunya jalan masuk
```

Tes: kirim komentar dari dua perangkat berbeda, keduanya tidak boleh saling menghabiskan jatah.

## 3b. Jadwal otomatis (cron)

Log aktivitas lama (lebih dari 6 bulan) dihapus otomatis oleh jadwal harian Laravel. Supaya jalan, tambahkan **satu** baris cron di server (di cPanel: menu *Cron Jobs*, setiap menit):

```
* * * * * cd /var/www/portal-smpn6 && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Tes setelah deploy

- [ ] Buka `https://namadomain.sch.id`, halaman tampil dan berita termuat
- [ ] Klik **Mode Admin** di footer, login dengan email dan password admin
- [ ] Buat satu berita dengan foto, pastikan fotonya tampil
- [ ] Di bagian galeri, klik **Tambah Foto Galeri**, unggah satu foto, pastikan tampil lalu hapus lagi
- [ ] Coba kirim komentar sebagai pengunjung
- [ ] Klik satu berita, alamat browser berubah menjadi `/berita/...`. Buka alamat itu di tab baru, beritanya langsung tampil.
- [ ] Buka `/sitemap.xml`, `/rss.xml` dan `/robots.txt`, semuanya tampil (bukan 404)
- [ ] Di toolbar admin: coba **Akun**, **Log**, dan **Backup** (unduh satu file zip)
- [ ] Buka `https://namadomain.sch.id/.env`, hasilnya harus **404 / Forbidden** (bukan isi file)
- [ ] Ganti password admin awal kalau masih memakai password sementara

## 5. Update setelah ada perubahan kode

```bash
cd /var/www/portal-smpn6          # folder project di server
git pull origin master
composer install --no-dev --optimize-autoloader
php artisan migrate --force        # jalankan jika ada migrasi baru
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Setelah mengubah `.env`, selalu jalankan lagi `php artisan config:cache`.

## 6. Backup rutin (dan cara memulihkan)

**Cara termudah:** login sebagai Admin, klik **Backup** di toolbar admin. File zip berisi seluruh data dan foto. Simpan di tempat aman, karena berisi hash kata sandi. Lakukan ini rutin (misalnya mingguan) dan sebelum setiap update besar.

**Memulihkan** (di server yang kodenya sama, setelah `php artisan migrate`):

```bash
php artisan portal:restore /lokasi/backup-portal-20261212-101500.zip
```

Perintah ini **menimpa semua data dan foto** yang ada, dan meminta konfirmasi dulu.

Cadangan tambahan secara manual:

Yang perlu dibackup:
1. **Database** (`mysqldump -u USER -p portal_smpn6 > backup.sql`)
2. **Folder `storage/app/public/`** (isi foto berita dan galeri)
3. File **`.env`** (simpan di tempat aman, bukan di GitHub)

## 6b. Mengelola akun

Admin dapat membuat akun **Editor** (hanya berita, galeri, komentar) atau **Admin** lewat tombol **Akun**. Setiap pengguna bisa mengganti kata sandinya sendiri lewat tombol **Kata Sandi**. Kata sandi minimal 10 karakter dengan huruf dan angka. Mengubah peran, mereset kata sandi, atau menghapus akun langsung mengeluarkan pengguna itu dari semua sesi login.

## 7. Mengganti password admin lewat terminal (cadangan, jika lupa semua akses)

```bash
php artisan tinker --execute="App\Models\User::where('email','emailadmin@sekolah.sch.id')->update(['password'=>Hash::make('PASSWORD-BARU')]);"
```

Mengubah `ADMIN_PASSWORD` di `.env` **tidak** mengubah akun yang sudah ada. Seeder hanya membuat akun baru.

## 8. Masalah yang sering terjadi

| Gejala | Penyebab dan solusi |
|---|---|
| Halaman putih / error 500 | Lihat `storage/logs/laravel.log`. Biasanya izin folder `storage` belum benar atau `APP_KEY` kosong. |
| Foto yang diunggah tidak tampil (404) | `php artisan storage:link` belum dijalankan, atau symlink salah. |
| Login admin berhasil tapi langsung keluar | `SESSION_SECURE_COOKIE=true` tetapi situs belum HTTPS, atau `APP_URL` tidak sama dengan alamat yang dibuka. |
| Error `419 Page Expired` | Cache lama. Jalankan `php artisan config:clear`, lalu `config:cache` lagi. |
| Error 429 saat login | Terlalu banyak percobaan (batas 5 per menit). Tunggu satu menit. |
| Unggah foto gagal | Batas ukuran server kecil. Naikkan `upload_max_filesize` dan `post_max_size` di PHP (misalnya `30M`), dan `client_max_body_size` di Nginx. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan config:cache` lagi. |
| `Class ... not found` setelah update | Jalankan `composer install --no-dev --optimize-autoloader` lagi. |

## Ringkasan cepat

```
git pull → composer install --no-dev → migrate --force → config/route/view:cache
```
