<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\RiwayatStok;
use App\Services\StockMovementService;
use Illuminate\Http\Request;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $tipe = $request->query('tipe');
        if (!in_array($tipe, ['masuk', 'keluar'], true)) {
            $tipe = null;
        }
        $tab = $request->query('tab') === 'riwayat'
            || ($request->query('tab') === null && $tipe !== null)
            ? 'riwayat'
            : 'stok';
        $tanggalSampaiRules = ['nullable', 'date_format:Y-m-d'];
        if ($request->filled('tanggal_dari')) {
            $tanggalSampaiRules[] = 'after_or_equal:tanggal_dari';
        }

        $filters = $request->validate([
            'barang_id' => ['nullable', 'integer', 'exists:barangs,id'],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => $tanggalSampaiRules,
        ]);

        $barangs = Barang::with(['kategori', 'stokBarang'])
            ->orderBy('nama')
            ->get();
        $kategoriBarangs = KategoriBarang::orderBy('nama')->get();

        $riwayats = RiwayatStok::with(['barang.kategori', 'user'])
            ->when($tipe, fn ($query) => $query->where('tipe', $tipe))
            ->when($filters['barang_id'] ?? null, fn ($query, $barangId) => $query->where('barang_id', $barangId))
            ->when($filters['tanggal_dari'] ?? null, fn ($query, $tanggal) => $query->whereDate('created_at', '>=', $tanggal))
            ->when($filters['tanggal_sampai'] ?? null, fn ($query, $tanggal) => $query->whereDate('created_at', '<=', $tanggal))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.stok.index', compact('barangs', 'kategoriBarangs', 'riwayats', 'tab', 'tipe', 'filters'));
    }

    public function store(Request $request, StockMovementService $stockMovementService)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'tipe' => ['required', 'in:masuk,keluar'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['required', 'string', 'max:500'],
        ], [
            'keterangan.required' => 'Keterangan pergerakan stok wajib diisi.',
        ]);

        $stockMovementService->record(
            (int) $validated['barang_id'],
            $validated['tipe'],
            (int) $validated['jumlah'],
            $request->user()->id,
            $validated['keterangan'],
        );

        return redirect()
            ->route('admin.stok.index', ['tab' => 'stok'])
            ->with('success', 'Pergerakan stok berhasil dicatat.');
    }
}
