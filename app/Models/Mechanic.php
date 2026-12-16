<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel mekanik.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mechanic extends Model
{
    protected $table = 'mekanik';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_mekanik';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_user', 'nama_mekanik', 'no_hp', 'status'];

    // Penjelasan: Menyediakan atribut Name dari kolom model untuk dipakai saat menampilkan data.
    public function getNameAttribute(): string
    {
        return $this->nama_mekanik;
    }

    // Penjelasan: Membaca induk melalui model User.
    public function user()
    {
        // Alur: Kolom id_user pada baris ini menunjuk ke User.
        return $this->belongsTo(User::class, 'id_user');
    }

    // Penjelasan: Membaca daftar data terkait melalui model ServiceOrder.
    public function orders()
    {
        // Alur: Laravel mencari semua baris ServiceOrder yang kolom id_mekanik-nya cocok dengan kunci utama model ini.
        return $this->hasMany(ServiceOrder::class, 'id_mekanik');
    }
}
