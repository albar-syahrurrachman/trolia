<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PengirimanStatusUpdateEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $pesananId;
    public string $status;

    public function __construct(int $pesananId, string $status)
    {
        $this->pesananId = $pesananId;
        $this->status = $status;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('admin-notifications');
    }

    public function broadcastAs(): string
    {
        return 'pengiriman-status-update';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => 'pengiriman_status_update',
            'pesanan_id' => $this->pesananId,
            'status' => $this->status,
        ];
    }
}
