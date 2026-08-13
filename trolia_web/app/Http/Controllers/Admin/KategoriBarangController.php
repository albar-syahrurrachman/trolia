<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KategoriBarangController extends Controller
{
    public function index()
    {
        return view('admin.kategori.index', ['kategoris' => KategoriBarang::all()]);
    }

    public function data()
    {
        $kategoris = KategoriBarang::all();

        return response()->json(
            $kategoris->map(function ($kategori) {
                return [
                    'id' => $kategori->id,
                    'nama' => $kategori->nama,
                    'created_at' => $kategori->created_at->format('d M Y, H:i'),
                    'gambar_url' => $kategori->gambar_url,
                ];
            })
        );
    }

    public function create()
    {
        return view('admin.kategori.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'      => 'required|string|max:255',
            'gambar'    => 'nullable|image|max:10240',
        ]);

        $data = $request->only('nama');

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('kategori', 'public');
        }

        KategoriBarang::create($data);

        return redirect('/admin/kategori');
    }

    public function edit(KategoriBarang $kategori)
    {
        return view('admin.kategori.edit', ['kategori' => $kategori]);
    }

    public function update(Request $request, KategoriBarang $kategori)
    {
        $request->validate([
            'nama'      => 'required|string|max:255',
            'gambar'    => 'nullable|image|max:10240',
        ]);

        $data = $request->only('nama');

        if ($request->hasFile('gambar')) {
            if ($kategori->gambar) {
                Storage::disk('public')->delete($kategori->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('kategori', 'public');
        }

        $kategori->update($data);

        return redirect('/admin/kategori');
    }

    public function destroy(KategoriBarang $kategori)
    {
        if ($kategori->gambar) {
            Storage::disk('public')->delete($kategori->gambar);
        }
        $kategori->delete();

        return redirect('/admin/kategori');
    }
}