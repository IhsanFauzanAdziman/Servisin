<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $table = 'motor';

    protected $primaryKey = 'id_motor';

    public $timestamps = false;

    protected $fillable = ['id_pelanggan', 'plat_nomor', 'merk', 'tipe', 'tahun', 'warna'];

    public function getLicensePlateAttribute(): string
    {
        return $this->plat_nomor;
    }

    public function getBrandAttribute(): string
    {
        return $this->merk;
    }

    public function getModelAttribute(): string
    {
        return $this->tipe ?? '';
    }

    public function getYearAttribute(): ?int
    {
        return $this->tahun === null ? null : (int) $this->tahun;
    }

    public function getOwnerNameAttribute(): string
    {
        return $this->owner?->nama_pelanggan ?? '';
    }

    public function owner()
    {
        return $this->belongsTo(Customer::class, 'id_pelanggan');
    }

    public function orders()
    {
        return $this->hasMany(ServiceOrder::class, 'id_motor');
    }
}
