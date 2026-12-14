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
        try {
            $metode = strtolower(trim((string) ($request->input('metode') ?? $request->input('metode_pembayaran') ?? '')));

            if ($metode === 'cash') {
                $request->merge([
                    'metode' => 'cash',
                    'metode_pembayaran' => 'cash',
                ]);
            } elseif ($metode === 'cod') {
                $request->merge([
                    'metode' => 'cod',
                    'metode_pembayaran' => 'cod',
                ]);
            } elseif ($metode === 'transfer') {
                $request->merge([
                    'metode' => 'transfer',
                    'metode_pembayaran' => 'transfer',
                ]);
            }

            $metode = strtolower(trim((string) ($request->input('metode') ?? $request->input('metode_pembayaran') ?? '')));

            $rules = [
                'pesanan_id' => ['required', 'exists:pesanans,id'],
                'metode' => ['required', 'in:cod,cash,transfer'],
                'metode_pembayaran' => ['nullable', 'in:cod,cash,transfer'],
                'jumlah' => ['required', 'numeric'],
                'bukti_transfer' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
                'bukti_pembayaran' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            ];

            $request->validate($rules);

            $validated = $request->all();
            $metode = strtolower(trim((string) ($validated['metode'] ?? $validated['metode_pembayaran'] ?? $metode)));
            $validated['metode'] = $metode;

            $pesanan = Pesanan::findOrFail($validated['pesanan_id']);

            if ($pesanan->user_id !== $request->user()->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $existing = Pembayaran::where('pesanan_id', $pesanan->id)->first();
            if ($existing) {
                return response()->json(['message' => 'Pesanan ini sudah memiliki data pembayaran'], 422);
            }

            $paymentProofFile = $request->file('bukti_transfer') ?? $request->file('bukti_pembayaran');
            $buktiPath = null;
            if ($paymentProofFile) {
                $buktiPath = $paymentProofFile->store('bukti_transfer', 'public');
            }

            $pembayaran = Pembayaran::create([
                'pesanan_id' => $validated['pesanan_id'],
                'metode' => strtolower($validated['metode']),
                'status' => $buktiPath ? 'sudah_bayar' : 'belum_bayar',
                'jumlah' => $validated['jumlah'],
                'bukti_transfer' => $buktiPath,
            ]);

            if ($buktiPath) {
                $pesanan->update(['status' => 'diproses']);
                PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => 'diproses',
                    'keterangan' => 'Bukti pembayaran telah diupload, pesanan sedang diproses',
                ]);
            }

            if ($metode === 'cash') {
                $pesanan->metode = 'cash';
                $pesanan->metode_pembayaran = 'cash';
                $pesanan->status = 'diproses';
                $pesanan->metode_pengiriman = 'pickup';
                $pesanan->save();

                PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => 'diproses',
                    'keterangan' => 'Pembayaran cash diterima. Pesanan menunggu disiapkan untuk diambil di toko.',
                ]);
            } elseif ($metode === 'cod') {
                $pesanan->metode = 'cod';
                $pesanan->metode_pembayaran = 'cod';
                $pesanan->status = 'diproses';
                $pesanan->save();

                PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => 'diproses',
                    'keterangan' => 'Pesanan dikonfirmasi pembayaran dan sedang diproses oleh penjual',
                ]);
            } elseif ($metode === 'transfer') {
                $pesanan->metode = 'transfer';
                $pesanan->metode_pembayaran = 'transfer';
                $pesanan->status = 'diproses';
                $pesanan->save();

                PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => 'diproses',
                    'keterangan' => 'Bukti transfer diterima, pesanan sedang diproses',
                ]);
            }

            return response()->json($pembayaran->load('pesanan'), 201);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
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
