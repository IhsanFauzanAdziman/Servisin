<?php
// Penjelasan: Mendaftarkan perintah Artisan untuk memeriksa instalasi Servisin.


use App\Models\Mechanic;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('servisin:check', function (): int {
    try {
        // Penjelasan: Coba buka koneksi database sehingga konfigurasi yang keliru terdeteksi.
        DB::connection()->getPdo();
    } catch (Throwable $e) {
        $this->error('Koneksi database gagal: '.$e->getMessage());

        return 1;
    }

    $tables = ['users', 'pelanggan', 'motor', 'booking', 'mekanik', 'work_order', 'jasa_servis',
        'detail_jasa', 'suku_cadang', 'detail_suku_cadang', 'riwayat_stok', 'pembayaran'];
    // Penjelasan: Bandingkan daftar tabel yang diharapkan dengan tabel yang tersedia.
    $missing = array_values(array_filter($tables, fn ($table) => ! Schema::hasTable($table)));
    if ($missing) {
        $this->error('Tabel belum tersedia: '.implode(', ', $missing));

        return 1;
    }

    $this->info('Koneksi database berhasil. Semua 12 tabel Servisin tersedia.');
    foreach (['pelanggan', 'kasir', 'mekanik', 'admin'] as $role) {
        $this->line($role.': '.User::where('role', $role)->count().' akun');
    }
    // Penjelasan: Cari akun mekanik tanpa profil dan profil yang belum memiliki akun.
    $unlinked = User::where('role', 'mekanik')->whereDoesntHave('mechanicProfile')->count();
    $orphan = Mechanic::whereNull('id_user')->count();
    if ($unlinked || $orphan) {
        $this->warn("Akun mekanik tanpa profil: $unlinked; profil tanpa akun: $orphan. Hubungkan melalui Data Mekanik.");
    }

    return 0;
})->purpose('Memeriksa koneksi MySQL, tabel Servisin, dan relasi akun mekanik tanpa mengubah data');
