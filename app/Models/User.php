<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $fillable = ['nama', 'email', 'password', 'role'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'created_at' => 'datetime'];
    }

    public function getNameAttribute(): string
    {
        return $this->nama;
    }

    public function customerProfile()
    {
        return $this->hasOne(Customer::class, 'id_user');
    }

    public function mechanicProfile()
    {
        return $this->hasOne(Mechanic::class, 'id_user');
    }
}
