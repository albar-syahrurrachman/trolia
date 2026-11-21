<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NotifikasiInfoController extends Controller
{
    protected function getNotifikasiInfoGroups()
    {
        $baseQuery = Notification::where('type', 'info_admin')
            ->where('related_type', 'info_broadcast');

        $grouped = (clone $baseQuery)->whereNotNull('batch_id')
            ->selectRaw('batch_id, title, MAX(message) as message, kategori_info, versi_aplikasi, link_download, MIN(created_at) as created_at')
            ->groupBy('batch_id', 'title', 'kategori_info', 'versi_aplikasi', 'link_download')
            ->get();

        $legacy = (clone $baseQuery)->whereNull('batch_id')
            ->selectRaw('NULL as batch_id, title, message, kategori_info, versi_aplikasi, link_download, created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return $grouped->concat($legacy)->sortByDesc('created_at')->values();
    }

    public function index()
    {
        $notifikasiInfos = $this->getNotifikasiInfoGroups();

        return view('admin.notifikasi-info.index', compact('notifikasiInfos'));
    }

    public function data()
    {
        $notifikasiInfos = $this->getNotifikasiInfoGroups();
        return response()->json(
            $notifikasiInfos->map(function ($info) {
                return [
                    'batch_id' => $info->batch_id,
                    'title' => $info->title,
                    'message' => \Illuminate\Support\Str::limit($info->message, 80),
                    'kategori_info' => $info->kategori_info,
                    'versi_aplikasi' => $info->versi_aplikasi,
                    'link_download' => $info->link_download,
                    'created_at' => $info->created_at->format('d M Y, H:i'),
                    'created_at_raw' => $info->created_at->format('Y-m-d'),
                ];
            })
        );
    }

    public function edit(Request $request)
    {
        $batchId = $request->query('batch_id');
        $title = $request->query('title');
        $createdAt = $request->query('created_at');

        $query = Notification::where('type', 'info_admin')
            ->where('related_type', 'info_broadcast');

        if ($batchId) {
            $query->where('batch_id', $batchId);
        } elseif ($title && $createdAt) {
            $query->where('title', $title)->whereDate('created_at', $createdAt);
        } else {
            abort(404);
        }

        $notif = $query->first();
        if (! $notif) {
            abort(404);
        }

        return view('admin.notifikasi-info.edit', [
            'notif' => $notif,
            'batchId' => $batchId,
            'origTitle' => $title,
            'origCreatedAt' => $createdAt,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tipe' => 'required|in:update_aplikasi,info_umum',
            'versi_aplikasi' => 'required_if:tipe,update_aplikasi|nullable|string|max:20',
            'link_download' => 'required_if:tipe,update_aplikasi|nullable|url|max:500',
        ]);

        $batchId = $request->input('batch_id');
        $origTitle = $request->input('orig_title');
        $origCreatedAt = $request->input('orig_created_at');

        $tipe = $request->input('tipe');
        $kategoriInfo = $tipe === 'update_aplikasi' ? $tipe : null;
        $versiAplikasi = $tipe === 'update_aplikasi' ? $request->input('versi_aplikasi') : null;
        $linkDownload = $tipe === 'update_aplikasi' ? $request->input('link_download') : null;

        $query = Notification::where('type', 'info_admin')
            ->where('related_type', 'info_broadcast');

        if ($batchId) {
            $query->where('batch_id', $batchId);
        } elseif ($origTitle && $origCreatedAt) {
            $query->where('title', $origTitle)->whereDate('created_at', $origCreatedAt);
        } else {
            abort(404);
        }

        $query->update([
            'title' => $request->input('judul'),
            'message' => $request->input('isi'),
            'kategori_info' => $kategoriInfo,
            'versi_aplikasi' => $versiAplikasi,
            'link_download' => $linkDownload,
        ]);

        session()->flash('success', 'Notifikasi info berhasil diperbarui.');

        return redirect('/admin/notifikasi-info');
    }

    public function create()
    {
        $baseQuery = Notification::where('type', 'info_admin')
            ->where('related_type', 'info_broadcast');

        $totalNotifikasi = (clone $baseQuery)->whereNotNull('batch_id')->distinct('batch_id')->count('batch_id')
            + (clone $baseQuery)->whereNull('batch_id')->count();

        $bulanIni = (clone $baseQuery)->where('created_at', '>=', now()->startOfMonth())->whereNotNull('batch_id')->distinct('batch_id')->count('batch_id')
            + (clone $baseQuery)->where('created_at', '>=', now()->startOfMonth())->whereNull('batch_id')->count();

        $pelangganCount = User::whereHas('roles', fn ($q) => $q->where('name', 'pelanggan')->where('guard_name', 'api'))->count();
        $mitraCount = User::whereHas('roles', fn ($q) => $q->where('name', 'mitra')->where('guard_name', 'api'))->count();
        $kurirCount = User::whereHas('roles', fn ($q) => $q->where('name', 'kurir')->where('guard_name', 'api'))->count();
        $totalAudiens = $pelangganCount + $mitraCount + $kurirCount;

        $perangkatAktif = class_exists(\App\Models\FcmToken::class) ? \App\Models\FcmToken::distinct('user_id')->count('user_id') : 0;

        $stats = [
            'total_notifikasi' => $totalNotifikasi,
            'bulan_ini' => $bulanIni,
            'perangkat_aktif' => $perangkatAktif,
            'total_audiens' => $totalAudiens,
            'pelanggan_count' => $pelangganCount,
            'mitra_count' => $mitraCount,
            'kurir_count' => $kurirCount,
        ];

        return view('admin.notifikasi-info.create', compact('stats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tipe' => 'required|in:update_aplikasi,info_umum,pemeliharaan',
            'target' => 'nullable|in:semua,pelanggan,mitra',
            'versi_aplikasi' => 'required_if:tipe,update_aplikasi|nullable|string|max:20',
            'link_download' => 'required_if:tipe,update_aplikasi|nullable|url|max:500',
        ]);

        $judul = $request->input('judul');
        $isi = $request->input('isi');
        $tipe = $request->input('tipe');
        $target = $request->input('target', 'semua');
        $kategoriInfo = $tipe;
        $versiAplikasi = $tipe === 'update_aplikasi' ? $request->input('versi_aplikasi') : null;
        $linkDownload = $tipe === 'update_aplikasi' ? $request->input('link_download') : null;

        if ($target === 'pelanggan') {
            $rolesPenerima = ['pelanggan'];
        } elseif ($target === 'mitra') {
            $rolesPenerima = ['mitra'];
        } else {
            $rolesPenerima = $tipe === 'update_aplikasi'
                ? ['pelanggan', 'mitra', 'kurir']
                : ['pelanggan', 'mitra'];
        }

        $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', $rolesPenerima)->where('guard_name', 'api'))->get();
        $batchId = (string) \Illuminate\Support\Str::uuid();

        $fcmService = app(FcmNotificationService::class);
        $successCount = 0;
        $failedCount = 0;

        foreach ($recipients as $user) {
            try {
                // Create Notification record
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'info_admin',
                    'title' => $judul,
                    'message' => $isi,
                    'related_id' => null,
                    'related_type' => 'info_broadcast',
                    'kategori_info' => $kategoriInfo,
                    'versi_aplikasi' => $versiAplikasi,
                    'link_download' => $linkDownload,
                    'batch_id' => $batchId,
                ]);

                // Send FCM notification
                $fcmService->sendToUser(
                    $user->id,
                    $judul,
                    $isi,
                    ['type' => 'info_admin']
                );
                $successCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                Log::warning('FCM info send failed for user_id: ' . $user->id, [
                    'error' => $e->getMessage(),
                    'user_id' => $user->id,
                ]);
            }
        }

        session()->flash('success', 'Info berhasil dibuat dan dikirim ke ' . $successCount . ' dari ' . $recipients->count() . ' penerima.');

        return redirect('/admin/notifikasi-info');
    }

    public function destroy(Request $request, $id = null)
    {
        $batchId = $request->input('batch_id');
        $title = $request->input('title');
        $createdAt = $request->input('created_at');

        $query = Notification::where('type', 'info_admin')
            ->where('related_type', 'info_broadcast');

        if ($batchId) {
            $query->where('batch_id', $batchId);
        } elseif ($title && $createdAt) {
            $query->where('title', $title)
                ->whereDate('created_at', $createdAt);
        }

        $query->delete();

        session()->flash('success', 'Notifikasi info "' . ($title ?: $batchId) . '" berhasil dihapus.');

        return redirect('/admin/notifikasi-info');
    }
}
