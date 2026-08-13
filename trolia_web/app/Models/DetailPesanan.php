<?php

namespace App\Models;

use App\Models\Barang;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    protected $fillable = ['pesanan_id', 'barang_id', 'jumlah', 'harga_satuan', 'subtotal'];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }
}
