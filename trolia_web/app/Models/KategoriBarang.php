<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriBarang extends Model
{
    // Mengizinkan semua atribut diisi secara otomatis oleh Mass-Assignment
    protected $guarded = [];

    public function getGambarUrlAttribute(): ?string
    {
        if (!$this->gambar) return null;
        return asset('storage/' . $this->gambar);
    }
}