<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\RiwayatStok;
use App\Models\StokBarang;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public function record(
        int $barangId,
        string $tipe,
        int $jumlah,
        int $userId,
        ?string $keterangan = null,
    ): RiwayatStok {
        if (!in_array($tipe, ['masuk', 'keluar'], true) || $jumlah < 1) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jenis dan jumlah pergerakan stok tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($barangId, $tipe, $jumlah, $userId, $keterangan) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($barangId);
            $stok = StokBarang::query()
                ->where('barang_id', $barang->id)
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                $stok = StokBarang::create([
                    'barang_id' => $barang->id,
                    'jumlah' => 0,
                    'keterangan' => 'Dikelola melalui Manajemen Stok',
                ]);
            }

            $stokSaatIni = (int) $stok->jumlah;
            if ($tipe === 'keluar' && $stokSaatIni < $jumlah) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$barang->nama} tidak mencukupi. Tersedia {$stokSaatIni} {$barang->satuan}.",
                ]);
            }

            $stok->jumlah = $tipe === 'masuk'
                ? $stokSaatIni + $jumlah
                : $stokSaatIni - $jumlah;
            $stok->save();

            return RiwayatStok::create([
                'barang_id' => $barang->id,
                'user_id' => $userId,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan,
            ]);
        });
    }
}
