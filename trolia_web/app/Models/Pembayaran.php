<?php

namespace App\Models;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $fillable = [
        'pesanan_id',
        'metode',
        'status',
        'jumlah',
        'bukti_transfer',
        'status_refund',
        'catatan_refund',
        'direfund_at',
        'direfund_oleh',
    ];

    protected $casts = [
        'direfund_at' => 'datetime',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function adminRefund()
    {
        return $this->belongsTo(\App\Models\User::class, 'direfund_oleh');
    }
}
