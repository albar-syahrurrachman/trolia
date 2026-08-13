<?php

namespace App\Services;

use App\Models\FcmToken;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\AndroidConfig;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    protected Messaging $messaging;

    public function __construct(Messaging $messaging)
    {
        $this->messaging = $messaging;
    }

    /**
     * Kirim notifikasi ke satu user (semua device miliknya)
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = FcmToken::where('user_id', $userId)->pluck('token')->toArray();

        if (empty($tokens)) {
            return;
        }

        foreach ($tokens as $token) {
            try {
                $androidConfig = AndroidConfig::fromArray([
                    'notification' => [
                        'channel_id' => 'trolia_default_channel_v2',
                        'sound' => 'notif_mobile',
                    ],
                ]);

                $message = CloudMessage::new()
                    ->withToken($token)
                    ->withNotification(Notification::create($title, $body))
                    ->withAndroidConfig($androidConfig)
                    ->withData($data);

                $this->messaging->send($message);
            } catch (\Throwable $e) {
                Log::warning('FCM send failed for token: ' . substr($token, 0, 20) . '...', [
                    'error' => $e->getMessage(),
                ]);

                // Hapus token yang sudah tidak valid (device uninstall app, dll)
                if (str_contains($e->getMessage(), 'not found') || 
                    str_contains($e->getMessage(), 'invalid')) {
                    FcmToken::where('token', $token)->delete();
                }
            }
        }
    }
}
