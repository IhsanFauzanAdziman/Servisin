<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel pembayaran.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'pembayaran';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_pembayaran';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_wo', 'no_nota', 'tanggal_bayar', 'total_bayar', 'metode_pembayaran', 'status'];

    // Penjelasan: Menentukan tipe nilai saat dibaca melalui model, misalnya tanggal atau kata sandi ter-hash.
    protected function casts(): array
    {
        return ['tanggal_bayar' => 'datetime'];
    }

    // Penjelasan: Membaca induk melalui model ServiceOrder.
    public function order()
    {
        // Alur: Kolom id_wo pada baris ini menunjuk ke ServiceOrder.
        return $this->belongsTo(ServiceOrder::class, 'id_wo');
    }
}
