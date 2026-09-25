<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    private function transformItem($item, $user)
    {
        $barang = $item->barang;
        if (! $barang) {
            return [
                'id' => $item->id,
                'qty' => $item->qty,
                'subtotal' => 0,
                'barang' => null,
            ];
        }

        $harga = $barang->hargaUntukUser($user);

        return [
            'id' => $item->id,
            'qty' => $item->qty,
            'subtotal' => $harga * $item->qty,
            'barang' => array_merge($barang->toArray(), [
                'harga' => $harga,
                'harga_silver' => $barang->harga_silver,
            ]),
        ];
    }

    /// GET /keranjang — ambil semua item keranjang user yang login
    public function index(Request $request)
    {
        $items = Keranjang::with('barang')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json($items->map(fn($item) => $this->transformItem($item, $request->user())));
    }

    /// POST /keranjang — tambah item atau update qty kalau sudah ada
    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'qty'       => ['required', 'integer', 'min:1'],
        ]);

        $item = Keranjang::updateOrCreate(
            [
                'user_id'   => $request->user()->id,
                'barang_id' => $validated['barang_id'],
            ],
            [
                'qty' => $validated['qty'],
            ]
        );

        return response()->json($this->transformItem($item->load('barang'), $request->user()), 201);
    }

    /// PUT /keranjang/{id} — update qty item tertentu
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $item = Keranjang::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $item->update(['qty' => $validated['qty']]);

        return response()->json($this->transformItem($item->load('barang'), $request->user()));
    }

    /// DELETE /keranjang/{id} — hapus 1 item dari keranjang
    public function destroy(Request $request, string $id)
    {
        $item = Keranjang::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $item->delete();

        return response()->json(['message' => 'Item berhasil dihapus dari keranjang']);
    }

    /// DELETE /keranjang — kosongkan semua keranjang user
    public function destroyAll(Request $request)
    {
        Keranjang::where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Keranjang berhasil dikosongkan']);
    }
}