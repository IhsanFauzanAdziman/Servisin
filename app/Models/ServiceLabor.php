<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel detail_jasa.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceLabor extends Model
{
    protected $table = 'detail_jasa';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_detail_jasa';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_wo', 'id_jasa', 'qty', 'harga', 'subtotal'];
}
