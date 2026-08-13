<?php

namespace App\Models;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RiwayatStok extends Model
{
    protected $fillable = ['barang_id', 'user_id', 'tipe', 'jumlah', 'keterangan'];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
