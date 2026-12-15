<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $timestamps = false;

    protected $fillable = ['id_wo', 'no_nota', 'tanggal_bayar', 'total_bayar', 'metode_pembayaran', 'status'];

    protected function casts(): array
    {
        return ['tanggal_bayar' => 'datetime'];
    }

    public function order()
    {
        return $this->belongsTo(ServiceOrder::class, 'id_wo');
    }
}
