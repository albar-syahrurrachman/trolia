<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\KategoriBarang;

class Barang extends Model
{
    protected $fillable = [
        'kategori_barang_id', 'nama', 'deskripsi', 'harga', 'harga_mitra', 'harga_karyawan', 'diskon_persen',
        'diskon_aktif', 'satuan', 'stok', 'foto', 'is_aktif',
        'merek', 'berat'
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriBarang::class, 'kategori_barang_id');
    }

    public function stokBarang()
    {
        return $this->hasOne(\App\Models\StokBarang::class, 'barang_id');
    }

    public function fotos()
    {
        return $this->hasMany(BarangFoto::class, 'barang_id')->orderBy('urutan');
    }

    public function ulasans()
    {
        return $this->hasMany(UlasanBarang::class, 'barang_id');
    }

    public function vouchers()
    {
        return $this->belongsToMany(Voucher::class, 'voucher_produks', 'barang_id', 'voucher_id');
    }

    public function getRatingAttribute()
    {
        return $this->ulasans()->avg('rating') ?? 0;
    }

    public function getJumlahUlasanAttribute()
    {
        return $this->ulasans()->count();
    }

    public function hargaUntukUser($user = null)
    {
        if ($user && method_exists($user, 'hasRole') && $user->hasRole('mitra')) {
            return $this->harga_mitra !== null ? $this->harga_mitra : $this->harga;
        }

        return $this->harga;
    }

    public function hargaBerdasarkanRole(string $role, ?string $tipeHarga = null)
    {
        if ($role === 'mitra') {
            return $this->harga_mitra ?? $this->harga;
        }

        if ($role === 'pelanggan' && $tipeHarga === 'karyawan') {
            return $this->harga_karyawan ?? $this->harga;
        }

        return $this->harga;
    }

    public function hargaDiskonUntukUser($user = null)
    {
        if (!$this->diskon_aktif || !$this->diskon_persen) {
            return null;
        }
        $hargaDasar = $this->hargaUntukUser($user);
        return round($hargaDasar * (1 - $this->diskon_persen / 100));
    }
}