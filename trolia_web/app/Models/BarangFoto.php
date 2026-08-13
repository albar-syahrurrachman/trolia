<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangFoto extends Model
{
    protected $fillable = ['barang_id', 'foto', 'urutan'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}