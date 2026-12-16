<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel suku_cadang.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sparepart extends Model
{
    protected $table = 'suku_cadang';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_suku_cadang';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['kode_barang', 'nama_barang', 'harga', 'stok', 'stok_minimum', 'satuan'];

    // Penjelasan: Menyediakan atribut Code dari kolom model untuk dipakai saat menampilkan data.
    public function getCodeAttribute(): string
    {
        return $this->kode_barang;
    }

    // Penjelasan: Menyediakan atribut Name dari kolom model untuk dipakai saat menampilkan data.
    public function getNameAttribute(): string
    {
        return $this->nama_barang;
    }

    // Penjelasan: Menyediakan atribut Price dari kolom model untuk dipakai saat menampilkan data.
    public function getPriceAttribute(): float
    {
        return (float) $this->harga;
    }

    // Penjelasan: Menyediakan atribut Stock dari kolom model untuk dipakai saat menampilkan data.
    public function getStockAttribute(): int
    {
        return (int) $this->stok;
    }

    // Penjelasan: Menyediakan atribut MinStock dari kolom model untuk dipakai saat menampilkan data.
    public function getMinStockAttribute(): int
    {
        return (int) $this->stok_minimum;
    }

    // Penjelasan: Membaca daftar data terkait melalui model StockMovement.
    public function movements()
    {
        // Alur: Laravel mencari semua baris StockMovement yang kolom id_suku_cadang-nya cocok dengan kunci utama model ini.
        return $this->hasMany(StockMovement::class, 'id_suku_cadang');
    }
}
