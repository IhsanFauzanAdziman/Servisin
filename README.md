# Servisin — Laravel PHP + database MySQL dari tim

Proyek Laravel dalam ZIP ini memakai struktur **12 tabel asli** pada `database/servisin.sql`: `users`, `pelanggan`, `motor`, `booking`, `mekanik`, `work_order`, `jasa_servis`, `detail_jasa`, `suku_cadang`, `detail_suku_cadang`, `riwayat_stok`, dan `pembayaran`. Kode PHP memakai nama kolom asli seperti `id_wo`, `plat_nomor`, dan `total_biaya`. Tidak ada migrasi aplikasi yang membuat ulang tabel tersebut.

## Jalankan di Windows (VS Code / XAMPP)

1. Ekstrak ZIP, buka folder `servisin` (berisi `artisan` dan `composer.json`).
2. Siapkan PHP 8.2+, ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, Composer 2, dan MySQL/MariaDB. Hidupkan MySQL XAMPP.
3. Buat database `servisin` di phpMyAdmin (boleh kosong).
4. Buka terminal VS Code di folder `servisin`, jalankan `composer install`.
5. Salin `.env.example` ke `.env`, sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` dengan akun database yang benar.
6. Jalankan `php artisan key:generate`, lalu jalankan:
   ```bash
   php artisan migrate --seed
   ```
   Migration membuat 12 tabel Servisin (aman jika tabel sudah ada) dan Seeder mengisi akun demo (`kasir@servisin.local` / `kasir12345`, `mekanik@servisin.local` / `mekanik12345`, `nadia@example.com` / `pelanggan123`), data master suku cadang & kendaraan, serta 36 transaksi work order selesai selama 6 periode bulan untuk analitik dan prediksi.
7. Jalankan `php artisan serve`, buka `http://127.0.0.1:8000`. Akun pelanggan baru juga dapat dibuat di `/daftar`.

Setelah mengganti file proyek lama, pertahankan `.env` dan data MySQL yang sudah ada, lalu jalankan `php artisan optimize:clear` dan `php artisan servisin:check`.

Jika `php` tidak dikenali, tambahkan folder `C:\xampp\php` ke PATH atau panggil `C:\xampp\php\php.exe`. Instal Composer jika perintah `composer` belum dikenali.

## Alur yang tersedia

- **Pelanggan:** daftar/masuk, kelola motor (CRUD + cari), booking servis, cek status berdasarkan plat, lihat riwayat dan nota.
- **Kasir:** CRUD & pencarian kendaraan, mekanik, suku cadang, dan work order; tugaskan mekanik; terima rincian; catat pembayaran lunas; cetak nota; **Dashboard Analitik Bisnis** (4 indikator agregasi + grafik Chart.js + filter periode); **Prediksi Bisnis** (SMA-3 & Exponential Smoothing manual + grafik + MAD/MSE/MAPE); serta **Laporan Keuangan** (cetak & ekspor CSV).
- **Mekanik:** lihat penugasan, catat pekerjaan, biaya jasa, suku cadang yang dipakai, kirim rincian ke kasir.
- Stok divalidasi dan dipotong saat mekanik mengirim rincian pemakaian (transaksi database + kunci baris): bila stok tidak cukup, rincian langsung ditolak di sisi mekanik. Kasir hanya mencatat pembayaran dan tidak memotong stok lagi. Stok keluar tercatat di `riwayat_stok`. Booking dan status mekanik ikut diperbarui.

Portal dan login memakai renderer desain Figma asli. Halaman kerja memakai layout, logo, sidebar, warna, dan status Servisin dengan konten database dinamis; tampilan internal belum identik di setiap piksel dengan 70+ adegan contoh statis dalam pratinjau Figma. `public/desain-asli.html` dan `desain-figma.zip` disertakan sebagai acuan.

## Deploy

Set document root server ke direktori `servisin/public`, isi kredensial database *di server* dalam `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke domain HTTPS, jalankan `composer install --no-dev --optimize-autoloader` dan `php artisan key:generate` **hanya saat pertama menyiapkan kunci**. Pertahankan APP_KEY saat deploy berikutnya. Beri hak tulis pada `storage` dan `bootstrap/cache`. Impor SQL hanya untuk database kosong; jangan jalankan migrasi yang menghapus tabel tim.

Lingkungan pembuatan ZIP ini tidak memiliki executable PHP, Composer, atau server MySQL. Struktur, rute, dan arsip diperiksa secara statis; pengujian login, booking, transaksi, laporan, dan nota harus dijalankan di komputer/server dengan PHP dan database aktif sebelum dirilis. Kredensial server tidak disimpan dalam ZIP.
