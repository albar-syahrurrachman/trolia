@extends('admin.layouts.app')

@section('title', 'Pusat Notifikasi Info - Trolia Admin')

@section('content')
<style>
    /* Header & General */
    .notif-header-title {
        color: #1a1a2e;
        font-weight: 700;
        font-size: 1.5rem;
    }
    .notif-header-sub {
        color: #64748B;
        font-size: 13.5px;
    }

    /* Stat Cards */
    .stat-card-clean {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        padding: 1.15rem 1.25rem;
        height: 100%;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .stat-card-clean:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0,0,0,0.06);
    }
    .stat-card-label {
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: #64748B;
        margin-bottom: 4px;
    }
    .stat-card-value {
        font-size: clamp(20px, 1.6vw, 26px);
        font-weight: 700;
        color: #0F172A;
        line-height: 1.2;
        margin-bottom: 2px;
        white-space: nowrap;
    }
    .stat-card-desc {
        font-size: 12px;
        color: #94A3B8;
        margin-bottom: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .stat-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    /* Interactive Category & Target Cards */
    .choice-card-group {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }
    .choice-card {
        border: 1.5px solid #E2E8F0;
        background: #FFFFFF;
        border-radius: 12px;
        padding: 12px 14px;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 82px;
    }
    .choice-card:hover {
        border-color: #A7F3D0;
        background: #F8FCF9;
        transform: translateY(-1px);
    }
    .choice-card.active {
        border-color: #2DB523 !important;
        background: #F0FDF4 !important;
        box-shadow: 0 4px 12px rgba(45, 181, 35, 0.15) !important;
    }
    .choice-card .choice-icon {
        font-size: 20px;
        margin-bottom: 4px;
        color: #475569;
        transition: color 0.2s ease;
    }
    .choice-card.active .choice-icon {
        color: #2DB523;
    }
    .choice-card .choice-title {
        font-size: 13px;
        font-weight: 600;
        color: #1E293B;
        line-height: 1.2;
    }
    .choice-card .choice-sub {
        font-size: 11px;
        color: #64748B;
        margin-top: 2px;
    }
    .choice-card .choice-badge {
        position: absolute;
        top: 6px;
        right: 8px;
        font-size: 10.5px;
        font-weight: 700;
        background: #E2E8F0;
        color: #475569;
        padding: 2px 7px;
        border-radius: 10px;
        line-height: 1.2;
    }
    .choice-card.active .choice-badge {
        background: #2DB523;
        color: #fff;
    }

    /* Template Chips */
    .template-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .template-chip {
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #334155;
        font-size: 12px;
        font-weight: 500;
        padding: 5px 12px;
        border-radius: 20px;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .template-chip:hover {
        background: #2DB523;
        color: #FFFFFF;
        border-color: #2DB523;
        transform: translateY(-1px);
    }

    /* Form Inputs */
    .form-control-modern {
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 13.5px;
        color: #1E293B;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .form-control-modern:focus {
        border-color: #2DB523;
        box-shadow: 0 0 0 3px rgba(45, 181, 35, 0.15);
        outline: none;
    }
    .field-label {
        font-size: 13px;
        font-weight: 600;
        color: #1E293B;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
    }
    .char-counter {
        font-size: 12px;
        font-weight: 500;
        color: #94A3B8;
    }

    /* Broadcast Button */
    .btn-broadcast {
        background: #2DB523;
        color: #FFFFFF;
        font-size: 15px;
        font-weight: 700;
        border: none;
        border-radius: 12px;
        padding: 14px 24px;
        box-shadow: 0 4px 14px rgba(45, 181, 35, 0.3);
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .btn-broadcast:hover {
        background: #24961c;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(45, 181, 35, 0.4);
        color: #FFFFFF;
    }

    /* Smartphone Mockup Preview */
    .phone-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .phone-shell {
        width: 320px;
        height: 570px;
        background: #0B1325;
        border-radius: 46px;
        border: 10px solid #1E293B;
        box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.08);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .phone-island {
        width: 90px;
        height: 22px;
        background: #000000;
        border-radius: 20px;
        margin: 10px auto 0 auto;
        position: relative;
        z-index: 10;
    }
    .phone-status-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 4px 22px;
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 600;
    }
    .phone-lock-time {
        text-align: center;
        color: #FFFFFF;
        margin-top: 26px;
        margin-bottom: 24px;
    }
    .phone-lock-time .clock {
        font-size: 48px;
        font-weight: 700;
        line-height: 1;
        letter-spacing: -1px;
    }
    .phone-lock-time .date {
        font-size: 12.5px;
        color: #CBD5E1;
        margin-top: 4px;
        font-weight: 500;
    }

    /* Push Notification Banner on Lockscreen */
    .notif-banner {
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-radius: 18px;
        padding: 12px 14px;
        margin: 0 14px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.6);
        transition: all 0.25s ease;
    }
    .notif-banner-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 5px;
    }
    .notif-app-icon {
        width: 22px;
        height: 22px;
        border-radius: 6px;
        background: #2DB523;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        box-shadow: 0 2px 5px rgba(45, 181, 35, 0.35);
    }
    .notif-app-name {
        font-size: 11.5px;
        font-weight: 700;
        color: #0F172A;
        letter-spacing: 0.4px;
    }
    .notif-category-pill {
        font-size: 9.5px;
        font-weight: 700;
        color: #166534;
        background: #DCFCE7;
        padding: 1px 7px;
        border-radius: 8px;
    }
    .notif-time {
        font-size: 10.5px;
        color: #94A3B8;
        margin-left: auto;
    }
    .notif-title {
        font-size: 13px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.3;
        margin-bottom: 2px;
        word-break: break-word;
    }
    .notif-body {
        font-size: 11.8px;
        color: #475569;
        line-height: 1.4;
        word-break: break-word;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        transition: all 0.2s ease;
    }
    .notif-body.expanded {
        -webkit-line-clamp: unset;
    }
    .notif-action-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 6px;
        padding: 3px 8px;
        border-radius: 6px;
        background: #F1F5F9;
        color: #0369A1;
        font-size: 10.5px;
        font-weight: 600;
    }

    /* Preview toggle buttons */
    .preview-toggle-group {
        display: inline-flex;
        background: #F1F5F9;
        padding: 3px;
        border-radius: 10px;
        border: 1px solid #E2E8F0;
    }
    .preview-toggle-btn {
        border: none;
        background: transparent;
        font-size: 11.5px;
        font-weight: 600;
        color: #64748B;
        padding: 4px 10px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .preview-toggle-btn.active {
        background: #FFFFFF;
        color: #0F172A;
        box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    }
</style>

{{-- Page Header --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <a href="{{ route('admin.notifikasi-info.index') }}" class="btn btn-sm btn-light" style="border-radius:8px;border:1px solid #E2E8F0;font-weight:600;color:#475569;" title="Kembali ke Riwayat">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h4 class="fw-bold mb-0 notif-header-title">Pusat Notifikasi Info</h4>
        </div>
        <p class="notif-header-sub mb-0">Kelola dan siarkan push notifikasi langsung ke smartphone pengguna Trolia (Firebase Cloud Messaging).</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('admin.notifikasi-info.index') }}" class="btn btn-light" style="border-radius:10px;border:1.5px solid #E2E8F0;font-size:13px;font-weight:600;color:#334155;padding:8px 16px;">
            <i class="bi bi-clock-history me-1"></i> Lihat Riwayat Notifikasi
        </a>
    </div>
</div>

{{-- 4 Stat Cards --}}
<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="stat-card-clean">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div style="min-width: 0; flex: 1;">
                    <p class="stat-card-label">Total Notifikasi</p>
                    <div class="stat-card-value">{{ number_format($stats['total_notifikasi'] ?? 0, 0, ',', '.') }}</div>
                    <p class="stat-card-desc">Terkirim sepanjang masa</p>
                </div>
                <div class="stat-icon-wrap" style="background:#FEF3C7;color:#D97706;">
                    <i class="bi bi-bell-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div style="flex: 1; min-width: 0;">
        <div class="stat-card-clean">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div style="min-width: 0; flex: 1;">
                    <p class="stat-card-label">Bulan Ini</p>
                    <div class="stat-card-value">{{ number_format($stats['bulan_ini'] ?? 0, 0, ',', '.') }}</div>
                    <p class="stat-card-desc">{{ now()->translatedFormat('F Y') }}</p>
                </div>
                <div class="stat-icon-wrap" style="background:#EFF6FF;color:#2563EB;">
                    <i class="bi bi-calendar3"></i>
                </div>
            </div>
        </div>
    </div>

    <div style="flex: 1; min-width: 0;">
        <div class="stat-card-clean">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div style="min-width: 0; flex: 1;">
                    <p class="stat-card-label">Perangkat Aktif (FCM)</p>
                    <div class="stat-card-value">{{ number_format($stats['perangkat_aktif'] ?? 0, 0, ',', '.') }}</div>
                    <p class="stat-card-desc">Token FCM terdaftar</p>
                </div>
                <div class="stat-icon-wrap" style="background:#FAF5FF;color:#9333EA;">
                    <i class="bi bi-phone-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div style="flex: 1; min-width: 0;">
        <div class="stat-card-clean">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div style="min-width: 0; flex: 1;">
                    <p class="stat-card-label">Total Audiens</p>
                    <div class="stat-card-value">{{ number_format($stats['total_audiens'] ?? 0, 0, ',', '.') }}</div>
                    <p class="stat-card-desc">{{ $stats['pelanggan_count'] ?? 0 }} Pelanggan · {{ $stats['mitra_count'] ?? 0 }} Mitra</p>
                </div>
                <div class="stat-icon-wrap" style="background:#E8F5E9;color:#2DB523;">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Main Split Broadcast Section --}}
<div class="row g-4 align-items-start mb-4">
    {{-- Left: Form Siarkan Notifikasi Baru --}}
    <div class="col-xl-7 col-lg-7">
        <div class="card" style="border-radius:16px;border:1px solid #E2E8F0;box-shadow:0 4px 20px rgba(0,0,0,0.04);">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span style="width:10px;height:10px;border-radius:50%;background:#2DB523;display:inline-block;"></span>
                            <h5 class="fw-bold mb-0" style="color:#0F172A;font-size:16px;">Siarkan Notifikasi Baru</h5>
                        </div>
                        <p class="text-muted mb-0 mt-1" style="font-size:12.5px;">Notifikasi akan dikirim langsung ke aplikasi ponsel pengguna via Firebase FCM.</p>
                    </div>
                    <span class="badge" style="background:#F0FDF4;color:#166534;font-size:11px;font-weight:600;padding:5px 10px;border-radius:12px;border:1px solid #BBF7D0;">
                        <i class="bi bi-broadcast me-1"></i> FCM Engine
                    </span>
                </div>

                <form action="{{ route('admin.notifikasi-info.store') }}" method="POST" id="formBroadcastNotif">
                    @csrf

                    {{-- 1. Kategori Notifikasi --}}
                    <div class="mb-4">
                        <label class="field-label">
                            <span>Kategori Notifikasi <span class="text-danger">*</span></span>
                        </label>
                        <div class="choice-card-group" id="group-kategori">
                            <div class="choice-card {{ old('tipe', 'info_umum') === 'update_aplikasi' ? 'active' : '' }}" data-value="update_aplikasi">
                                <i class="bi bi-rocket-takeoff choice-icon"></i>
                                <span class="choice-title">Update Aplikasi</span>
                                <span class="choice-sub">Versi Baru</span>
                            </div>
                            <div class="choice-card {{ old('tipe') === 'pemeliharaan' ? 'active' : '' }}" data-value="pemeliharaan">
                                <i class="bi bi-tools choice-icon"></i>
                                <span class="choice-title">Pemeliharaan</span>
                                <span class="choice-sub">Info Maintenance</span>
                            </div>
                            <div class="choice-card {{ old('tipe', 'info_umum') === 'info_umum' ? 'active' : '' }}" data-value="info_umum">
                                <i class="bi bi-megaphone choice-icon"></i>
                                <span class="choice-title">Pengumuman</span>
                                <span class="choice-sub">Info Umum</span>
                            </div>
                        </div>
                        <input type="hidden" name="tipe" id="input_tipe" value="{{ old('tipe', 'info_umum') }}">
                        @error('tipe')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- 2. Target Penerima --}}
                    <div class="mb-4">
                        <label class="field-label">
                            <span>Target Penerima <span class="text-danger">*</span></span>
                        </label>
                        <div class="choice-card-group" id="group-target">
                            <div class="choice-card {{ old('target', 'semua') === 'semua' ? 'active' : '' }}" data-value="semua">
                                <span class="choice-badge">{{ $stats['total_audiens'] ?? 0 }}</span>
                                <i class="bi bi-people choice-icon"></i>
                                <span class="choice-title">Semua Pengguna</span>
                                <span class="choice-sub">Pelanggan & Mitra</span>
                            </div>
                            <div class="choice-card {{ old('target') === 'pelanggan' ? 'active' : '' }}" data-value="pelanggan">
                                <span class="choice-badge">{{ $stats['pelanggan_count'] ?? 0 }}</span>
                                <i class="bi bi-person choice-icon"></i>
                                <span class="choice-title">Pelanggan</span>
                                <span class="choice-sub">Khusus Customer</span>
                            </div>
                            <div class="choice-card {{ old('target') === 'mitra' ? 'active' : '' }}" data-value="mitra">
                                <span class="choice-badge">{{ $stats['mitra_count'] ?? 0 }}</span>
                                <i class="bi bi-shop choice-icon"></i>
                                <span class="choice-title">Mitra Toko</span>
                                <span class="choice-sub">Khusus Merchant</span>
                            </div>
                        </div>
                        <input type="hidden" name="target" id="input_target" value="{{ old('target', 'semua') }}">
                        @error('target')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- 3. Template Siap Pakai --}}
                    <div class="mb-4">
                        <label class="field-label">
                            <span>Template Siap Pakai</span>
                            <small class="text-muted" style="font-weight:400;font-size:11.5px;">Klik untuk mengisi cepat</small>
                        </label>
                        <div class="template-chips">
                            <button type="button" class="template-chip" data-tipe="update_aplikasi" data-judul="Pembaruan Aplikasi Trolia v1.3.0 Tersedia! 🚀" data-isi="Nikmati pembaruan fitur terbaru dan peningkatan performa transaksi gas & galon yang lebih stabil dan cepat.">
                                <i class="bi bi-lightning-charge-fill text-warning"></i> Update Versi Baru
                            </button>
                            <button type="button" class="template-chip" data-tipe="pemeliharaan" data-judul="Jadwal Pemeliharaan Sistem Trolia 🛠️" data-isi="Layanan Trolia akan dioptimasi sementara pada pukul 23:00 - 01:00 WIB untuk peningkatan kualitas server.">
                                <i class="bi bi-lightning-charge-fill text-warning"></i> Jadwal Pemeliharaan
                            </button>
                            <button type="button" class="template-chip" data-tipe="info_umum" data-judul="Pengumuman Jam Operasional Toko Trolia 📢" data-isi="Halo pelanggan setia! Layanan pengiriman gas LPG dan galon air beroperasi normal setiap hari mulai pukul 07:00 - 17:00 WIB.">
                                <i class="bi bi-lightning-charge-fill text-warning"></i> Pengumuman Operasional
                            </button>
                        </div>
                    </div>

                    {{-- 4. Judul Notifikasi --}}
                    <div class="mb-3">
                        <label for="judul" class="field-label">
                            <span>Judul Notifikasi <span class="text-danger">*</span></span>
                            <span class="char-counter" id="counter-judul">0 / 60</span>
                        </label>
                        <input type="text" name="judul" id="input-judul" class="form-control form-control-modern" maxlength="60" placeholder="Contoh: Pembaruan Aplikasi Trolia v1.3.0 Tersedia!" required value="{{ old('judul') }}">
                        @error('judul')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- 5. Bidang Versi & Link Download (Khusus Update Aplikasi) --}}
                    <div id="field-update-details" style="{{ old('tipe', 'info_umum') === 'update_aplikasi' ? 'display:block;' : 'display:none;' }}" class="p-3 mb-3 bg-light rounded-3 border">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-info-circle-fill text-primary"></i>
                            <span class="fw-bold" style="font-size:12.5px;color:#1E293B;">Detail Pembaruan Aplikasi</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="versi_aplikasi" class="form-label fw-semibold" style="font-size:12px;">Versi Aplikasi</label>
                                <input type="text" name="versi_aplikasi" id="versi_aplikasi" class="form-control form-control-modern" placeholder="Contoh: 1.3.0" value="{{ old('versi_aplikasi') }}">
                                @error('versi_aplikasi')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-7">
                                <label for="link_download" class="form-label fw-semibold" style="font-size:12px;">Tautan Download / Play Store</label>
                                <input type="url" name="link_download" id="link_download" class="form-control form-control-modern" placeholder="https://play.google.com/..." value="{{ old('link_download') }}">
                                @error('link_download')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- 6. Isi Pesan Notifikasi --}}
                    <div class="mb-4">
                        <label for="isi" class="field-label">
                            <span>Isi Pesan Notifikasi <span class="text-danger">*</span></span>
                            <span class="char-counter" id="counter-isi">0 / 200</span>
                        </label>
                        <textarea name="isi" id="input-isi" class="form-control form-control-modern" rows="4" maxlength="200" placeholder="Tuliskan isi pesan push notifikasi yang jelas dan ringkas..." required>{{ old('isi') }}</textarea>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small style="font-size:12px;color:#15803D;">
                                <i class="bi bi-check-circle-fill me-1"></i> Panjang Ideal: Tampil utuh 2 baris tanpa terpotong di layar smartphone.
                            </small>
                        </div>
                        @error('isi')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- 7. Tombol Submit --}}
                    <div class="pt-2">
                        <button type="submit" class="btn btn-broadcast w-100">
                            <i class="bi bi-send-fill me-2"></i> Siarkan Notifikasi Sekarang
                        </button>
                        <p class="text-center text-muted mt-2 mb-0" style="font-size:12px;">
                            <i class="bi bi-shield-check text-success me-1"></i> Notifikasi akan langsung dikirim ke seluruh perangkat aktif melalui FCM.
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Right: Live Device Preview (Interactive Smartphone Shell) --}}
    <div class="col-xl-5 col-lg-5" style="position: sticky; top: 20px;">
        <div class="card" style="border-radius:16px;border:1px solid #E2E8F0;box-shadow:0 4px 20px rgba(0,0,0,0.04);">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="spinner-grow spinner-grow-sm text-success" style="width:8px;height:8px;" role="status"></span>
                        <span class="fw-bold" style="font-size:13px;color:#0F172A;">Live Device Preview</span>
                    </div>
                    <div class="preview-toggle-group">
                        <button type="button" class="preview-toggle-btn active" id="btn-toggle-compact">Ringkas</button>
                        <button type="button" class="preview-toggle-btn" id="btn-toggle-expanded">Diperluas</button>
                    </div>
                </div>

                {{-- Phone Wrapper --}}
                <div class="phone-container">
                    <div class="phone-shell">
                        {{-- Island / Notch --}}
                        <div class="phone-island"></div>

                        {{-- Status bar --}}
                        <div class="phone-status-bar">
                            <span id="phone-clock">12:20</span>
                            <div class="d-flex align-items-center gap-1">
                                <i class="bi bi-wifi" style="font-size:11px;"></i>
                                <i class="bi bi-reception-4" style="font-size:10px;"></i>
                                <i class="bi bi-battery-full" style="font-size:12px;"></i>
                            </div>
                        </div>

                        {{-- Lockscreen Clock & Date --}}
                        <div class="phone-lock-time">
                            <div class="clock" id="phone-lock-clock">12:20</div>
                            <div class="date">{{ now()->translatedFormat('l, d F Y') }}</div>
                        </div>

                        {{-- Push Notification Card --}}
                        <div class="notif-banner">
                            <div class="notif-banner-header">
                                <div class="notif-app-icon">
                                    <i class="bi bi-cart3"></i>
                                </div>
                                <span class="notif-app-name">TROLIA</span>
                                <span class="notif-category-pill" id="preview-category-pill">Pengumuman</span>
                                <span class="notif-time">Baru saja</span>
                            </div>
                            <div class="notif-title" id="preview-notif-title">
                                Judul Notifikasi Anda Muncul Disini
                            </div>
                            <div class="notif-body" id="preview-notif-body">
                                Isi pesan push notifikasi akan ditampilkan dengan rapi di sini persis seperti di ponsel pelanggan...
                            </div>
                            <div id="preview-update-chip" style="display:none;">
                                <div class="notif-action-chip">
                                    <i class="bi bi-download"></i> <span id="preview-version-text">Versi 1.3.0</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 p-2 text-center w-100" style="background:#F8FAFC;border-radius:10px;border:1px dashed #CBD5E1;">
                        <p class="mb-0 text-muted" style="font-size:11.5px;">
                            <i class="bi bi-info-circle me-1"></i> Mensimulasikan tampilan notifikasi push di layar ponsel pelanggan secara real-time.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    // Elements
    const inputJudul = document.getElementById('input-judul');
    const inputIsi = document.getElementById('input-isi');
    const counterJudul = document.getElementById('counter-judul');
    const counterIsi = document.getElementById('counter-isi');

    const previewTitle = document.getElementById('preview-notif-title');
    const previewBody = document.getElementById('preview-notif-body');
    const previewCategoryPill = document.getElementById('preview-category-pill');
    const previewUpdateChip = document.getElementById('preview-update-chip');
    const previewVersionText = document.getElementById('preview-version-text');

    const inputTipe = document.getElementById('input_tipe');
    const inputTarget = document.getElementById('input_target');
    const fieldUpdateDetails = document.getElementById('field-update-details');
    const inputVersi = document.getElementById('versi_aplikasi');
    const inputLink = document.getElementById('link_download');

    const categoryCards = document.querySelectorAll('#group-kategori .choice-card');
    const targetCards = document.querySelectorAll('#group-target .choice-card');
    const templateChips = document.querySelectorAll('.template-chip');

    const btnCompact = document.getElementById('btn-toggle-compact');
    const btnExpanded = document.getElementById('btn-toggle-expanded');

    // Category labels map
    const categoryLabels = {
        'update_aplikasi': 'Update Aplikasi',
        'pemeliharaan': 'Pemeliharaan',
        'info_umum': 'Pengumuman'
    };

    // Update real-time clock in phone mockup
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const timeStr = hours + ':' + minutes;
        const phoneClock = document.getElementById('phone-clock');
        const phoneLockClock = document.getElementById('phone-lock-clock');
        if (phoneClock) phoneClock.textContent = timeStr;
        if (phoneLockClock) phoneLockClock.textContent = timeStr;
    }
    updateClock();
    setInterval(updateClock, 30000);

    // Sync title preview & counter
    function syncJudul() {
        const val = inputJudul.value.trim();
        counterJudul.textContent = inputJudul.value.length + ' / 60';
        if (val) {
            previewTitle.textContent = val;
        } else {
            previewTitle.textContent = 'Judul Notifikasi Anda Muncul Disini';
        }
    }

    // Sync body preview & counter
    function syncIsi() {
        const val = inputIsi.value.trim();
        counterIsi.textContent = inputIsi.value.length + ' / 200';
        if (val) {
            previewBody.textContent = val;
        } else {
            previewBody.textContent = 'Isi pesan push notifikasi akan ditampilkan dengan rapi di sini persis seperti di ponsel pelanggan...';
        }
    }

    // Sync version
    function syncVersion() {
        const val = inputVersi.value.trim();
        if (inputTipe.value === 'update_aplikasi' && val) {
            previewUpdateChip.style.display = 'block';
            previewVersionText.textContent = 'Versi ' + val;
        } else {
            previewUpdateChip.style.display = 'none';
        }
    }

    // Listeners
    inputJudul.addEventListener('input', syncJudul);
    inputIsi.addEventListener('input', syncIsi);
    if (inputVersi) inputVersi.addEventListener('input', syncVersion);

    // Category Card Selection
    categoryCards.forEach(card => {
        card.addEventListener('click', function() {
            categoryCards.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            const val = this.getAttribute('data-value');
            inputTipe.value = val;

            previewCategoryPill.textContent = categoryLabels[val] || 'Pengumuman';

            if (val === 'update_aplikasi') {
                fieldUpdateDetails.style.display = 'block';
                inputVersi.required = true;
                inputLink.required = true;
                syncVersion();
            } else {
                fieldUpdateDetails.style.display = 'none';
                inputVersi.required = false;
                inputLink.required = false;
                previewUpdateChip.style.display = 'none';
            }
        });
    });

    // Target Card Selection
    targetCards.forEach(card => {
        card.addEventListener('click', function() {
            targetCards.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            inputTarget.value = this.getAttribute('data-value');
        });
    });

    // Template Chip clicks
    templateChips.forEach(chip => {
        chip.addEventListener('click', function() {
            const tipe = this.getAttribute('data-tipe');
            const judul = this.getAttribute('data-judul');
            const isi = this.getAttribute('data-isi');

            // Select matching category
            const matchCard = document.querySelector('#group-kategori .choice-card[data-value="' + tipe + '"]');
            if (matchCard) matchCard.click();

            // Set values
            inputJudul.value = judul;
            inputIsi.value = isi;

            if (tipe === 'update_aplikasi' && inputVersi && !inputVersi.value) {
                inputVersi.value = '1.3.0';
                if (inputLink && !inputLink.value) {
                    inputLink.value = 'https://play.google.com/store/apps/details?id=com.trolia.customer';
                }
            }

            syncJudul();
            syncIsi();
            syncVersion();
        });
    });

    // Toggle Preview Expanded / Compact
    btnCompact.addEventListener('click', function() {
        btnCompact.classList.add('active');
        btnExpanded.classList.remove('active');
        previewBody.classList.remove('expanded');
    });
    btnExpanded.addEventListener('click', function() {
        btnExpanded.classList.add('active');
        btnCompact.classList.remove('active');
        previewBody.classList.add('expanded');
    });

    // Initial triggers
    syncJudul();
    syncIsi();
    syncVersion();
})();
</script>
@endsection
