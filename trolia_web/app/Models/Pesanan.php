<?php

namespace App\Models;

use App\Models\DetailPesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $fillable = [
        'user_id',
        'nama_pembeli_manual',
        'role_pembeli_manual',
        'tipe_harga',
        'whatsapp_pembeli_manual',
        'email_pembeli_manual',
        'dibuat_oleh_admin_id',
        'status',
        'metode',
        'metode_pembayaran',
        'total_harga',
        'ongkir',
        'metode_pengiriman',
        'alamat_pengiriman',
        'catatan',
        'alasan_pembatalan',
        'dibatalkan_oleh',
        'dibatalkan_at',
        'kode_pengambilan',
        'siap_diambil_at',
        'diambil_at',
        'voucher_id',
        'diskon_voucher',
        'luar_jam_operasional',
    ];

    protected $appends = [
        'is_manual',
    ];

    protected $casts = [
        'siap_diambil_at' => 'datetime',
        'diambil_at' => 'datetime',
        'dibatalkan_at' => 'datetime',
        'luar_jam_operasional' => 'boolean',
    ];

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function pembayaran()
    {
        return $this->hasOne(\App\Models\Pembayaran::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function adminPembuat()
    {
        return $this->belongsTo(\App\Models\User::class, 'dibuat_oleh_admin_id');
    }

    public function kurirPengiriman()
    {
        return $this->hasOne(\App\Models\KurirPengiriman::class, 'pesanan_id')->latestOfMany();
    }

    public function trackings()
    {
        return $this->hasMany(PesananTracking::class)->orderBy('created_at', 'asc');
    }

    /**
     * Format nomor transaksi pesanan dengan pola: TRL-YYYYMMDD-NNNNN
     */
    public function getNomorTransaksiAttribute()
    {
        $tanggal = $this->created_at ? $this->created_at->format('Ymd') : '00000000';
        return 'TRL-' . $tanggal . '-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getIsManualAttribute()
    {
        return !is_null($this->dibuat_oleh_admin_id);
    }
}
