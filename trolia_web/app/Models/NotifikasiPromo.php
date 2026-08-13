<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NotifikasiPromo extends Model
{
    protected $fillable = ['judul', 'isi', 'gambar', 'target', 'is_active'];

    /**
     * Relation to a user's read record (pivot) for this promo.
     * Returns a single PromoUserRead instance when loaded.
     */
    public function reads(): HasOne
    {
        return $this->hasOne(PromoUserRead::class, 'notifikasi_promo_id');
    }
}
