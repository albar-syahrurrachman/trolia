<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PesananBaruEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $pesananId;

    public function __construct(int $pesananId)
    {
        $this->pesananId = $pesananId;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('admin-notifications');
    }

    public function broadcastAs(): string
    {
        return 'pesanan-baru';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => 'pesanan_baru',
            'pesanan_id' => $this->pesananId,
        ];
    }
}
