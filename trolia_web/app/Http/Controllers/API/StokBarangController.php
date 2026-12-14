<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\StokBarang;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(StokBarang::with('barang')->get());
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
    public function store(Request $request, StockMovementService $stockMovementService)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $stockMovementService->record(
            (int) $validated['barang_id'],
            'masuk',
            (int) $validated['jumlah'],
            (int) $request->user()->id,
            $validated['keterangan'] ?? 'Penambahan stok melalui aplikasi.',
        );
        $stok = StokBarang::with('barang')
            ->where('barang_id', $validated['barang_id'])
            ->firstOrFail();

        return response()->json($stok, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $stok = StokBarang::with('barang')->findOrFail($id);

        return response()->json($stok);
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
    public function update(Request $request, string $id, StockMovementService $stockMovementService)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $stok = DB::transaction(function () use ($id, $validated, $request, $stockMovementService) {
            Barang::query()
                ->whereKey($validated['barang_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $stok = StokBarang::query()->lockForUpdate()->findOrFail($id);
            if ((int) $validated['barang_id'] !== (int) $stok->barang_id) {
                throw ValidationException::withMessages([
                    'barang_id' => 'Data stok tidak dapat dipindahkan ke produk lain.',
                ]);
            }

            $difference = (int) $validated['jumlah'] - (int) $stok->jumlah;
            if ($difference !== 0) {
                $stockMovementService->record(
                    (int) $stok->barang_id,
                    $difference > 0 ? 'masuk' : 'keluar',
                    abs($difference),
                    (int) $request->user()->id,
                    $validated['keterangan'] ?? 'Penyesuaian stok melalui aplikasi.',
                );
            }

            $stok->refresh();
            $stok->update(['keterangan' => $validated['keterangan'] ?? $stok->keterangan]);

            return $stok;
        });

        return response()->json($stok);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id, StockMovementService $stockMovementService)
    {
        $barangId = StokBarang::query()->whereKey($id)->value('barang_id');
        if ($barangId === null) {
            StokBarang::findOrFail($id);
        }

        DB::transaction(function () use ($id, $barangId, $request, $stockMovementService) {
            Barang::query()->whereKey($barangId)->lockForUpdate()->firstOrFail();
            $stok = StokBarang::query()->lockForUpdate()->findOrFail($id);
            if ((int) $stok->jumlah > 0) {
                $stockMovementService->record(
                    (int) $stok->barang_id,
                    'keluar',
                    (int) $stok->jumlah,
                    (int) $request->user()->id,
                    'Stok dikosongkan melalui aplikasi.',
                );
            }
            $stok->delete();
        });

        return response()->json(['message' => 'Stok barang berhasil dihapus']);
    }
}
