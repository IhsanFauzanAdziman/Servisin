<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel booking.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'booking';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_booking';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_pelanggan', 'id_motor', 'tanggal_booking', 'keluhan', 'status'];

    // Penjelasan: Menentukan tipe nilai saat dibaca melalui model, misalnya tanggal atau kata sandi ter-hash.
    protected function casts(): array
    {
        return ['tanggal_booking' => 'date'];
    }

    // Penjelasan: Membaca satu data terkait melalui model ServiceOrder.
    public function order()
    {
        // Alur: Laravel mencari satu baris ServiceOrder yang kolom id_booking-nya cocok dengan kunci utama model ini.
        return $this->hasOne(ServiceOrder::class, 'id_booking');
    }
}
