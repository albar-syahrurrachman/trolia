<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\KurirPengiriman;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class KurirPengirimanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $pengirimans = KurirPengiriman::query()
            ->where('kurir_id', $request->user()->id)
            ->get();

        $pengirimans->each(function ($pengiriman) {
            $pengiriman->setRelation('pesanan', Pesanan::find($pengiriman->pesanan_id));
        });

        return response()->json($pengirimans);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pesanan_id' => ['required', 'exists:pesanans,id'],
            'kurir_id' => ['required', 'exists:users,id'],
        ]);

        $pengiriman = KurirPengiriman::create([
            'pesanan_id' => $validated['pesanan_id'],
            'kurir_id' => $validated['kurir_id'],
        ]);

        NotificationService::createTugasKurirBaru($validated['kurir_id'], $validated['pesanan_id']);

        return response()->json($pengiriman, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $pengiriman = KurirPengiriman::query()
            ->where('kurir_id', $request->user()->id)
            ->with([
                'pesanan.user:id,name',
                'pesanan.pembayaran',
                'pesanan.detailPesanan.barang',
                'kurir',
            ])
            ->findOrFail($id);

        $pesanan = $pengiriman->pesanan;
        $pesananArray = $pesanan ? $pesanan->toArray() : null;
        if ($pesananArray !== null) {
            $namaPembeli = $pesanan->user?->name;
            $pesananArray['nama_pembeli'] =
                is_string($namaPembeli) && trim($namaPembeli) !== ''
                    ? $namaPembeli
                    : $pesanan->nama_pembeli_manual;
            unset($pesananArray['user']);
            $pesananArray['metode_pembayaran'] = $pesanan->pembayaran?->metode ?? null;
        }

        $data = $pengiriman->toArray();
        $data['pesanan'] = $pesananArray;

        return response()->json($data);
    }

    /**
     * Get KurirPengiriman by pesanan_id for the current courier.
     */
    public function getByPesananId(Request $request, $pesananId)
    {
        $pengiriman = KurirPengiriman::query()
            ->where('pesanan_id', $pesananId)
            ->where('kurir_id', $request->user()->id)
            ->first();

        if (!$pengiriman) {
            return response()->json(
                ['message' => 'Pengiriman tidak ditemukan untuk pesanan ini'],
                404
            );
        }

        $pengiriman->load([
            'pesanan.user:id,name',
            'pesanan.pembayaran',
            'pesanan.detailPesanan.barang',
            'kurir',
        ]);

        $pesanan = $pengiriman->pesanan;
        $pesananArray = $pesanan ? $pesanan->toArray() : null;
        if ($pesananArray !== null) {
            $namaPembeli = $pesanan->user?->name;
            $pesananArray['nama_pembeli'] =
                is_string($namaPembeli) && trim($namaPembeli) !== ''
                    ? $namaPembeli
                    : $pesanan->nama_pembeli_manual;
            unset($pesananArray['user']);
            $pesananArray['metode_pembayaran'] = $pesanan->pembayaran?->metode ?? null;
        }

        $data = $pengiriman->toArray();
        $data['pesanan'] = $pesananArray;

        return response()->json($data);
    }

    /**
     * Respond to a courier assignment.
     */
    public function respond(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diterima,ditolak'],
        ]);

        $pengiriman = KurirPengiriman::findOrFail($id);

        if ($pengiriman->kurir_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($pengiriman->status !== 'menunggu_konfirmasi') {
            return response()->json(['message' => 'Pengiriman ini sudah direspon sebelumnya'], 409);
        }

        $pengiriman->status = $validated['status'];
        $pengiriman->save();

        $namaKurir = $request->user()->name;

        if ($validated['status'] === 'diterima') {
            NotificationService::createKurirMenerimaTugas($pengiriman->pesanan_id, $namaKurir);
        } else {
            NotificationService::createKurirMenolakTugas($pengiriman->pesanan_id, $namaKurir);
        }

        return response()->json($pengiriman);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menuju_lokasi,tiba,selesai'],
            'catatan' => ['nullable', 'string'],
            'foto_bukti' => ['nullable', 'image', 'max:5120'],
        ]);

        $pengiriman = KurirPengiriman::findOrFail($id);

        if ($pengiriman->kurir_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $pengiriman->status = $validated['status'];
        $pengiriman->catatan = $validated['catatan'] ?? null;

        if ($request->hasFile('foto_bukti')) {
            $fotoBuktiPath = $request->file('foto_bukti')->store('bukti-pengiriman', 'public');
            $pengiriman->foto_bukti = $fotoBuktiPath;
        }

        $pengiriman->save();

        // Sinkronkan otomatis status pesanan berdasarkan status pengiriman kurir
        $pesanan = Pesanan::find($pengiriman->pesanan_id);
        if ($pesanan) {
            $statusPesananBaru = null;

            if ($validated['status'] === 'menuju_lokasi' && $pesanan->status !== 'dikirim' && $pesanan->status !== 'selesai') {
                $statusPesananBaru = 'dikirim';
            } elseif ($validated['status'] === 'tiba' && $pesanan->status !== 'tiba' && $pesanan->status !== 'selesai') {
                $statusPesananBaru = 'tiba';
            } elseif ($validated['status'] === 'selesai' && $pesanan->status !== 'selesai') {
                $statusPesananBaru = 'selesai';
            }

            if ($statusPesananBaru !== null) {
                $pesanan->status = $statusPesananBaru;
                $pesanan->save();

                $keteranganMap = [
                    'dikirim' => 'Pesanan sedang dalam perjalanan ke alamat kamu',
                    'tiba'     => 'Kurir telah tiba di lokasi tujuan',
                    'selesai' => 'Pesanan telah diterima. Terima kasih sudah berbelanja!',
                ];

                \App\Models\PesananTracking::create([
                    'pesanan_id' => $pesanan->id,
                    'status' => $statusPesananBaru,
                    'keterangan' => $keteranganMap[$statusPesananBaru] ?? 'Status diperbarui',
                ]);

                \App\Services\NotificationService::notifPelangganStatusPesanan(
                    $pesanan->user_id,
                    $pesanan->id,
                    $statusPesananBaru
                );

                // Kirim notifikasi ke semua admin untuk update status pengiriman
                \App\Services\NotificationService::notifAdminStatusPengiriman(
                    $pesanan->id,
                    $statusPesananBaru
                );
            }

            // Jika pengiriman selesai dan metode pembayaran COD, otomatis tandai sudah bayar
            if ($validated['status'] === 'selesai' && $pesanan) {
                $pembayaran = \App\Models\Pembayaran::where('pesanan_id', $pesanan->id)->first();
                if ($pembayaran && $pembayaran->metode === 'cash' && $pembayaran->status !== 'sudah_bayar') {
                    $pembayaran->status = 'sudah_bayar';
                    $pembayaran->save();
                }
            }
        }

        return response()->json($pengiriman);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
