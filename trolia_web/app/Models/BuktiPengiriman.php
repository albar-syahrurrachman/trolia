<?php

namespace App\Models;

use App\Models\KurirPengiriman;
use Illuminate\Database\Eloquent\Model;

class BuktiPengiriman extends Model
{
    protected $fillable = ['kurir_pengiriman_id', 'foto', 'keterangan'];

    public function kurirPengiriman()
    {
        return $this->belongsTo(KurirPengiriman::class);
    }
}
