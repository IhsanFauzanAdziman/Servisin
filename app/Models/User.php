<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel users.


namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_user';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['nama', 'email', 'password', 'role'];

    // Penjelasan: Sembunyikan kolom ini ketika model diubah menjadi array atau JSON.
    protected $hidden = ['password'];

    // Penjelasan: Menentukan tipe nilai saat dibaca melalui model, misalnya tanggal atau kata sandi ter-hash.
    protected function casts(): array
    {
        return ['password' => 'hashed', 'created_at' => 'datetime'];
    }

    // Penjelasan: Menyediakan atribut Name dari kolom model untuk dipakai saat menampilkan data.
    public function getNameAttribute(): string
    {
        return $this->nama;
    }

    // Penjelasan: Membaca satu data terkait melalui model Customer.
    public function customerProfile()
    {
        // Alur: Laravel mencari satu baris Customer yang kolom id_user-nya cocok dengan kunci utama model ini.
        return $this->hasOne(Customer::class, 'id_user');
    }

    // Penjelasan: Membaca satu data terkait melalui model Mechanic.
    public function mechanicProfile()
    {
        // Alur: Laravel mencari satu baris Mechanic yang kolom id_user-nya cocok dengan kunci utama model ini.
        return $this->hasOne(Mechanic::class, 'id_user');
    }
}
