<?php
// Penjelasan: Model Eloquent untuk membaca dan menyimpan baris tabel work_order.


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ServiceOrder extends Model
{
    protected $table = 'work_order';

    // Penjelasan: Kunci utama ini menentukan identitas baris saat Laravel mencari, memperbarui, atau menghapus data.
    protected $primaryKey = 'id_wo';

    // Penjelasan: Laravel tidak menulis pasangan created_at dan updated_at otomatis pada tabel ini.
    public $timestamps = false;

    // Penjelasan: Daftar kolom yang boleh diisi bersama melalui create atau update.
    protected $fillable = ['no_wo', 'id_booking', 'id_pelanggan', 'id_motor', 'id_mekanik', 'id_kasir', 'tanggal_masuk', 'tanggal_selesai', 'keluhan', 'catatan_pekerjaan', 'status', 'total_jasa', 'total_suku_cadang', 'total_biaya'];

    // Penjelasan: Menentukan tipe nilai saat dibaca melalui model, misalnya tanggal atau kata sandi ter-hash.
    protected function casts(): array
    {
        return ['tanggal_masuk' => 'datetime', 'tanggal_selesai' => 'datetime'];
    }

    // Penjelasan: Menyediakan atribut Number dari kolom model untuk dipakai saat menampilkan data.
    public function getNumberAttribute(): string
    {
        return $this->no_wo;
    }

    // Penjelasan: Menyediakan atribut Complaint dari kolom model untuk dipakai saat menampilkan data.
    public function getComplaintAttribute(): string
    {
        return $this->keluhan;
    }

    // Penjelasan: Menyediakan atribut WorkNotes dari kolom model untuk dipakai saat menampilkan data.
    public function getWorkNotesAttribute(): ?string
    {
        return $this->catatan_pekerjaan;
    }

    // Penjelasan: Menyediakan atribut ServiceFee dari kolom model untuk dipakai saat menampilkan data.
    public function getServiceFeeAttribute(): float
    {
        return (float) $this->total_jasa;
    }

    // Penjelasan: Menyediakan atribut TotalCost dari kolom model untuk dipakai saat menampilkan data.
    public function getTotalCostAttribute(): float
    {
        return (float) $this->total_biaya;
    }

    // Penjelasan: Menyediakan atribut CompletedAt dari kolom model untuk dipakai saat menampilkan data.
    public function getCompletedAtAttribute(): ?Carbon
    {
        return $this->tanggal_selesai;
    }

    // Penjelasan: Menyediakan atribut ServiceDate dari kolom model untuk dipakai saat menampilkan data.
    public function getServiceDateAttribute(): ?Carbon
    {
        return $this->booking?->tanggal_booking ?? $this->tanggal_masuk;
    }

    // Penjelasan: Menyediakan atribut Source dari kolom model untuk dipakai saat menampilkan data.
    public function getSourceAttribute(): string
    {
        return $this->id_booking ? 'booking' : 'walk-in';
    }

    // Penjelasan: Membaca induk melalui model Vehicle.
    public function vehicle()
    {
        // Alur: Kolom id_motor pada baris ini menunjuk ke Vehicle.
        return $this->belongsTo(Vehicle::class, 'id_motor');
    }

    // Penjelasan: Membaca induk melalui model Booking.
    public function booking()
    {
        // Alur: Kolom id_booking pada baris ini menunjuk ke Booking.
        return $this->belongsTo(Booking::class, 'id_booking');
    }

    // Penjelasan: Membaca induk melalui model Mechanic.
    public function mechanic()
    {
        // Alur: Kolom id_mekanik pada baris ini menunjuk ke Mechanic.
        return $this->belongsTo(Mechanic::class, 'id_mekanik');
    }

    // Penjelasan: Membaca daftar data terkait melalui model ServiceDetail.
    public function details()
    {
        // Alur: Laravel mencari semua baris ServiceDetail yang kolom id_wo-nya cocok dengan kunci utama model ini.
        return $this->hasMany(ServiceDetail::class, 'id_wo');
    }

    // Penjelasan: Membaca daftar data terkait melalui model ServiceLabor.
    public function serviceDetails()
    {
        // Alur: Laravel mencari semua baris ServiceLabor yang kolom id_wo-nya cocok dengan kunci utama model ini.
        return $this->hasMany(ServiceLabor::class, 'id_wo');
    }

    // Penjelasan: Membaca satu data terkait melalui model Payment.
    public function payment()
    {
        // Alur: Laravel mencari satu baris Payment yang kolom id_wo-nya cocok dengan kunci utama model ini.
        return $this->hasOne(Payment::class, 'id_wo');
    }
}
