<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekeningTujuan extends Model
{
    protected $fillable = ['nama_bank', 'nomor_rekening', 'atas_nama', 'aktif'];

    protected $casts = [
        'aktif' => 'boolean',
    ];
}
