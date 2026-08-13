<?php

namespace App\Services;

use App\Events\KurirMenolakTugasEvent;
use App\Events\KurirMenerimaTugasEvent;
use App\Events\PengirimanStatusUpdateEvent;
use App\Events\PesananBaruEvent;
use App\Models\Notification;
use App\Models\User;
use App\Services\FcmNotificationService;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Kirim notifikasi ke SEMUA user dengan role 'admin'.
     * Dipakai untuk notifikasi internal seperti pesanan baru / bukti transfer masuk.
     */
    private static function createUntukSemuaAdmin($type, $title, $message, $relatedId, $relatedType)
    {
        $admins = User::whereHas('roles', function ($q) {
            $q->where('name', 'admin');
        })->get();

        foreach ($admins as $admin) {
            // Dedup: skip if an identical notification was created in the last 1 minute
            $recent = Notification::where('user_id', $admin->id)
                ->where('type', $type)
                ->where('related_id', $relatedId)
                ->where('related_type', $relatedType)
                ->where('message', $message)
                ->where('created_at', '>=', now()->subMinute())
                ->exists();

            if ($recent) {
                // skip creating duplicate notification and skip sending FCM for this admin
                continue;
            }

            Notification::create([
                'user_id' => $admin->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_id' => $relatedId,
                'related_type' => $relatedType,
            ]);

            // attempt to send FCM to admin (best-effort)
            try {
                app(FcmNotificationService::class)->sendToUser(
                    $admin->id,
                    $title,
                    $message,
                    [
                        'type' => $type,
                        'related_id' => (string) $relatedId,
                        'related_type' => $relatedType,
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim FCM ke admin ' . $admin->id . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Kirim notifikasi personal ke SATU pelanggan (pemilik pesanan).
     */
    public static function createUntukPelanggan($userId, $type, $title, $message, $relatedId, $relatedType)
    {
        // Dedup: if an identical notification exists for this user in the last 1 minute, skip
        $recent = Notification::where('user_id', $userId)
            ->where('type', $type)
            ->where('related_id', $relatedId)
            ->where('related_type', $relatedType)
            ->where('message', $message)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();

        if (!$recent) {
            Notification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_id' => $relatedId,
                'related_type' => $relatedType,
            ]);
        }

        // If dedup happened we also skip FCM to avoid duplicate push; otherwise send FCM
        if ($recent) {
            return;
        }

        try {
            app(FcmNotificationService::class)->sendToUser(
                $userId,
                $title,
                $message,
                [
                    'type' => $type,
                    'related_id' => (string) $relatedId,
                    'related_type' => $relatedType,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim FCM push notification: ' . $e->getMessage());
        }
    }

    public static function createUntukMitra($type, $title, $message, $relatedId, $relatedType)
    {
        $mitras = User::whereHas('roles', function ($q) {
            $q->where('name', 'mitra');
        })->get();

        foreach ($mitras as $mitra) {
            self::createUntukPelanggan(
                $mitra->id,
                $type,
                $title,
                $message,
                $relatedId,
                $relatedType
            );
        }
    }

    public static function notifAdminPembatalanPesanan($pesananId, $nomorTransaksi, $dibatalkanOleh, $alasan)
    {
        self::createUntukSemuaAdmin(
            'pesanan_dibatalkan',
            'Pesanan Dibatalkan',
            'Pesanan ' . $nomorTransaksi . ' dibatalkan oleh ' . $dibatalkanOleh . '. Alasan: ' . $alasan,
            $pesananId,
            'pesanan'
        );

        try {
            event(new \App\Events\PesananDibatalkanEvent($pesananId));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal broadcast PesananDibatalkanEvent untuk pesanan #' . $pesananId . ': ' . $e->getMessage());
        }
    }

    public static function createTugasKurirBaru($kurirId, $pesananId)
    {
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 4, '0', STR_PAD_LEFT));

        self::createUntukPelanggan(
            $kurirId,
            'tugas_pengiriman_baru',
            'Tugas Pengiriman Baru',
            'Ada tugas pengiriman baru untuk pesanan ' . $nomorPesanan,
            $pesananId,
            'pesanan'
        );
    }

    public static function createKurirMenerimaTugas($pesananId, $namaKurir)
    {
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 5, '0', STR_PAD_LEFT));

        self::createUntukSemuaAdmin(
            'kurir_menerima_tugas',
            'Kurir Menerima Tugas',
            'Kurir ' . $namaKurir . ' menerima tugas pengiriman pesanan ' . $nomorPesanan . '.',
            $pesananId,
            'pesanan'
        );

        try {
            event(new KurirMenerimaTugasEvent($pesananId, $namaKurir));
        } catch (\Throwable $e) {
            Log::warning('Gagal broadcast KurirMenerimaTugasEvent untuk pesanan #' . $pesananId . ': ' . $e->getMessage());
        }
    }

    public static function createKurirMenolakTugas($pesananId, $namaKurir)
    {
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 5, '0', STR_PAD_LEFT));

        self::createUntukSemuaAdmin(
            'kurir_menolak_tugas',
            'Kurir Menolak Tugas',
            'Kurir ' . $namaKurir . ' menolak tugas pengiriman pesanan ' . $nomorPesanan . ', mohon pilih kurir lain.',
            $pesananId,
            'pesanan'
        );

        try {
            event(new KurirMenolakTugasEvent($pesananId, $namaKurir));
        } catch (\Throwable $e) {
            Log::warning('Gagal broadcast KurirMenolakTugasEvent untuk pesanan #' . $pesananId . ': ' . $e->getMessage());
        }
    }

    public static function createPesananBaru($pesananId)
    {
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 4, '0', STR_PAD_LEFT));

        self::createUntukSemuaAdmin(
            'pesanan_baru',
            'Pesanan Baru',
            'Ada pesanan baru ' . $nomorPesanan . ' menunggu diproses.',
            $pesananId,
            'pesanan'
        );

        try {
            event(new PesananBaruEvent($pesananId));
        } catch (\Throwable $e) {
            Log::warning('Gagal broadcast PesananBaruEvent untuk pesanan #' . $pesananId . ': ' . $e->getMessage());
        }
    }

    public static function createPembayaranTransfer($pesananId)
    {
        self::createUntukSemuaAdmin(
            'pembayaran_transfer',
            'Bukti Transfer Masuk',
            'Pesanan #' . $pesananId . ' mengirim bukti transfer, menunggu verifikasi.',
            $pesananId,
            'pesanan'
        );
    }

    public static function createPengirimanSelesai($pesananId)
    {
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 5, '0', STR_PAD_LEFT));

        self::createUntukSemuaAdmin(
            'pengiriman_selesai',
            'Pengiriman Selesai',
            'Pengiriman pesanan ' . $nomorPesanan . ' telah selesai.',
            $pesananId,
            'pesanan'
        );
    }

    /**
     * Notifikasi ke pelanggan: status pesanan mereka berubah.
     */
    public static function notifPelangganStatusPesanan($userId, $pesananId, $status)
    {
        $statusLabelMap = [
            'pending'    => 'menunggu konfirmasi',
            'diproses'   => 'sedang diproses',
            'dikirim'    => 'sedang dikirim',
            'tiba'       => 'kurir telah tiba di lokasi',
            'selesai'    => 'telah selesai',
            'dibatalkan' => 'dibatalkan',
        ];

        $label = $statusLabelMap[$status] ?? $status;
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 4, '0', STR_PAD_LEFT));

        self::createUntukPelanggan(
            $userId,
            'status_pesanan',
            'Status Pesanan Diperbarui',
            'Pesanan ' . $nomorPesanan . ' ' . $label . '.',
            $pesananId,
            'pesanan'
        );
    }

    /**
     * Notifikasi ke pelanggan: pembayaran transfer mereka sudah diverifikasi admin.
     */
    public static function notifPelangganPembayaranDiverifikasi($userId, $pesananId)
    {
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 4, '0', STR_PAD_LEFT));

        self::createUntukPelanggan(
            $userId,
            'pembayaran_diverifikasi',
            'Pembayaran Dikonfirmasi',
            'Pembayaran untuk pesanan ' . $nomorPesanan . ' telah dikonfirmasi. Pesananmu sedang diproses.',
            $pesananId,
            'pesanan'
        );
    }

    public static function getUnreadCount()
    {
        return Notification::where('is_read', false)->count();
    }

    public static function getLatest($limit = 10)
    {
        return Notification::orderBy('created_at', 'desc')->limit($limit)->get();
    }

    /**
     * Notifikasi ke semua ADMIN: status pengiriman pesanan berubah (menuju_lokasi/tiba/selesai).
     * $status adalah status pesanan (dikirim/tiba/selesai), bukan status pengiriman kurir.
     */
    public static function notifAdminStatusPengiriman($pesananId, $status)
    {
        $statusLabelMap = [
            'dikirim' => 'sedang menuju lokasi pengiriman',
            'tiba'    => 'kurir telah tiba di lokasi',
            'selesai' => 'telah selesai dikirim',
        ];
        $typeMap = [
            'dikirim' => 'pengiriman_menuju_lokasi',
            'tiba'    => 'pengiriman_tiba',
            'selesai' => 'pengiriman_selesai',
        ];
        $titleMap = [
            'dikirim' => 'Kurir Menuju Lokasi',
            'tiba'    => 'Kurir Tiba di Lokasi',
            'selesai' => 'Pengiriman Selesai',
        ];

        $label = $statusLabelMap[$status] ?? $status;
        $type = $typeMap[$status] ?? 'pengiriman_update';
        $title = $titleMap[$status] ?? 'Status Pengiriman Diperbarui';
        $pesanan = \App\Models\Pesanan::find($pesananId);
        $nomorPesanan = $pesanan ? $pesanan->nomor_transaksi : ('#' . str_pad($pesananId, 5, '0', STR_PAD_LEFT));

        self::createUntukSemuaAdmin(
            $type,
            $title,
            'Pengiriman pesanan ' . $nomorPesanan . ' ' . $label . '.',
            $pesananId,
            'pesanan'
        );

        try {
            event(new PengirimanStatusUpdateEvent($pesananId, $status));
        } catch (\Throwable $e) {
            Log::warning('Gagal broadcast PengirimanStatusUpdateEvent untuk pesanan #' . $pesananId . ': ' . $e->getMessage());
        }
    }
}
