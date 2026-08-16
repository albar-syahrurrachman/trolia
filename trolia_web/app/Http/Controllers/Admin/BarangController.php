<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangFoto;
use App\Models\KategoriBarang;
use App\Models\StokBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::with(['kategori', 'stokBarang'])->get();
        return view('admin.barang.index', compact('barangs'));
    }

    public function data()
    {
        $barangs = Barang::with(['kategori', 'stokBarang'])->get();

        return response()->json(
            $barangs->map(function ($barang) {
                return [
                    'id' => $barang->id,
                    'nama' => $barang->nama,
                    'foto' => $barang->foto ? asset('storage/' . $barang->foto) : null,
                    'kategori_nama' => $barang->kategori->nama ?? '-',
                    'harga' => $barang->harga,
                    'harga_mitra' => $barang->harga_mitra,
                    'harga_karyawan' => $barang->harga_karyawan,
                    'satuan' => $barang->satuan,
                    'stok' => $barang->stokBarang->jumlah ?? 0,
                    'is_aktif' => (bool) $barang->is_aktif,
                ];
            })
        );
    }

    public function create()
    {
        $kategoris = KategoriBarang::all();
        return view('admin.barang.create', compact('kategoris'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kategori_barang_id' => 'required|exists:kategori_barangs,id',
            'nama' => 'required|string|max:255',
            'harga' => 'required|numeric',
            'harga_mitra' => 'required|numeric|min:0.01',
            'harga_karyawan' => 'nullable|numeric|min:0',
            'diskon_persen' => 'nullable|integer|min:1|max:99',
            'diskon_aktif' => 'nullable',
            'satuan' => 'required|string|max:100',
            'merek' => 'required|string|max:255',
            'berat' => 'required|string|max:100',
            'stok' => 'required|numeric|min:0',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fotos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'is_aktif' => 'nullable',
        ]);

        DB::transaction(function () use ($request) {
            $data = $request->only([
                'kategori_barang_id', 'nama', 'harga', 'harga_mitra', 'harga_karyawan', 'diskon_persen',
                'satuan', 'deskripsi', 'is_aktif', 'merek', 'berat'
            ]);
            $data['harga_karyawan'] = $request->filled('harga_karyawan') ? (float) $request->input('harga_karyawan') : null;
            $data['diskon_aktif'] = $request->has('diskon_aktif') ? 1 : 0;
            $data['is_aktif'] = $request->has('is_aktif') ? 1 : 0;

            // Handle foto thumbnail
            if ($request->hasFile('foto')) {
                Storage::disk('public')->makeDirectory('barang', 0755, true);
                $file = $request->file('foto');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('barang', $filename, 'public');
                $data['foto'] = $path;
            }

            $barang = Barang::create($data);

            // Handle foto galeri
            if ($request->hasFile('fotos')) {
                Storage::disk('public')->makeDirectory('barang/galeri', 0755, true);
                foreach ($request->file('fotos') as $i => $file) {
                    $filename = time() . '_' . $i . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('barang/galeri', $filename, 'public');
                    BarangFoto::create([
                        'barang_id' => $barang->id,
                        'foto' => $path,
                        'urutan' => $i,
                    ]);
                }
            }

            // Create stock record
            StokBarang::create([
                'barang_id' => $barang->id,
                'jumlah' => (int) $request->input('stok'),
                'keterangan' => 'Stok awal'
            ]);
        });

        return redirect('/admin/barang')->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit(Barang $barang)
    {
        $barang->load('fotos');
        $kategoris = KategoriBarang::all();
        $stok = StokBarang::where('barang_id', $barang->id)->first();
        return view('admin.barang.edit', compact('barang', 'kategoris', 'stok'));
    }

    public function update(Request $request, Barang $barang)
    {
        $request->validate([
            'kategori_barang_id' => 'required|exists:kategori_barangs,id',
            'nama' => 'required|string|max:255',
            'harga' => 'required|numeric',
            'harga_mitra' => 'required|numeric|min:0.01',
            'harga_karyawan' => 'nullable|numeric|min:0',
            'diskon_persen' => 'nullable|integer|min:1|max:99',
            'diskon_aktif' => 'nullable',
            'satuan' => 'required|string|max:100',
            'merek' => 'required|string|max:255',
            'berat' => 'required|string|max:100',
            'stok' => 'required|numeric|min:0',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fotos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'is_aktif' => 'nullable',
        ]);

        DB::transaction(function () use ($request, $barang) {
            $data = $request->only([
                'kategori_barang_id', 'nama', 'harga', 'harga_mitra', 'harga_karyawan', 'diskon_persen',
                'satuan', 'deskripsi', 'is_aktif', 'merek', 'berat'
            ]);
            $data['harga_karyawan'] = $request->filled('harga_karyawan') ? (float) $request->input('harga_karyawan') : null;
            $data['diskon_aktif'] = $request->has('diskon_aktif') ? 1 : 0;
            $data['is_aktif'] = $request->has('is_aktif') ? 1 : 0;

            // Handle foto thumbnail
            if ($request->hasFile('foto')) {
                Storage::disk('public')->makeDirectory('barang', 0755, true);
                if ($barang->foto && Storage::disk('public')->exists($barang->foto)) {
                    Storage::disk('public')->delete($barang->foto);
                }
                $file = $request->file('foto');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('barang', $filename, 'public');
                $data['foto'] = $path;
            }

            $barang->update($data);

            // Handle foto galeri baru (append)
            if ($request->hasFile('fotos')) {
                Storage::disk('public')->makeDirectory('barang/galeri', 0755, true);
                $lastUrutan = $barang->fotos()->max('urutan') ?? -1;
                foreach ($request->file('fotos') as $i => $file) {
                    $filename = time() . '_' . $i . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('barang/galeri', $filename, 'public');
                    BarangFoto::create([
                        'barang_id' => $barang->id,
                        'foto' => $path,
                        'urutan' => $lastUrutan + $i + 1,
                    ]);
                }
            }

            // Update stock
            StokBarang::updateOrCreate(
                ['barang_id' => $barang->id],
                ['jumlah' => (int) $request->input('stok')]
            );
        });

        return redirect('/admin/barang')->with('success', 'Produk berhasil diupdate!');
    }

    public function destroy(Barang $barang)
    {
        // Hapus foto thumbnail
        if ($barang->foto && Storage::disk('public')->exists($barang->foto)) {
            Storage::disk('public')->delete($barang->foto);
        }

        // Hapus foto galeri
        foreach ($barang->fotos as $foto) {
            if (Storage::disk('public')->exists($foto->foto)) {
                Storage::disk('public')->delete($foto->foto);
            }
        }

        $barang->delete();
        return redirect('/admin/barang')->with('success', 'Produk berhasil dihapus!');
    }

    // Hapus satu foto galeri
    public function hapusFoto(Barang $barang, BarangFoto $foto)
    {
        if ($foto->barang_id !== $barang->id) {
            abort(403);
        }

        if (Storage::disk('public')->exists($foto->foto)) {
            Storage::disk('public')->delete($foto->foto);
        }

        $foto->delete();
        return redirect()->back()->with('success', 'Foto galeri berhasil dihapus!');
    }
}