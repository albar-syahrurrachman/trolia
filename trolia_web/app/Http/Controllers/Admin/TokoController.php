<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Toko;
use Illuminate\Http\Request;

class TokoController extends Controller
{
    public function update(Request $request, Toko $toko)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string',
            'telepon' => 'nullable|string|max:50',
            'jam_buka' => 'required|date_format:H:i',
            'jam_tutup' => 'required|date_format:H:i|after:jam_buka',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_aktif' => 'nullable',
        ]);

        $toko->update([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'jam_buka' => $request->jam_buka,
            'jam_tutup' => $request->jam_tutup,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'is_aktif' => $request->has('is_aktif') ? 1 : 0,
        ]);

        return redirect()->route('admin.setting')->with('success', 'Pengaturan toko berhasil diperbarui!');
    }
}
