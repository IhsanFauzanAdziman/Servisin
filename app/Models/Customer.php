<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel pelanggan.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'pelanggan';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_pelanggan';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_user', 'nama_pelanggan', 'no_hp', 'alamat'];

    // Penjelasan: Membaca induk melalui model User.
    public function user()
    {
        // Alur: Kolom id_user pada baris ini menunjuk ke User.
        return $this->belongsTo(User::class, 'id_user');
    }

    // Penjelasan: Membaca daftar data terkait melalui model Vehicle.
    public function vehicles()
    {
        // Alur: Laravel mencari semua baris Vehicle yang kolom id_pelanggan-nya cocok dengan kunci utama model ini.
        return $this->hasMany(Vehicle::class, 'id_pelanggan');
    }
}
