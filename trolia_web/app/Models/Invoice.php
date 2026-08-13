<?php

namespace App\Models;

use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['pesanan_id', 'nomor_invoice', 'total', 'tanggal_invoice'];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }
}
