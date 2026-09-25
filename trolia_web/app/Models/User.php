<?php

namespace App\Models;

use App\Models\FcmToken;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Attribute;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, HasRoles;
    use \Illuminate\Auth\MustVerifyEmail;

    protected $fillable = [
        'name',
        'whatsapp',
        'alamat',
        'email',
        'password',
        'tanggal_lahir',
        'jenis_kelamin',
        'status_pernikahan',
        'foto_profil',
        'foto_ktp',
        'nama_toko',
        'lokasi_mitra',
        'foto_toko',
        'free_ongkir',
        'member_tier',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'tanggal_lahir'     => 'date',
            'free_ongkir'      => 'boolean',
            'member_tier'      => 'string',
        ];
    }

    /**
     * Relasi: User memiliki banyak Alamat
     */
    public function alamats(): HasMany
    {
        return $this->hasMany(Alamat::class);
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(FcmToken::class);
    }

    /**
     * Get photo URL with full path
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->foto_profil ? asset('storage/' . $this->foto_profil) : null,
        );
    }

    /**
     * Send the email verification notification using custom notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new \App\Notifications\VerifyEmail());
    }
}