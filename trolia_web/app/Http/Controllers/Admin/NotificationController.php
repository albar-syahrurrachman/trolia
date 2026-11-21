<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Tipe notifikasi yang relevan untuk admin saja.
     * Notifikasi pelanggan (status_pesanan, pembayaran_diverifikasi) TIDAK ditampilkan di sini.
     */
    private const ADMIN_TYPES = ['pesanan_baru', 'pembayaran_transfer', 'pengiriman_selesai', 'kurir_menerima_tugas', 'kurir_menolak_tugas', 'pengiriman_menuju_lokasi', 'pengiriman_tiba', 'pesanan_dibatalkan'];

    public function index()
    {
        $notificationsQuery = Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id());

        $notifications = (clone $notificationsQuery)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        $totalCount = (clone $notificationsQuery)->count();
        $unreadCount = (clone $notificationsQuery)->where('is_read', false)->count();
        $readCount = $totalCount - $unreadCount;

        return view('admin.notifications.index', compact('notifications', 'totalCount', 'unreadCount', 'readCount'));
    }

    public function data(Request $request)
    {
        $page = $request->query('page', 1);
        $notifications = Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(50, ['*'], 'page', $page);

        $totalCount = Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id())
            ->count();
        $unreadCount = Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->count();
        $readCount = $totalCount - $unreadCount;

        $iconMap = [
            'pesanan_baru' => ['icon' => 'bi-bag-plus-fill', 'color' => '#2DB523', 'bg' => '#E8F5E9'],
            'pembayaran_transfer' => ['icon' => 'bi-credit-card-fill', 'color' => '#FFB800', 'bg' => '#FFF8E1'],
            'pengiriman_selesai' => ['icon' => 'bi-truck', 'color' => '#2DB523', 'bg' => '#E8F5E9'],
            'pesanan_dibatalkan' => ['icon' => 'bi-x-circle-fill', 'color' => '#F44336', 'bg' => '#FFEBEE'],
        ];

        return response()->json([
            'total_count' => $totalCount,
            'unread_count' => $unreadCount,
            'read_count' => $readCount,
            'notifications' => $notifications->map(function ($n) use ($iconMap) {
                $style = $iconMap[$n->type] ?? ['icon' => 'bi-bell-fill', 'color' => '#2DB523', 'bg' => '#E8F5E9'];
                return [
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'is_read' => (bool) $n->is_read,
                    'icon' => $style['icon'],
                    'color' => $style['color'],
                    'bg' => $style['bg'],
                    'time_human' => $n->created_at->diffForHumans(),
                    'time_full' => $n->created_at->format('d M Y, H:i'),
                ];
            }),
        ]);
    }

    public function markRead($id)
    {
        Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->update(['is_read' => true]);
        return response()->json(['success' => true]);
    }

    public function markAllRead()
    {
        Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);
        return response()->json(['success' => true]);
    }

    public function getUnread()
    {
        $count = Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->count();
        $notifications = Notification::whereIn('type', self::ADMIN_TYPES)
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        return response()->json(['count' => $count, 'notifications' => $notifications]);
    }
}