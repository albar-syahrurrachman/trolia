<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        $vouchers = Voucher::orderBy('created_at', 'desc')->get();
        return view('admin.voucher.index', compact('vouchers'));
    }

    public function create()
    {
        $barangs = Barang::where('is_aktif', true)->get();
        return view('admin.voucher.create', compact('barangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode' => ['required', 'string', 'max:255', 'unique:vouchers,kode', 'regex:/^[A-Z0-9]+$/'],
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'jenis' => 'required|in:produk_tertentu,total_produk,ongkir',
            'tipe_nilai' => 'required|in:persen,nominal',
            'nilai' => ['required', 'numeric', 'min:0', function ($attribute, $value, $fail) use ($request) {
                if ($request->input('tipe_nilai') === 'persen' && $value > 100) {
                    $fail('Nilai untuk tipe persen tidak boleh lebih dari 100.');
                }
            }],
            'maksimal_potongan' => 'nullable|numeric|min:0',
            'minimal_belanja' => 'nullable|numeric|min:0',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_berakhir' => 'nullable|date|after_or_equal:tanggal_mulai',
            'limit_per_user' => 'required|integer|min:1',
            'is_aktif' => 'nullable',
            'produk_ids' => 'required_if:jenis,produk_tertentu|array',
            'produk_ids.*' => 'integer|exists:barangs,id',
        ]);

        $data = $request->only([
            'kode',
            'nama',
            'deskripsi',
            'jenis',
            'tipe_nilai',
            'nilai',
            'maksimal_potongan',
            'minimal_belanja',
            'tanggal_mulai',
            'tanggal_berakhir',
            'limit_per_user',
        ]);
        $data['is_aktif'] = $request->has('is_aktif') ? 1 : 0;

        $voucher = Voucher::create($data);

        if ($voucher->jenis === 'produk_tertentu') {
            $voucher->produks()->sync($request->input('produk_ids', []));
        }

        return redirect()->route('admin.voucher.index')->with('success', 'Voucher berhasil ditambahkan!');
    }

    public function edit(Voucher $voucher)
    {
        $barangs = Barang::where('is_aktif', true)->get();
        $selectedProdukIds = $voucher->produks()->pluck('barang_id')->toArray();
        return view('admin.voucher.edit', compact('voucher', 'barangs', 'selectedProdukIds'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $request->validate([
            'kode' => ['required', 'string', 'max:255', 'regex:/^[A-Z0-9]+$/', 'unique:vouchers,kode,' . $voucher->id],
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'jenis' => 'required|in:produk_tertentu,total_produk,ongkir',
            'tipe_nilai' => 'required|in:persen,nominal',
            'nilai' => ['required', 'numeric', 'min:0', function ($attribute, $value, $fail) use ($request) {
                if ($request->input('tipe_nilai') === 'persen' && $value > 100) {
                    $fail('Nilai untuk tipe persen tidak boleh lebih dari 100.');
                }
            }],
            'maksimal_potongan' => 'nullable|numeric|min:0',
            'minimal_belanja' => 'nullable|numeric|min:0',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_berakhir' => 'nullable|date|after_or_equal:tanggal_mulai',
            'limit_per_user' => 'required|integer|min:1',
            'is_aktif' => 'nullable',
            'produk_ids' => 'required_if:jenis,produk_tertentu|array',
            'produk_ids.*' => 'integer|exists:barangs,id',
        ]);

        $data = $request->only([
            'kode',
            'nama',
            'deskripsi',
            'jenis',
            'tipe_nilai',
            'nilai',
            'maksimal_potongan',
            'minimal_belanja',
            'tanggal_mulai',
            'tanggal_berakhir',
            'limit_per_user',
        ]);
        $data['is_aktif'] = $request->has('is_aktif') ? 1 : 0;

        $voucher->update($data);

        if ($voucher->jenis === 'produk_tertentu') {
            $voucher->produks()->sync($request->input('produk_ids', []));
        } else {
            $voucher->produks()->detach();
        }

        return redirect()->route('admin.voucher.index')->with('success', 'Voucher berhasil diupdate!');
    }

    public function destroy(Voucher $voucher)
    {
        $voucher->delete();
        return redirect()->route('admin.voucher.index')->with('success', 'Voucher berhasil dihapus!');
    }
}
