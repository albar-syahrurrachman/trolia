@extends('admin.layouts.app')

@section('title', 'Detail Pengiriman Kurir')

@section('content')

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-700 mb-1" style="color:#1a1a1a;">Detail Pengiriman Kurir</h4>
        <div class="d-flex align-items-center gap-2">
            @php
                $statusMap = [
                    'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi', 'style' => 'background:#FFF8E1;color:#F57F17;'],
                    'diterima' => ['label' => 'Diterima', 'style' => 'background:#E8F5E9;color:#2DB523;'],
                    'ditolak' => ['label' => 'Ditolak', 'style' => 'background:#FFEBEE;color:#DC3545;'],
                    'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'style' => 'background:#E3F2FD;color:#1565C0;'],
                    'tiba' => ['label' => 'Tiba di Lokasi', 'style' => 'background:#D0E8FF;color:#0D47A1;'],
                    'selesai' => ['label' => 'Selesai', 'style' => 'background:#E8F5E9;color:#1B5E20;'],
                ];
                $statusLabel = $statusMap[$kurir->status] ?? ['label' => 'Tidak diketahui', 'style' => 'background:#999;color:#fff;'];
            @endphp
            <span id="js-kurir-status-badge" class="badge px-3 py-2" style="font-size:13px; border-radius:20px; {{ $statusLabel['style'] }}">
                {{ $statusLabel['label'] }}
            </span>
        </div>
    </div>
    <a href="/admin/kurir" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="row g-4">

    {{-- ── Kolom Kiri --}}
    <div class="col-lg-8">

        {{-- Informasi Kurir --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-person-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Informasi Kurir</h6>
                </div>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <p class="text-muted mb-1" style="font-size:12px;">Nama</p>
                        <p class="fw-600 mb-0">{{ $kurir->kurir->name ?? '-' }}</p>
                    </div>
                    <div class="col-sm-4">
                        <p class="text-muted mb-1" style="font-size:12px;">Email</p>
                        <p class="fw-600 mb-0">{{ $kurir->kurir->email ?? '-' }}</p>
                    </div>
                    <div class="col-sm-4">
                        <p class="text-muted mb-1" style="font-size:12px;">WhatsApp</p>
                        <p class="fw-600 mb-0">{{ format_phone_local($kurir->kurir->whatsapp) }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Informasi Pesanan --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-receipt-cutoff" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Informasi Pesanan</h6>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <p class="text-muted mb-1" style="font-size:12px;">ID Pesanan</p>
                        <p class="fw-600 mb-0">
                            <a href="/admin/pesanan/{{ $kurir->pesanan->id }}" class="text-decoration-none" style="color:#1a1a1a;">{{ $kurir->pesanan->nomor_transaksi ?? '-' }}</a>
                        </p>
                    </div>
                    <div class="col-sm-6">
                        <p class="text-muted mb-1" style="font-size:12px;">Status Pesanan</p>
                        <p class="fw-600 mb-0" id="js-pesanan-status">{{ ucfirst($kurir->pesanan->status ?? '-') }}</p>
                    </div>
                </div>
                <div class="mt-3">
                    <p class="text-muted mb-1" style="font-size:12px;">Alamat Pengiriman</p>
                    <p class="mb-0" style="font-size:14px;line-height:1.6;">{{ remove_plus_codes_from_address($kurir->pesanan->alamat_pengiriman ?? '-') }}</p>
                </div>
                <div class="mt-3">
                    <p class="text-muted mb-1" style="font-size:12px;">Total Harga</p>
                    <p class="fw-bold mb-0">Rp {{ number_format($kurir->pesanan->total_harga ?? 0, 0, ',', '.') }}</p>
                </div>
                <a href="/admin/pesanan/{{ $kurir->pesanan->id }}" class="btn btn-sm btn-outline-secondary mt-4" style="border-radius:10px;">
                    Lihat Detail Pesanan Lengkap
                </a>
            </div>
        </div>

        {{-- Catatan Pengiriman --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-chat-square-text-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Catatan Pengiriman</h6>
                </div>
                <div id="js-pengiriman-catatan">
                    @if($kurir->catatan)
                        <p class="mb-0" style="font-size:14px;line-height:1.7;">{{ $kurir->catatan }}</p>
                    @else
                        <p class="text-muted mb-0" style="font-size:14px;">Belum ada catatan</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Foto Bukti Pengiriman --}}
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-camera-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Foto Bukti Pengiriman</h6>
                </div>
                <div id="js-pengiriman-foto-bukti">
                    @if(!empty($kurir->foto_bukti))
                        <a href="{{ asset('storage/' . $kurir->foto_bukti) }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ asset('storage/' . $kurir->foto_bukti) }}"
                                 alt="Foto bukti pengiriman"
                                 style="border-radius:10px; max-height:300px; object-fit:cover; width:100%;">
                        </a>
                    @else
                        <p class="text-muted mb-0" style="font-size:14px;">Belum ada foto bukti</p>
                    @endif
                </div>
            </div>
        </div>

    </div>

    {{-- ── Kolom Kanan --}}
    <div class="col-lg-4">

        {{-- Riwayat Waktu --}}
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-clock-history" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Riwayat Waktu</h6>
                </div>
                <div class="mb-3">
                    <p class="text-muted mb-1" style="font-size:12px;">Ditugaskan</p>
                    <p class="fw-600 mb-0">{{ \Carbon\Carbon::parse($kurir->created_at)->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') }}</p>
                </div>
                <div>
                    <p class="text-muted mb-1" style="font-size:12px;">Terakhir Diupdate</p>
                    <p class="fw-600 mb-0" id="js-kurir-updated-at">{{ \Carbon\Carbon::parse($kurir->updated_at)->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') }}</p>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
(function() {
    let lastDataString = null;

    async function refreshDetailPengiriman() {
        try {
            const response = await fetch('{{ route("admin.kurir.show-data", $kurir->id) }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();
            const newDataString = JSON.stringify(data);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                updateDetailPengiriman(data);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function updateDetailPengiriman(data) {
        const statusBadge = document.getElementById('js-kurir-status-badge');
        const pesananStatus = document.getElementById('js-pesanan-status');
        const catatanContainer = document.getElementById('js-pengiriman-catatan');
        const fotoContainer = document.getElementById('js-pengiriman-foto-bukti');
        const updatedAt = document.getElementById('js-kurir-updated-at');

        if (statusBadge) {
            statusBadge.textContent = data.status_label || 'Tidak diketahui';
            statusBadge.setAttribute('style', 'font-size:13px; border-radius:20px; ' + (data.status_style || 'background:#999;color:#fff;'));
        }

        if (pesananStatus) {
            pesananStatus.textContent = data.pesanan_status || '-';
        }

        if (catatanContainer) {
            if (data.catatan) {
                catatanContainer.innerHTML = '<p class="mb-0" style="font-size:14px;line-height:1.7;">' + escapeHtml(data.catatan) + '</p>';
            } else {
                catatanContainer.innerHTML = '<p class="text-muted mb-0" style="font-size:14px;">Belum ada catatan</p>';
            }
        }

        if (fotoContainer) {
            if (data.foto_bukti_url) {
                fotoContainer.innerHTML = '<a href="' + data.foto_bukti_url + '" target="_blank" rel="noopener noreferrer">' +
                    '<img src="' + data.foto_bukti_url + '" alt="Foto bukti pengiriman" style="border-radius:10px; max-height:300px; object-fit:cover; width:100%;">' +
                    '</a>';
            } else {
                fotoContainer.innerHTML = '<p class="text-muted mb-0" style="font-size:14px;">Belum ada foto bukti</p>';
            }
        }

        if (updatedAt) {
            updatedAt.textContent = data.updated_at || '-';
        }
    }

    setInterval(refreshDetailPengiriman, 10000);
})();
</script>

@endsection
