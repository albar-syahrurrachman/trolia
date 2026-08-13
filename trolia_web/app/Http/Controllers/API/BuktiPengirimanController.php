<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\BuktiPengiriman;
use Illuminate\Http\Request;

class BuktiPengirimanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
            'kurir_pengiriman_id' => ['required', 'exists:kurir_pengirimen,id'],
            'foto' => ['required', 'string'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $bukti = (new BuktiPengiriman())->setTable('bukti_pengirimen');
        $bukti->kurir_pengiriman_id = $validated['kurir_pengiriman_id'];
        $bukti->foto = $validated['foto'];
        $bukti->keterangan = $validated['keterangan'] ?? null;
        $bukti->save();

        return response()->json($bukti, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $bukti = (new BuktiPengiriman())->setTable('bukti_pengirimen')->findOrFail($id);
        $kurirPengiriman = \Illuminate\Support\Facades\DB::table('kurir_pengirimen')->find($bukti->kurir_pengiriman_id);
        $bukti->setRelation('kurir_pengiriman', $kurirPengiriman);

        return response()->json($bukti);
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
