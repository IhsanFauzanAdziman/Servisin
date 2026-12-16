<?php
// Penjelasan: Tempat mendaftarkan dan menyiapkan layanan aplikasi ketika Laravel dimulai.


namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Penjelasan: Tempat mendaftarkan layanan ke container Laravel.
    public function register(): void {}

    // Penjelasan: Tempat menjalankan konfigurasi setelah layanan terdaftar.
    public function boot(): void {}
}
