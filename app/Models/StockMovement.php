<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class StockMovement extends Model
{
    protected $table = 'riwayat_stok';

    protected $primaryKey = 'id_riwayat';

    public $timestamps = false;

    protected $fillable = ['id_suku_cadang', 'id_user', 'jenis', 'jumlah', 'stok_sebelum', 'stok_sesudah', 'keterangan', 'tanggal'];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    public function getCreatedAtAttribute(): ?Carbon
    {
        return $this->tanggal;
    }

    public function getChangeAttribute(): int
    {
        return $this->jenis === 'keluar' ? -(int) $this->jumlah : (int) $this->jumlah;
    }

    public function getNoteAttribute(): string
    {
        return $this->keterangan ?? '';
    }

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class, 'id_suku_cadang');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
