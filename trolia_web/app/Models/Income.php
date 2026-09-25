<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    protected $fillable = [
        'tanggal',
        'total_pemasukan',
        'catatan',
        'input_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total_pemasukan' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'input_by');
    }
}
