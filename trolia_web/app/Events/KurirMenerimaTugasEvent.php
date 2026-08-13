<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KurirMenerimaTugasEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $pesananId;
    public string $namaKurir;

    public function __construct(int $pesananId, string $namaKurir)
    {
        $this->pesananId = $pesananId;
        $this->namaKurir = $namaKurir;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('admin-notifications');
    }

    public function broadcastAs(): string
    {
        return 'kurir-menerima-tugas';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => 'kurir_menerima_tugas',
            'pesanan_id' => $this->pesananId,
            'nama_kurir' => $this->namaKurir,
        ];
    }
}
