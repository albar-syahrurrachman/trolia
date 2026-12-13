@extends('admin.layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
@php
    $months = ['Jan'=>'Jan','Feb'=>'Feb','Mar'=>'Mar','Apr'=>'Apr','May'=>'Mei','Jun'=>'Jun','Jul'=>'Jul','Aug'=>'Agu','Sep'=>'Sep','Oct'=>'Okt','Nov'=>'Nov','Dec'=>'Des'];
    $created = $user->created_at->setTimezone('Asia/Jakarta');
    $createdAt = $created->format('d') . ' ' . $months[$created->format('M')] . ' ' . $created->format('Y') . ', ' . $created->format('H:i') . ' WIB';
    $birth = $user->tanggal_lahir ? \Carbon\Carbon::parse($user->tanggal_lahir)->setTimezone('Asia/Jakarta') : null;
    $birthAt = $birth ? $birth->format('d') . ' ' . $months[$birth->format('M')] . ' ' . $birth->format('Y') : null;
    $verifiedAt = $user->email_verified_at ? $user->email_verified_at->setTimezone('Asia/Jakarta') : null;
@endphp

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Detail Pengguna</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Informasi lengkap pengguna terdaftar.</p>
    </div>
    <a href="{{ route('admin.users', ['role' => $user->roles->first()->name ?? 'pelanggan']) }}" style="padding:8px 18px;border-radius:8px;background:#2DB523;color:#fff;font-size:13px;font-weight:600;text-decoration:none;">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="card" style="border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;max-width:760px;margin-bottom:16px;">
    <div class="card-body" style="padding:0;">
        <div style="padding:16px 24px;border-bottom:1px solid #f0f0f0;">
            <h6 style="font-weight:700;color:#1a1a2e;margin:0;">Info Profil</h6>
        </div>
        <div style="padding:8px 24px;">
            <table class="admin-user-detail-table" style="width:100%;border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f5f5f5;">
                    <td style="padding:12px 0;font-size:13px;color:#888;width:160px;">Nama</td>
                    <td style="padding:12px 0;font-size:13.5px;font-weight:600;color:#1a1a2e;">{{ $user->name }}</td>
                </tr>
                <tr style="border-bottom:1px solid #f5f5f5;">
                    <td style="padding:12px 0;font-size:13px;color:#888;">Tanggal Lahir</td>
                    <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ $birthAt ?? 'Belum diisi' }}</td>
                </tr>
                <tr style="border-bottom:1px solid #f5f5f5;">
                    <td style="padding:12px 0;font-size:13px;color:#888;">Jenis Kelamin</td>
                    <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ $user->jenis_kelamin ?? 'Belum diisi' }}</td>
                </tr>
                <tr>
                    <td style="padding:12px 0;font-size:13px;color:#888;">Status Pernikahan</td>
                    <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ $user->status_pernikahan ?? 'Belum diisi' }}</td>
                </tr>
            </table>
        </div>
    </div>
</div>

<div class="card" style="border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;max-width:760px;margin-bottom:16px;">
    <div class="card-body" style="padding:0;">
        <div style="padding:16px 24px;border-bottom:1px solid #f0f0f0;">
            <h6 style="font-weight:700;color:#1a1a2e;margin:0;">Nomor HP &amp; Email</h6>
        </div>
        <div style="padding:8px 24px;">
            <table class="admin-user-detail-table" style="width:100%;border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f5f5f5;">
                    <td style="padding:12px 0;font-size:13px;color:#888;width:160px;">Nomor Handphone</td>
                    <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ format_phone_local($user->whatsapp) }}</td>
                </tr>
                <tr>
                    <td style="padding:12px 0;font-size:13px;color:#888;">Email</td>
                    <td style="padding:12px 0;font-size:13.5px;color:#333;">
                        <div>
                            {{ $user->email }}
                            @if($user->email_verified_at)
                                <span title="Email sudah diverifikasi" style="display:inline-block;background:#2DB523;color:#fff;border-radius:20px;padding:4px 10px;margin-left:6px;font-size:11px;font-weight:600;vertical-align:middle;">Terverifikasi</span>
                            @else
                                <span title="Email belum diverifikasi" style="display:inline-block;background:#FFB800;color:#333;border-radius:20px;padding:4px 10px;margin-left:6px;font-size:11px;font-weight:600;vertical-align:middle;">Belum Verifikasi</span>
                            @endif
                        </div>
                        @if($user->email_verified_at)
                            <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Diverifikasi pada {{ $verifiedAt->format('d') }} {{ $months[$verifiedAt->format('M')] }} {{ $verifiedAt->format('Y') }}</small>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>
</div>

<div class="card" style="border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;max-width:760px;margin-bottom:16px;">
    <div class="card-body" style="padding:0;">
        <div style="padding:16px 24px;border-bottom:1px solid #f0f0f0;">
            <h6 style="font-weight:700;color:#1a1a2e;margin:0;">Informasi Akun</h6>
        </div>
        <div style="padding:8px 24px;">
            <table class="admin-user-detail-table" style="width:100%;border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f5f5f5;">
                    <td style="padding:12px 0;font-size:13px;color:#888;width:160px;">Role</td>
                    <td style="padding:12px 0;">
                        @foreach($user->roles as $role)
                            @php
                                $badgeStyle = match($role->name) {
                                    'pelanggan' => 'background:#4e73df;color:#fff;',
                                    'mitra' => 'background:#2DB523;color:#fff;',
                                    'kurir' => 'background:#FFB800;color:#333;',
                                    default => 'background:#999;color:#fff;',
                                };
                            @endphp
                            <span style="{{ $badgeStyle }} border-radius:20px;padding:4px 14px;font-size:12px;font-weight:600;">{{ ucfirst($role->name) }}</span>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <td style="padding:12px 0;font-size:13px;color:#888;">Tanggal Daftar</td>
                    <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ $createdAt }}</td>
                </tr>
            </table>
        </div>
    </div>
</div>

@if($user->hasRole('mitra'))
    <div class="card" style="border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;max-width:760px;margin-bottom:16px;">
        <div class="card-body" style="padding:0;">
            <div style="padding:16px 24px;border-bottom:1px solid #f0f0f0;">
                <h6 style="font-weight:700;color:#1a1a2e;margin:0;">Detail Mitra</h6>
            </div>
            <div style="padding:8px 24px;">
                <table class="admin-user-detail-table" style="width:100%;border-collapse:collapse;">
                    <tr style="border-bottom:1px solid #f5f5f5;">
                        <td style="padding:12px 0;font-size:13px;color:#888;width:140px;">Nama Toko</td>
                        <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ $user->nama_toko ?? 'Belum diisi' }}</td>
                    </tr>
                    <tr style="border-bottom:1px solid #f5f5f5;">
                        <td style="padding:12px 0;font-size:13px;color:#888;">Lokasi Mitra</td>
                        <td style="padding:12px 0;font-size:13.5px;color:#333;">{{ $user->lokasi_mitra ?? 'Belum diisi' }}</td>
                    </tr>
                    <tr style="border-bottom:1px solid #f5f5f5;">
                        <td style="padding:12px 0;font-size:13px;color:#888;">Foto KTP</td>
                        <td style="padding:12px 0;font-size:13.5px;color:#333;">
                            @if($user->foto_ktp)
                                @php $fotoKtpUrl = asset('storage/' . $user->foto_ktp); @endphp
                                <a href="{{ $fotoKtpUrl }}" target="_blank" style="display:inline-block;">
                                    <img src="{{ $fotoKtpUrl }}" alt="Foto KTP {{ $user->name }}" style="width:180px;height:120px;object-fit:cover;border-radius:8px;border:1px solid #eee;">
                                </a>
                            @else
                                <div style="width:180px;height:120px;display:flex;align-items:center;justify-content:center;background:#f5f5f5;border-radius:8px;color:#888;font-weight:600;">Belum diisi</div>
                            @endif
                        </td>
                    </tr>
                    <tr style="border-bottom:1px solid #f5f5f5;">
                        <td style="padding:12px 0;font-size:13px;color:#888;">Foto Toko</td>
                        <td style="padding:12px 0;font-size:13.5px;color:#333;">
                            @if($user->foto_toko)
                                @php $fotoTokoUrl = asset('storage/' . $user->foto_toko); @endphp
                                <a href="{{ $fotoTokoUrl }}" target="_blank" style="display:inline-block;">
                                    <img src="{{ $fotoTokoUrl }}" alt="Foto Toko {{ $user->name }}" style="width:180px;height:120px;object-fit:cover;border-radius:8px;border:1px solid #eee;">
                                </a>
                            @else
                                <div style="width:180px;height:120px;display:flex;align-items:center;justify-content:center;background:#f5f5f5;border-radius:8px;color:#888;font-weight:600;">Belum diisi</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
