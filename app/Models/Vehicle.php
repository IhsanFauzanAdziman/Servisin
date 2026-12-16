<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel motor.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $table = 'motor';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_motor';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['id_pelanggan', 'plat_nomor', 'merk', 'tipe', 'tahun', 'warna'];

    // Penjelasan: Menyediakan atribut LicensePlate dari kolom model untuk dipakai saat menampilkan data.
    public function getLicensePlateAttribute(): string
    {
        return $this->plat_nomor;
    }

    // Penjelasan: Menyediakan atribut Brand dari kolom model untuk dipakai saat menampilkan data.
    public function getBrandAttribute(): string
    {
        return $this->merk;
    }

    // Penjelasan: Menyediakan atribut Model dari kolom model untuk dipakai saat menampilkan data.
    public function getModelAttribute(): string
    {
        return $this->tipe ?? '';
    }

    // Penjelasan: Menyediakan atribut Year dari kolom model untuk dipakai saat menampilkan data.
    public function getYearAttribute(): ?int
    {
        return $this->tahun === null ? null : (int) $this->tahun;
    }

    // Penjelasan: Menyediakan atribut OwnerName dari kolom model untuk dipakai saat menampilkan data.
    public function getOwnerNameAttribute(): string
    {
        return $this->owner?->nama_pelanggan ?? '';
    }

    // Penjelasan: Membaca induk melalui model Customer.
    public function owner()
    {
        // Alur: Kolom id_pelanggan pada baris ini menunjuk ke Customer.
        return $this->belongsTo(Customer::class, 'id_pelanggan');
    }

    // Penjelasan: Membaca daftar data terkait melalui model ServiceOrder.
    public function orders()
    {
        // Alur: Laravel mencari semua baris ServiceOrder yang kolom id_motor-nya cocok dengan kunci utama model ini.
        return $this->hasMany(ServiceOrder::class, 'id_motor');
    }
}
