<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\RiwayatStok;
use App\Services\StockMovementService;
use Illuminate\Http\Request;

class RiwayatStokController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $riwayats = RiwayatStok::with(['barang', 'user'])->get();

        return response()->json($riwayats);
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
            'tipe' => ['required', 'in:masuk,keluar'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $riwayat = $stockMovementService->record(
            (int) $validated['barang_id'],
            $validated['tipe'],
            (int) $validated['jumlah'],
            (int) $request->user()->id,
            $validated['keterangan'] ?? null,
        );

        return response()->json($riwayat, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
