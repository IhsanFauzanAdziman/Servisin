<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceLabor extends Model
{
    protected $table = 'detail_jasa';

    protected $primaryKey = 'id_detail_jasa';

    public $timestamps = false;

    protected $fillable = ['id_wo', 'id_jasa', 'qty', 'harga', 'subtotal'];
}
