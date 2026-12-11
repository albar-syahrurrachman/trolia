<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BarangController extends Controller
{
    private function transformBarang($barang, $withDetail = false, $user = null)
    {
        $diskonPersen = $barang->diskon_aktif ? $barang->diskon_persen : null;
        $hargaDiskonUntukUser = $barang->hargaDiskonUntukUser($user);

        $stok = $barang->stokBarang;

        $data = [
            'id' => $barang->id,
            'kategori_barang_id' => $barang->kategori_barang_id,
            'nama' => $barang->nama,
            'deskripsi' => $barang->deskripsi,
            'harga' => $barang->hargaUntukUser($user),
            'harga_dasar' => (float) $barang->harga,
            'harga_diskon' => $hargaDiskonUntukUser,
            'diskon_aktif' => (bool) $barang->diskon_aktif,
            'diskon_persen' => $diskonPersen,
            'satuan' => $barang->satuan,
            'foto' => $barang->foto ? asset('storage/' . $barang->foto) : null,
            'is_aktif' => $barang->is_aktif,
            'kategori' => $barang->kategori,
            'created_at' => $barang->created_at,
            'updated_at' => $barang->updated_at,
            'stok' => $stok ? $stok->jumlah : 0,
            'jumlah_terjual' => (int) ($barang->jumlah_terjual ?? 0),
        ];

        if ($withDetail) {
            // Info produk
            $data['merek'] = $barang->merek;
            $data['berat'] = $barang->berat;

            // Galeri foto
            $data['fotos'] = $barang->fotos->map(fn($f) => [
                'id' => $f->id,
                'url' => asset('storage/' . $f->foto),
                'urutan' => $f->urutan,
            ]);

            // Rating & ulasan
            $data['rating'] = round($barang->ulasans->avg('rating') ?? 0, 1);
            $data['jumlah_ulasan'] = $barang->ulasans->count();
            $data['jumlah_terjual'] = (int) \App\Models\DetailPesanan::where('barang_id', $barang->id)
                ->whereHas('pesanan', fn($q) => $q->whereNotIn('status', ['dibatalkan', 'pending']))
                ->sum('jumlah');
        }

        return $data;
    }

    public function index(Request $request)
    {
        $barangs = Barang::with(['kategori', 'stokBarang'])
            ->addSelect([
                'jumlah_terjual' => \App\Models\DetailPesanan::query()
                    ->selectRaw('COALESCE(SUM(detail_pesanans.jumlah), 0)')
                    ->whereColumn('detail_pesanans.barang_id', 'barangs.id')
                    ->whereHas(
                        'pesanan',
                        fn($query) => $query->whereNotIn('status', ['dibatalkan', 'pending'])
                    ),
            ])
            ->where('is_aktif', true)
            ->get();

        return response()->json($barangs->map(fn($barang) => $this->transformBarang($barang, false, $request->user())));
    }

    public function create() {}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori_barang_id' => ['required', 'exists:kategori_barangs,id'],
            'nama' => ['required', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric'],
            'harga_silver' => ['nullable', 'numeric'],
            'harga_gold' => ['nullable', 'numeric'],
            'satuan' => ['required', 'string'],
            'merek' => ['nullable', 'string'],
            'berat' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'fotos.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('foto')) {
            Storage::disk('public')->makeDirectory('barang', 0755, true);
            $file = $request->file('foto');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('barang', $filename, 'public');
            $validated['foto'] = $path;
        }

        $barang = Barang::create($validated);

        // Handle galeri foto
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

        return response()->json($this->transformBarang($barang->load(['kategori', 'fotos', 'ulasans']), true, $request->user()), 201);
    }

    public function show(Request $request, string $id)
    {
        $barang = Barang::with(['kategori', 'fotos', 'ulasans', 'stokBarang'])->where('is_aktif', true)->findOrFail($id);
        return response()->json($this->transformBarang($barang, true, $request->user()));
    }

    public function edit(string $id) {}

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'kategori_barang_id' => ['required', 'exists:kategori_barangs,id'],
            'nama' => ['required', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric'],
            'harga_silver' => ['nullable', 'numeric'],
            'harga_gold' => ['nullable', 'numeric'],
            'satuan' => ['required', 'string'],
            'merek' => ['nullable', 'string'],
            'berat' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'fotos.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $barang = Barang::findOrFail($id);

        if ($request->hasFile('foto')) {
            Storage::disk('public')->makeDirectory('barang', 0755, true);
            if ($barang->foto && Storage::disk('public')->exists($barang->foto)) {
                Storage::disk('public')->delete($barang->foto);
            }
            $file = $request->file('foto');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('barang', $filename, 'public');
            $validated['foto'] = $path;
        }

        $barang->update($validated);

        // Handle galeri foto baru (append, tidak replace)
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

        return response()->json($this->transformBarang($barang->load(['kategori', 'fotos', 'ulasans']), true, $request->user()));
    }

    public function destroy(string $id)
    {
        $barang = Barang::with('fotos')->findOrFail($id);

        if ($barang->foto && Storage::disk('public')->exists($barang->foto)) {
            Storage::disk('public')->delete($barang->foto);
        }

        foreach ($barang->fotos as $foto) {
            if (Storage::disk('public')->exists($foto->foto)) {
                Storage::disk('public')->delete($foto->foto);
            }
        }

        $barang->delete();

        return response()->json(['message' => 'Barang berhasil dihapus']);
    }

    public function promo(Request $request)
    {
        $barangs = Barang::with(['kategori', 'stokBarang'])
            ->where('diskon_aktif', true)
            ->whereNotNull('diskon_persen')
            ->where('is_aktif', true)
            ->get();

        return response()->json($barangs->map(fn($barang) => $this->transformBarang($barang, false, $request->user())));
    }
}