<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VoucherController extends Controller
{
    public function cekVoucher(Request $request)
    {
        $kode = trim((string) $request->input('kode'));
        $metodePengiriman = $request->input('metode_pengiriman');
        $subtotalProduk = $request->input('subtotal_produk');
        $ongkir = $request->input('ongkir');
        $items = $request->input('items');

        if ($kode === '') {
            return response()->json([
                'message' => 'Kode voucher wajib diisi.',
            ], 422);
        }

        if (!in_array($metodePengiriman, ['pickup', 'delivery'], true)) {
            return response()->json([
                'message' => 'Metode pengiriman tidak valid.',
            ], 422);
        }

        if (!is_numeric($subtotalProduk)) {
            return response()->json([
                'message' => 'Subtotal produk harus berupa angka.',
            ], 422);
        }

        if (!is_numeric($ongkir)) {
            return response()->json([
                'message' => 'Ongkir harus berupa angka.',
            ], 422);
        }

        if (!is_array($items)) {
            return response()->json([
                'message' => 'Items harus berupa array.',
            ], 422);
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                return response()->json([
                    'message' => 'Format items tidak valid.',
                ], 422);
            }

            if (empty($item['barang_id']) || !is_numeric($item['barang_id'])) {
                return response()->json([
                    'message' => 'Setiap item harus memiliki barang_id yang valid.',
                ], 422);
            }

            if (!isset($item['harga']) || !is_numeric($item['harga'])) {
                return response()->json([
                    'message' => 'Setiap item harus memiliki harga yang valid.',
                ], 422);
            }

            if (!isset($item['qty']) || !is_numeric($item['qty'])) {
                return response()->json([
                    'message' => 'Setiap item harus memiliki qty yang valid.',
                ], 422);
            }
        }

        $voucher = Voucher::whereRaw('UPPER(kode) = ?', [strtoupper($kode)])->first();

        if (! $voucher) {
            return response()->json([
                'message' => 'Kode voucher tidak ditemukan.',
            ], 422);
        }

        if (! $voucher->isValid()) {
            return response()->json([
                'message' => 'Voucher sudah tidak berlaku atau belum aktif.',
            ], 422);
        }

        $userId = Auth::id();

        if ($userId !== null && $voucher->sudahDipakaiOleh((int) $userId)) {
            return response()->json([
                'message' => 'Kamu sudah pernah menggunakan voucher ini.',
            ], 422);
        }

        if ($voucher->minimal_belanja !== null && $voucher->minimal_belanja !== '' && (float) $subtotalProduk < (float) $voucher->minimal_belanja) {
            return response()->json([
                'message' => 'Voucher ini butuh minimal belanja produk Rp' . number_format($voucher->minimal_belanja, 0, ',', '.') . ' (belum termasuk ongkir). Belanja produk kamu saat ini baru Rp' . number_format($subtotalProduk, 0, ',', '.') . '.',
            ], 422);
        }

        if ($voucher->jenis === 'ongkir' && $metodePengiriman === 'pickup') {
            return response()->json([
                'message' => 'Voucher ini hanya berlaku untuk metode pengiriman Delivery.',
            ], 422);
        }

        if ($voucher->jenis === 'produk_tertentu') {
            $voucherBarangIds = $voucher->produks()->pluck('barang_id')->map(fn ($id) => (int) $id)->toArray();
            $itemBarangIds = array_map(fn ($item) => (int) $item['barang_id'], $items);

            if (!array_intersect($voucherBarangIds, $itemBarangIds)) {
                return response()->json([
                    'message' => 'Voucher ini tidak berlaku untuk produk yang kamu pilih.',
                ], 422);
            }
        }

        $diskon = $voucher->hitungDiskon($items, (float) $ongkir);

        $keterangan = match ($voucher->jenis) {
            'total_produk' => 'Diskon untuk total belanja produk',
            'produk_tertentu' => 'Diskon untuk produk tertentu',
            'ongkir' => 'Diskon untuk biaya pengiriman',
            default => 'Diskon voucher',
        };

        return response()->json([
            'success' => true,
            'data' => [
                'voucher_id' => $voucher->id,
                'kode' => $voucher->kode,
                'nama' => $voucher->nama,
                'jenis' => $voucher->jenis,
                'diskon' => $diskon,
                'keterangan' => $keterangan,
            ],
        ], 200);
    }
}
