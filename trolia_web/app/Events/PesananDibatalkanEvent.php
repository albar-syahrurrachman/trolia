<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PesananDibatalkanEvent implements ShouldBroadcastNow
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
        return 'pesanan-dibatalkan';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => 'pesanan_dibatalkan',
            'pesanan_id' => $this->pesananId,
        ];
    }
}
