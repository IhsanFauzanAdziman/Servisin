<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel detail_suku_cadang.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceDetail extends Model
{
    protected $table = 'detail_suku_cadang';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_detail_sparepart';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_wo', 'id_suku_cadang', 'qty', 'harga', 'subtotal'];

    // Penjelasan: Menyediakan atribut UnitPrice dari kolom model untuk dipakai saat menampilkan data.
    public function getUnitPriceAttribute(): float
    {
        return (float) $this->harga;
    }

    // Penjelasan: Menyediakan atribut SubtotalPrice dari kolom model untuk dipakai saat menampilkan data.
    public function getSubtotalPriceAttribute(): float
    {
        return (float) $this->subtotal;
    }

    // Penjelasan: Membaca induk melalui model ServiceOrder.
    public function order()
    {
        // Alur: Kolom id_wo pada baris ini menunjuk ke ServiceOrder.
        return $this->belongsTo(ServiceOrder::class, 'id_wo');
    }

    // Penjelasan: Membaca induk melalui model Sparepart.
    public function sparepart()
    {
        // Alur: Kolom id_suku_cadang pada baris ini menunjuk ke Sparepart.
        return $this->belongsTo(Sparepart::class, 'id_suku_cadang');
    }
}
