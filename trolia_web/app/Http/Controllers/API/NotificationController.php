<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Ambil semua notifikasi milik user yang sedang login.
     * Filter notifikasi berdasarkan role user (Kurir atau Pelanggan).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;

        // Tentukan tipe notifikasi yang diizinkan berdasarkan role
        $isKurir = $user->hasRole('kurir');
        $allowedTypes = $isKurir
            ? ['tugas_pengiriman_baru', 'info_admin']
            : ['status_pesanan', 'pembayaran_diverifikasi', 'info_admin'];

        $notifications = Notification::where('user_id', $userId)
            ->whereIn('type', $allowedTypes)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($n) {
                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'related_id' => $n->related_id,
                    'related_type' => $n->related_type,
                    'is_read' => (bool) $n->is_read,
                    'created_at' => $n->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d\\TH:i:sP'),
                ];
            });

        return response()->json($notifications);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markRead(Request $request, string $id)
    {
        $notification = Notification::findOrFail($id);

        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->update(['is_read' => true]);

        return response()->json($notification);
    }

    public function latestUpdate(Request $request)
    {
        $userId = $request->user()->id;
        $latest = Notification::where('user_id', $userId)
            ->where('type', 'info_admin')
            ->where('kategori_info', 'update_aplikasi')
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $latest) {
            return response()->json(['has_update' => false]);
        }

        return response()->json([
            'has_update' => true,
            'title' => $latest->title,
            'message' => $latest->message,
            'versi_aplikasi' => $latest->versi_aplikasi,
            'link_download' => $latest->link_download,
            'created_at' => $latest->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP'),
        ]);
    }

    public function publicLatestUpdate()
    {
        $latest = Notification::where('type', 'info_admin')
            ->where('kategori_info', 'update_aplikasi')
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $latest) {
            return response()->json(['has_update' => false]);
        }

        return response()->json([
            'has_update' => true,
            'title' => $latest->title,
            'message' => $latest->message,
            'versi_aplikasi' => $latest->versi_aplikasi,
            'link_download' => $latest->link_download,
            'created_at' => $latest->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i:sP'),
        ]);
    }

    /**
     * Tandai semua notifikasi user yang sedang login sebagai sudah dibaca.
     * Filter berdasarkan role user (Kurir atau Pelanggan).
     */
    public function markAllRead(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;

        // Tentukan tipe notifikasi yang diizinkan berdasarkan role
        $isKurir = $user->hasRole('kurir');
        $allowedTypes = $isKurir
            ? ['tugas_pengiriman_baru', 'info_admin']
            : ['status_pesanan', 'pembayaran_diverifikasi', 'info_admin'];

        Notification::where('user_id', $userId)
            ->whereIn('type', $allowedTypes)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca']);
    }
}
