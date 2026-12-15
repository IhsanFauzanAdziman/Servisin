<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'booking';

    protected $primaryKey = 'id_booking';

    public $timestamps = false;

    protected $fillable = ['id_pelanggan', 'id_motor', 'tanggal_booking', 'keluhan', 'status'];

    protected function casts(): array
    {
        return ['tanggal_booking' => 'date'];
    }

    public function order()
    {
        return $this->hasOne(ServiceOrder::class, 'id_booking');
    }
}
