<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel riwayat_stok.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class StockMovement extends Model
{
    protected $table = 'riwayat_stok';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_riwayat';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_suku_cadang', 'id_user', 'jenis', 'jumlah', 'stok_sebelum', 'stok_sesudah', 'keterangan', 'tanggal'];

    // Penjelasan: Menentukan tipe nilai saat dibaca melalui model, misalnya tanggal atau kata sandi ter-hash.
    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    // Penjelasan: Menyediakan atribut CreatedAt dari kolom model untuk dipakai saat menampilkan data.
    public function getCreatedAtAttribute(): ?Carbon
    {
        return $this->tanggal;
    }

    // Penjelasan: Menyediakan atribut Change dari kolom model untuk dipakai saat menampilkan data.
    public function getChangeAttribute(): int
    {
        return $this->jenis === 'keluar' ? -(int) $this->jumlah : (int) $this->jumlah;
    }

    // Penjelasan: Menyediakan atribut Note dari kolom model untuk dipakai saat menampilkan data.
    public function getNoteAttribute(): string
    {
        return $this->keterangan ?? '';
    }

    // Penjelasan: Membaca induk melalui model Sparepart.
    public function sparepart()
    {
        // Alur: Kolom id_suku_cadang pada baris ini menunjuk ke Sparepart.
        return $this->belongsTo(Sparepart::class, 'id_suku_cadang');
    }

    // Penjelasan: Membaca induk melalui model User.
    public function user()
    {
        // Alur: Kolom id_user pada baris ini menunjuk ke User.
        return $this->belongsTo(User::class, 'id_user');
    }
}
