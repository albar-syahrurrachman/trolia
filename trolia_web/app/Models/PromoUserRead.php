<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoUserRead extends Model
{
    public $timestamps = false;

    protected $table = 'promo_user_reads';

    protected $fillable = ['user_id', 'notifikasi_promo_id', 'read_at'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function notifikasiPromo()
    {
        return $this->belongsTo(NotifikasiPromo::class, 'notifikasi_promo_id');
    }
}
