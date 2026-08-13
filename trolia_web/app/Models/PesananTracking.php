<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananTracking extends Model
{
    protected $fillable = ['pesanan_id', 'status', 'keterangan'];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }
}
