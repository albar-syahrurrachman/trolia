<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriBarang extends Model
{
    protected $fillable = ['nama', 'gambar'];

    public function getGambarUrlAttribute(): ?string
    {
        if (!$this->gambar) return null;
        return asset('storage/' . $this->gambar);
    }
}
