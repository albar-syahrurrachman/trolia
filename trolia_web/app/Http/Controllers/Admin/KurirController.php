<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KurirPengiriman;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class KurirController extends Controller
{
    public function index()
    {
        return view('admin.kurir.index', ['pengirimens' => KurirPengiriman::with(['pesanan', 'kurir'])->get()]);
    }

    public function data()
    {
        $pengirimens = KurirPengiriman::with(['pesanan', 'kurir'])->get();

        $statusLabelMap = [
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'menuju_lokasi' => 'Menuju Lokasi',
            'tiba' => 'Tiba di Lokasi',
            'selesai' => 'Selesai',
        ];

        return response()->json(
            $pengirimens->map(function ($pengiriman) use ($statusLabelMap) {
                return [
                    'id' => $pengiriman->id,
                    'nomor_transaksi' => $pengiriman->pesanan->nomor_transaksi ?? '-',
                    'nama_kurir' => $pengiriman->kurir->name ?? '-',
                    'status' => $pengiriman->status,
                    'status_label' => $statusLabelMap[$pengiriman->status] ?? 'Tidak diketahui',
                    'created_at' => optional($pengiriman->created_at)->format('d M Y, H:i') ?? '-',
                ];
            })
        );
    }

    public function show(KurirPengiriman $kurir)
    {
        $kurir->load(['pesanan', 'kurir']);
        return view('admin.kurir.show', compact('kurir'));
    }

    public function showData(KurirPengiriman $kurir)
    {
        $kurir->load(['pesanan', 'kurir']);

        $statusLabelMap = [
            'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi', 'style' => 'background:#FFF8E1;color:#F57F17;'],
            'diterima' => ['label' => 'Diterima', 'style' => 'background:#E8F5E9;color:#2DB523;'],
            'ditolak' => ['label' => 'Ditolak', 'style' => 'background:#FFEBEE;color:#DC3545;'],
            'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'style' => 'background:#E3F2FD;color:#1565C0;'],
            'tiba' => ['label' => 'Tiba di Lokasi', 'style' => 'background:#D0E8FF;color:#0D47A1;'],
            'selesai' => ['label' => 'Selesai', 'style' => 'background:#E8F5E9;color:#1B5E20;'],
        ];

        $statusLabel = $statusLabelMap[$kurir->status] ?? ['label' => 'Tidak diketahui', 'style' => 'background:#999;color:#fff;'];
        $updatedAt = $kurir->updated_at ? $kurir->updated_at->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') : null;

        return response()->json([
            'id' => $kurir->id,
            'status' => $kurir->status,
            'status_label' => $statusLabel['label'],
            'status_style' => $statusLabel['style'],
            'pesanan_status' => ucfirst($kurir->pesanan->status ?? '-'),
            'catatan' => $kurir->catatan,
            'foto_bukti_url' => $kurir->foto_bukti ? asset('storage/' . $kurir->foto_bukti) : null,
            'updated_at' => $updatedAt,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'pesanan_id' => 'required|exists:pesanans,id',
            'kurir_id' => 'required|exists:users,id',
        ]);

        KurirPengiriman::create($request->only(['pesanan_id', 'kurir_id']));

        NotificationService::createTugasKurirBaru($request->kurir_id, $request->pesanan_id);

        return redirect()->back()->with('success', 'Kurir berhasil ditugaskan');
    }
}
