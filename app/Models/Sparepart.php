<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sparepart extends Model
{
    protected $table = 'suku_cadang';

    protected $primaryKey = 'id_suku_cadang';

    public $timestamps = false;

    protected $fillable = ['kode_barang', 'nama_barang', 'harga', 'stok', 'stok_minimum', 'satuan'];

    public function getCodeAttribute(): string
    {
        return $this->kode_barang;
    }

    public function getNameAttribute(): string
    {
        return $this->nama_barang;
    }

    public function getPriceAttribute(): float
    {
        return (float) $this->harga;
    }

    public function getStockAttribute(): int
    {
        return (int) $this->stok;
    }

    public function getMinStockAttribute(): int
    {
        return (int) $this->stok_minimum;
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'id_suku_cadang');
    }
}
