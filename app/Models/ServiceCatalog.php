<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCatalog extends Model
{
    protected $table = 'jasa_servis';

    protected $primaryKey = 'id_jasa';

    public $timestamps = false;

    protected $fillable = ['nama_jasa', 'deskripsi', 'harga', 'status'];
}
