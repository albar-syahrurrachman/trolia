<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiPromo;
use App\Models\PromoUserRead;
use Illuminate\Http\Request;

class NotifikasiPromoController extends Controller
{
    /**
     * Ambil notifikasi promo yang relevan untuk role user yang sedang login.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;

        $targets = ['semua'];
        if ($user->hasRole('pelanggan')) {
            $targets[] = 'pelanggan';
        }
        if ($user->hasRole('mitra')) {
            $targets[] = 'mitra';
        }

        // Ambil semua promo yang relevan dan sudah aktif
        $promos = NotifikasiPromo::where('is_active', true)
            ->whereIn('target', $targets)
            ->orderBy('created_at', 'desc')
            ->get();

        // Ambil semua notifikasi_promo_id yang sudah dibaca oleh user ini
        $readIds = PromoUserRead::where('user_id', $userId)->pluck('notifikasi_promo_id')->toArray();

        $result = $promos->map(function ($promo) use ($readIds) {
            return [
                'id' => $promo->id,
                'judul' => $promo->judul,
                'isi' => $promo->isi,
                'gambar' => $promo->gambar ? asset('storage/' . $promo->gambar) : null,
                'target' => $promo->target,
                'is_read' => in_array($promo->id, $readIds),
                'created_at' => $promo->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d\\TH:i:sP'),
            ];
        });

        return response()->json($result);
    }

    /**
     * Tandai notifikasi promo sebagai sudah dibaca untuk user yang sedang login.
     */
    public function markAsRead(Request $request, $id)
    {
        $userId = $request->user()->id;

        PromoUserRead::updateOrCreate(
            ['user_id' => $userId, 'notifikasi_promo_id' => $id],
            ['read_at' => now()]
        );

        return response()->json(['message' => 'Marked as read']);
    }

    /**
     * Tandai semua promo yang relevan untuk user sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;

        $targets = ['semua'];
        if ($user->hasRole('pelanggan')) {
            $targets[] = 'pelanggan';
        }
        if ($user->hasRole('mitra')) {
            $targets[] = 'mitra';
        }

        $promoIds = NotifikasiPromo::whereIn('target', $targets)->pluck('id');

        foreach ($promoIds as $promoId) {
            PromoUserRead::updateOrCreate(
                ['user_id' => $userId, 'notifikasi_promo_id' => $promoId],
                ['read_at' => now()]
            );
        }

        return response()->json(['message' => 'Semua promo ditandai sudah dibaca']);
    }
}
