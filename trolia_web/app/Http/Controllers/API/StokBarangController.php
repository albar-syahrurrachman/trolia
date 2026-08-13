<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\StokBarang;
use Illuminate\Http\Request;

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
    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $stok = StokBarang::create($validated);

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
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $stok = StokBarang::findOrFail($id);
        $stok->update($validated);

        return response()->json($stok);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $stok = StokBarang::findOrFail($id);
        $stok->delete();

        return response()->json(['message' => 'Stok barang berhasil dihapus']);
    }
}
