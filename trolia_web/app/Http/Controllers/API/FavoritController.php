<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Favorit;
use Illuminate\Http\Request;

class FavoritController extends Controller
{
    // GET /favorit — ambil semua favorit milik user
    public function index(Request $request)
    {
        $favorits = Favorit::with('barang.stokBarang')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($favorits);
    }

    // GET /favorit/check/{barangId} — cek apakah sudah difavoritkan
    public function check(Request $request, $barangId)
    {
        $isFavorit = Favorit::where('user_id', $request->user()->id)
            ->where('barang_id', $barangId)
            ->exists();

        return response()->json(['is_favorit' => $isFavorit]);
    }

    // POST /favorit/toggle/{barangId} — toggle favorit
    public function toggle(Request $request, $barangId)
    {
        try {
            $userId = $request->user()->id;

            $favorit = Favorit::where('user_id', $userId)
                ->where('barang_id', $barangId)
                ->first();

            if ($favorit) {
                $favorit->delete();
                return response()->json([
                    'is_favorit' => false,
                    'message' => 'Dihapus dari favorit',
                ]);
            }

            Favorit::create([
                'user_id' => $userId,
                'barang_id' => $barangId,
            ]);

            return response()->json([
                'is_favorit' => true,
                'message' => 'Ditambahkan ke favorit',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'is_favorit' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
