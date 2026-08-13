<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'jenis',
        'tipe_nilai',
        'nilai',
        'maksimal_potongan',
        'minimal_belanja',
        'tanggal_mulai',
        'tanggal_berakhir',
        'limit_per_user',
        'is_aktif',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'is_aktif' => 'boolean',
    ];

    public function produks()
    {
        return $this->belongsToMany(Barang::class, 'voucher_produks', 'voucher_id', 'barang_id');
    }

    public function usages()
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function isValid(): bool
    {
        $today = Carbon::today();

        $tanggalMulai = $this->tanggal_mulai ? Carbon::parse($this->tanggal_mulai) : null;
        $tanggalBerakhir = $this->tanggal_berakhir ? Carbon::parse($this->tanggal_berakhir) : null;

        return $this->is_aktif
            && ($tanggalMulai === null || $tanggalMulai->lte($today))
            && ($tanggalBerakhir === null || $tanggalBerakhir->gte($today));
    }

    public function sudahDipakaiOleh(int $userId): bool
    {
        return $this->usages()->where('user_id', $userId)->count() >= $this->limit_per_user;
    }

    public function hitungDiskon(array $items, float $ongkir): int
    {
        $subtotalProduk = 0;
        $subtotalProdukYangCocok = 0;
        $voucherBarangIds = $this->produks()->pluck('barang_id')->map(fn ($id) => (int) $id)->toArray();

        foreach ($items as $item) {
            $barangId = (int) ($item['barang_id'] ?? 0);
            $harga = (float) ($item['harga'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            $subtotalItem = $harga * $qty;
            $subtotalProduk += $subtotalItem;

            if ($this->jenis === 'produk_tertentu' && in_array($barangId, $voucherBarangIds, true)) {
                $subtotalProdukYangCocok += $subtotalItem;
            }
        }

        $base = match ($this->jenis) {
            'total_produk' => $subtotalProduk,
            'produk_tertentu' => $subtotalProdukYangCocok,
            'ongkir' => $ongkir,
            default => 0,
        };

        if ($base <= 0) {
            return 0;
        }

        if ($this->tipe_nilai === 'persen') {
            $diskon = $base * ((float) $this->nilai / 100);
            if ($this->maksimal_potongan !== null && $this->maksimal_potongan !== '' && $diskon > (float) $this->maksimal_potongan) {
                $diskon = (float) $this->maksimal_potongan;
            }
        } else {
            $diskon = (float) $this->nilai;
            if ($diskon > $base) {
                $diskon = $base;
            }
        }

        return (int) round($diskon);
    }
}
