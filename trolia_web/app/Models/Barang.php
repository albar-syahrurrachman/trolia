<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\KategoriBarang;

class Barang extends Model
{
    protected $fillable = [
        'kategori_barang_id', 'nama', 'deskripsi', 'harga', 'harga_silver', 'harga_gold', 'diskon_persen',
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
        $memberTier = 'bronze';

        if ($user && isset($user->member_tier)) {
            $memberTier = in_array($user->member_tier, ['bronze', 'silver', 'gold'], true)
                ? $user->member_tier
                : 'bronze';
        }

        return $this->hargaBerdasarkanTier($memberTier);
    }

    public function hargaBerdasarkanTier(?string $memberTier = 'bronze')
    {
        $tier = in_array($memberTier, ['bronze', 'silver', 'gold'], true) ? $memberTier : 'bronze';

        return match ($tier) {
            'silver' => $this->harga_silver ?? $this->harga,
            'gold' => $this->harga_gold ?? $this->harga,
            default => $this->harga,
        };
    }

    public function hargaBerdasarkanRole(string $role, ?string $tipeHarga = null)
    {
        if ($role === 'karyawan') {
            return $this->hargaBerdasarkanTier('gold');
        }

        if ($role === 'mitra') {
            return $this->hargaBerdasarkanTier('silver');
        }

        if ($role === 'pelanggan' && $tipeHarga === 'karyawan') {
            return $this->hargaBerdasarkanTier('gold');
        }

        if ($role === 'pelanggan' && $tipeHarga === 'silver') {
            return $this->hargaBerdasarkanTier('silver');
        }

        return $this->hargaBerdasarkanTier('bronze');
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