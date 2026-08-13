<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananTracking;
use App\Models\RekeningTujuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    public function index()
    {
        $pembayarans = Pembayaran::with('pesanan')->get();
        return response()->json($pembayarans);
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pesanan_id' => ['required', 'exists:pesanans,id'],
            'metode' => ['required', 'in:cash,transfer'],
            'jumlah' => ['required', 'numeric'],
            'bukti_transfer' => ['required_if:metode,transfer', 'nullable', 'image', 'max:2048'],
        ]);

        $pesanan = Pesanan::findOrFail($validated['pesanan_id']);

        if ($pesanan->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $existing = Pembayaran::where('pesanan_id', $pesanan->id)->first();
        if ($existing) {
            return response()->json(['message' => 'Pesanan ini sudah memiliki data pembayaran'], 422);
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiPath = $request->file('bukti_transfer')->store('bukti_transfer', 'public');
        }

        $pembayaran = Pembayaran::create([
            'pesanan_id' => $validated['pesanan_id'],
            'metode' => $validated['metode'],
            'status' => $buktiPath ? 'sudah_bayar' : 'belum_bayar',
            'jumlah' => $validated['jumlah'],
            'bukti_transfer' => $buktiPath,
        ]);

        if ($buktiPath) {
            $pesanan->update(['status' => 'diproses']);
            PesananTracking::create([
                'pesanan_id' => $pesanan->id,
                'status' => 'diproses',
                'keterangan' => 'Bukti transfer telah diupload, pesanan sedang diproses',
            ]);
        }

        if ($validated['metode'] === 'cash') {
            $pesanan->status = 'diproses';
            $pesanan->save();

            PesananTracking::create([
                'pesanan_id' => $pesanan->id,
                'status' => 'diproses',
                'keterangan' => 'Pesanan dikonfirmasi COD dan sedang diproses oleh penjual',
            ]);
        }

        return response()->json($pembayaran->load('pesanan'), 201);
    }

    public function show(string $id)
    {
        $pembayaran = Pembayaran::with('pesanan')->findOrFail($id);
        return response()->json($pembayaran);
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:belum_bayar,sudah_bayar'],
            'catatan_admin' => ['nullable', 'string'],
        ]);

        $pembayaran = Pembayaran::findOrFail($id);
        $pembayaran->status = $validated['status'];
        if (isset($validated['catatan_admin'])) {
            $pembayaran->catatan_admin = $validated['catatan_admin'];
        }
        $pembayaran->save();

        if ($validated['status'] === 'sudah_bayar') {
            $pesanan = $pembayaran->pesanan;
            if ($pesanan && $pesanan->status === 'pending') {
                $pesanan->status = 'diproses';
                $pesanan->save();

                PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => 'diproses',
                    'keterangan' => 'Pembayaran transfer telah diverifikasi, pesanan sedang diproses',
                ]);

                \App\Services\NotificationService::notifPelangganPembayaranDiverifikasi(
                    $pesanan->user_id,
                    $pesanan->id
                );
            }
        }

        return response()->json($pembayaran->load('pesanan'));
    }

    public function destroy(string $id)
    {
        //
    }

    public function rekeningTujuan()
    {
        $rekenings = RekeningTujuan::where('aktif', true)->get();
        return response()->json($rekenings);
    }
}
