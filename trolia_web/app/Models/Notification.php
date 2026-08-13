<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'related_id',
        'related_type',
        'is_read',
        'kategori_info',
        'versi_aplikasi',
        'link_download',
        'batch_id',
    ];
}
