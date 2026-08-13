<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UlasanBarang extends Model
{
    protected $fillable = ['barang_id', 'user_id', 'pesanan_id', 'rating', 'komentar', 'is_deleted'];

    protected $casts = [
        'is_deleted' => 'boolean',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function fotos()
    {
        return $this->hasMany(UlasanBarangFoto::class, 'ulasan_barang_id');
    }

    public function getTotalFileSize()
    {
        return $this->fotos()->sum('file_size');
    }
}