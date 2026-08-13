<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UlasanBarangFoto extends Model
{
    protected $table = 'ulasan_barang_fotos';

    protected $fillable = [
        'ulasan_barang_id',
        'foto_path',
        'file_size',
        'original_filename',
    ];

    public function ulasanBarang()
    {
        return $this->belongsTo(UlasanBarang::class, 'ulasan_barang_id');
    }
}
