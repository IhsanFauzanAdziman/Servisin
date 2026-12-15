<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mechanic extends Model
{
    protected $table = 'mekanik';

    protected $primaryKey = 'id_mekanik';

    public $timestamps = false;

    protected $fillable = ['id_user', 'nama_mekanik', 'no_hp', 'status'];

    public function getNameAttribute(): string
    {
        return $this->nama_mekanik;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function orders()
    {
        return $this->hasMany(ServiceOrder::class, 'id_mekanik');
    }
}
