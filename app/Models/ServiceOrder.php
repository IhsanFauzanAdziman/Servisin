<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ServiceOrder extends Model
{
    protected $table = 'work_order';

    protected $primaryKey = 'id_wo';

    public $timestamps = false;

    protected $fillable = ['no_wo', 'id_booking', 'id_pelanggan', 'id_motor', 'id_mekanik', 'id_kasir', 'tanggal_masuk', 'tanggal_selesai', 'keluhan', 'catatan_pekerjaan', 'status', 'total_jasa', 'total_suku_cadang', 'total_biaya'];

    protected function casts(): array
    {
        return ['tanggal_masuk' => 'datetime', 'tanggal_selesai' => 'datetime'];
    }

    public function getNumberAttribute(): string
    {
        return $this->no_wo;
    }

    public function getComplaintAttribute(): string
    {
        return $this->keluhan;
    }

    public function getWorkNotesAttribute(): ?string
    {
        return $this->catatan_pekerjaan;
    }

    public function getServiceFeeAttribute(): float
    {
        return (float) $this->total_jasa;
    }

    public function getTotalCostAttribute(): float
    {
        return (float) $this->total_biaya;
    }

    public function getCompletedAtAttribute(): ?Carbon
    {
        return $this->tanggal_selesai;
    }

    public function getServiceDateAttribute(): ?Carbon
    {
        return $this->booking?->tanggal_booking ?? $this->tanggal_masuk;
    }

    public function getSourceAttribute(): string
    {
        return $this->id_booking ? 'booking' : 'walk-in';
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'id_motor');
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'id_booking');
    }

    public function mechanic()
    {
        return $this->belongsTo(Mechanic::class, 'id_mekanik');
    }

    public function details()
    {
        return $this->hasMany(ServiceDetail::class, 'id_wo');
    }

    public function serviceDetails()
    {
        return $this->hasMany(ServiceLabor::class, 'id_wo');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'id_wo');
    }
}
