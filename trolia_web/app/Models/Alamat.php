<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alamat extends Model
{
    protected $table = 'alamats';

    protected $fillable = [
        'user_id',
        'hub_address_id',
        'label',
        'nama_penerima',
        'nomor_whatsapp',
        'alamat_lengkap',
        'patokan',
        'is_utama',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi: Alamat milik seorang User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
