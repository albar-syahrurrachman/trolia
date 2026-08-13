@extends('admin.layouts.app')
@section('title', 'Daftar Pengiriman Kurir')
@section('content')

<style>
    .kurir-table { border-collapse: collapse; width: 100%; }
    .kurir-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .kurir-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .kurir-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .kurir-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .kurir-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .kurir-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .btn-detail {
        width: 32px; height: 32px; border-radius: 50%;
        background: #EEF2FF; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #4e73df; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-detail:hover { background: #4e73df; color: #fff; }
    .status-badge {
        border-radius: 20px; padding: 4px 12px;
        font-size: 11.5px; font-weight: 600;
        display: inline-block;
    }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Daftar Pengiriman Kurir</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua pengiriman kurir</p>
    </div>
    <div style="background:#E8F5E9;padding:8px 14px;border-radius:8px;font-size:13px;color:#2DB523;font-weight:600;">
        <i class="bi bi-truck"></i> Total: {{ $pengirimens->count() }} pengiriman
    </div>
</div>

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($pengirimens->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-truck" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Tidak ada data pengiriman.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="kurir-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>ID Pesanan</th>
                        <th>Status</th>
                        <th>Nama Kurir</th>
                        <th>Tanggal Ditugaskan</th>
                        <th style="width:50px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="js-kurir-tbody">
                    @foreach($pengirimens as $index => $pengiriman)
                        @php
                            $statusMap = [
                                'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi', 'style' => 'background:#FFF8E1;color:#F57F17;'],
                                'diterima' => ['label' => 'Diterima', 'style' => 'background:#E8F5E9;color:#2DB523;'],
                                'ditolak' => ['label' => 'Ditolak', 'style' => 'background:#FFEBEE;color:#DC3545;'],
                                'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'style' => 'background:#E3F2FD;color:#1565C0;'],
                                'tiba' => ['label' => 'Tiba di Lokasi', 'style' => 'background:#D0E8FF;color:#0D47A1;'],
                                'selesai' => ['label' => 'Selesai', 'style' => 'background:#E8F5E9;color:#1B5E20;'],
                            ];
                            $currentStatus = $statusMap[$pengiriman->status] ?? ['label' => 'Tidak diketahui', 'style' => 'background:#999;color:#fff;'];
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td style="font-weight:600;color:#1a1a2e;">{{ $pengiriman->pesanan->nomor_transaksi ?? '-' }}</td>
                            <td>
                                <span class="status-badge" style="{{ $currentStatus['style'] }}">
                                    {{ $currentStatus['label'] }}
                                </span>
                            </td>
                            <td style="color:#666;">
                                {{ $pengiriman->kurir->name ?? '-' }}
                            </td>
                            <td style="color:#888;font-size:13px;">{{ optional($pengiriman->created_at)->format('d M Y, H:i') }}</td>
                            <td>
                                <a href="/admin/kurir/{{ $pengiriman->id }}" class="btn-detail" title="Detail">
                                    <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 18px;"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<script>
(function() {
    let lastDataString = null;

    const statusStyleMap = {
        'menunggu_konfirmasi': 'background:#FFF8E1;color:#F57F17;',
        'diterima': 'background:#E8F5E9;color:#2DB523;',
        'ditolak': 'background:#FFEBEE;color:#DC3545;',
        'menuju_lokasi': 'background:#E3F2FD;color:#1565C0;',
        'tiba': 'background:#D0E8FF;color:#0D47A1;',
        'selesai': 'background:#E8F5E9;color:#1B5E20;',
    };

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderRows(pengirimens) {
        const tbody = document.getElementById('js-kurir-tbody');
        if (!tbody) return;

        if (pengirimens.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        pengirimens.forEach(function(p, index) {
            const style = statusStyleMap[p.status] || 'background:#999;color:#fff;';
            html += `
                <tr>
                    <td>${index + 1}</td>
                    <td style="font-weight:600;color:#1a1a2e;">${escapeHtml(p.nomor_transaksi)}</td>
                    <td>
                        <span class="status-badge" style="${style}">
                            ${escapeHtml(p.status_label)}
                        </span>
                    </td>
                    <td style="color:#666;">${escapeHtml(p.nama_kurir)}</td>
                    <td style="color:#888;font-size:13px;">${escapeHtml(p.created_at)}</td>
                    <td>
                        <a href="/admin/kurir/${p.id}" class="btn-detail" title="Detail">
                            <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 18px;"></i>
                        </a>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    async function refreshKurir() {
        try {
            const response = await fetch('{{ route("admin.kurir.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const pengirimens = await response.json();

            const newDataString = JSON.stringify(pengirimens);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(pengirimens);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshKurir, 10000);
})();
</script>

@endsection