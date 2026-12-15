<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceDetail extends Model
{
    protected $table = 'detail_suku_cadang';

    protected $primaryKey = 'id_detail_sparepart';

    public $timestamps = false;

    protected $fillable = ['id_wo', 'id_suku_cadang', 'qty', 'harga', 'subtotal'];

    public function getUnitPriceAttribute(): float
    {
        return (float) $this->harga;
    }

    public function getSubtotalPriceAttribute(): float
    {
        return (float) $this->subtotal;
    }

    public function order()
    {
        return $this->belongsTo(ServiceOrder::class, 'id_wo');
    }

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class, 'id_suku_cadang');
    }
}
