<?php

namespace App\Models;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KurirPengiriman extends Model
{
    protected $table = 'kurir_pengirimen';
    protected $fillable = ['pesanan_id', 'kurir_id', 'status', 'catatan', 'foto_bukti'];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function kurir()
    {
        return $this->belongsTo(User::class, 'kurir_id');
    }
}
