<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\KategoriBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KategoriBarangController extends Controller
{
    public function index()
    {
        $kategoris = KategoriBarang::all()->map(function ($k) {
            return [
                'id'        => $k->id,
                'nama'      => $k->nama,
                'gambar'    => $k->gambar_url,
            ];
        });
        return response()->json($kategoris);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'      => ['required', 'string'],
            'gambar'    => ['nullable', 'image', 'max:10240'],
        ]);

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')->store('kategori', 'public');
        }

        $kategori = KategoriBarang::create($validated);

        return response()->json([
            'id'        => $kategori->id,
            'nama'      => $kategori->nama,
            'gambar'    => $kategori->gambar_url,
        ], 201);
    }

    public function show(string $id)
    {
        $k = KategoriBarang::findOrFail($id);
        return response()->json([
            'id'        => $k->id,
            'nama'      => $k->nama,
            'gambar'    => $k->gambar_url,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $kategori = KategoriBarang::findOrFail($id);

        $validated = $request->validate([
            'nama'      => ['required', 'string'],
            'gambar'    => ['nullable', 'image', 'max:10240'],
        ]);

        if ($request->hasFile('gambar')) {
            if ($kategori->gambar) {
                Storage::disk('public')->delete($kategori->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('kategori', 'public');
        }

        $kategori->update($validated);

        return response()->json([
            'id'        => $kategori->id,
            'nama'      => $kategori->nama,
            'gambar'    => $kategori->gambar_url,
        ]);
    }

    public function destroy(string $id)
    {
        $kategori = KategoriBarang::findOrFail($id);
        if ($kategori->gambar) {
            Storage::disk('public')->delete($kategori->gambar);
        }
        $kategori->delete();
        return response()->json(['message' => 'Kategori berhasil dihapus']);
    }
}