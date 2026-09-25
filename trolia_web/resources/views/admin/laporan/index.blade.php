@extends('admin.layouts.app')
@php
    $isKantin = ($kategoriLaporan ?? null) === 'Kantin';
    $laporanTitle = $isKantin ? 'Laporan Kantin' : 'Laporan Bisnis';
    $laporanRoute = $isKantin ? 'admin.laporan-kantin' : 'admin.laporan';
    $laporanDataRoute = $isKantin ? 'admin.laporan-kantin.data' : 'admin.laporan.data';
    $laporanExcelRoute = $isKantin ? 'admin.laporan-kantin.export.excel' : 'admin.laporan.export.excel';
    $laporanPdfRoute = $isKantin ? 'admin.laporan-kantin.export.pdf' : 'admin.laporan.export.pdf';
@endphp
@section('title', $laporanTitle)
@section('content')

<style>
    .laporan-table { border-collapse: collapse; width: 100%; }
    .laporan-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .laporan-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .laporan-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .laporan-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .laporan-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .laporan-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .card-header-custom {
        background: #fff;
        border-bottom: 2px solid #2DB523;
        padding: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .card-header-custom h5 {
        color: #1a1a2e;
        font-weight: 700;
        margin: 0;
    }
    .card-header-custom h5 i {
        color: #2DB523;
    }

    /* === Section label === */
    .kpi-section-label {
        font-size: 12.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #999;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .kpi-section-label .dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    /* === KPI Cards === */
    .kpi-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        height: 100%;
    }
    .kpi-card.kpi-total {
        border: 1.5px dashed #d8d8e0;
    }
    .kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
        color: #fff;
    }
    .kpi-label {
        font-size: 12.5px;
        color: #888;
        margin: 0 0 4px 0;
        font-weight: 500;
    }
    .kpi-value {
        font-size: 18px;
        font-weight: 700;
        color: #1a1a2e;
        margin: 0;
        white-space: nowrap;
    }

    /* === Export Buttons === */
    .btn-export {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        border: none;
        cursor: pointer;
    }
    .btn-export-excel { background: #1D6F42; color: #fff; }
    .btn-export-excel:hover { background: #165733; color: #fff; }
    .btn-export-pdf { background: #D93025; color: #fff; }
    .btn-export-pdf:hover { background: #b3261e; color: #fff; }

    /* === Filter bulan === */
    .filter-bulan select {
        border: 1px solid #e0e0e6;
        border-radius: 8px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
        color: #1a1a2e;
        background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%232DB523' d='M1 1l5 5 5-5'/%3E%3C/svg%3E") no-repeat right 14px center;
        appearance: none;
        -webkit-appearance: none;
        padding-right: 34px;
        cursor: pointer;
    }
    .filter-bulan select:focus {
        outline: none;
        border-color: #2DB523;
    }

    /* === Top 5 Barang - redesign === */
    .barang-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px 20px;
        border-bottom: 1px solid #f2f2f5;
        transition: background 0.15s;
    }
    .barang-item:last-child { border-bottom: none; }
    .barang-item:hover { background: #FAFDFA; }

    .barang-thumb-wrap {
        position: relative;
        width: 46px;
        height: 46px;
        flex-shrink: 0;
    }
    .barang-thumb {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        object-fit: cover;
        display: block;
        background: #f0f0f3;
        border: 1px solid #eee;
    }
    .barang-thumb-placeholder {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        background: #f0f0f3;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #bbb;
        font-size: 18px;
        border: 1px solid #eee;
    }
    .rank-badge {
        position: absolute;
        bottom: -6px;
        right: -6px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 10px;
        color: #fff;
        border: 2px solid #fff;
    }
    .rank-1 { background: linear-gradient(135deg, #FFD700, #E6A817); }
    .rank-2 { background: linear-gradient(135deg, #C7CDD6, #9AA2AE); }
    .rank-3 { background: linear-gradient(135deg, #E4A672, #C97F3F); }
    .rank-other { background: #2DB523; }

    .barang-info { flex: 1; min-width: 0; }
    .barang-nama {
        font-weight: 700;
        font-size: 14px;
        color: #1a1a2e;
        margin: 0 0 6px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .barang-progress-track {
        width: 100%;
        height: 6px;
        background: #f0f0f3;
        border-radius: 4px;
        overflow: hidden;
    }
    .barang-progress-fill {
        height: 100%;
        border-radius: 4px;
        background: linear-gradient(90deg, #2DB523, #4ED13D);
    }
    .barang-terjual {
        text-align: right;
        flex-shrink: 0;
        min-width: 70px;
    }
    .barang-terjual .angka {
        font-size: 17px;
        font-weight: 800;
        color: #2DB523;
        display: block;
        line-height: 1.1;
    }
    .barang-terjual .satuan {
        font-size: 10.5px;
        color: #aaa;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .transaksi-table { border-collapse: collapse; width: 100%; }
    .transaksi-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .transaksi-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .transaksi-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .transaksi-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .transaksi-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .transaksi-table td {
        padding: 13px 16px !important;
        vertical-align: top !important;
        font-size: 13.5px !important;
        border: none !important;
    }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">{{ $laporanTitle }}</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Analisis penjualan dan pendapatan {{ $isKantin ? 'produk Kantin' : 'Trolia' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route($laporanExcelRoute, ['bulan' => $bulanIni]) }}" class="btn-export btn-export-excel">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
        <a href="{{ route($laporanPdfRoute, ['bulan' => $bulanIni]) }}" class="btn-export btn-export-pdf">
            <i class="bi bi-file-earmark-pdf"></i> Export PDF
        </a>
    </div>
</div>

{{-- Filter Bulan & Tahun --}}
<div class="filter-bulan mb-4 d-flex align-items-center flex-wrap gap-2">
    <label style="font-size:12.5px;color:#888;font-weight:600;margin-right:2px;">
        <i class="bi bi-calendar3" style="color:#2DB523;margin-right:4px;"></i>Lihat data periode:
    </label>
    <form method="GET" action="{{ route($laporanRoute) }}" id="formFilterBulan" class="d-flex gap-2">
        <select name="filterBulan" id="filterBulan" onchange="submitFilterBulan()">
            @foreach($daftarBulan as $angka => $nama)
                <option value="{{ $angka }}" {{ $angka === $bulanAktifAngka ? 'selected' : '' }}>
                    {{ $nama }}
                </option>
            @endforeach
        </select>
        <select name="filterTahun" id="filterTahun" onchange="submitFilterBulan()">
            @foreach($daftarTahun as $tahun)
                <option value="{{ $tahun }}" {{ $tahun === $tahunAktif ? 'selected' : '' }}>
                    {{ $tahun }}
                </option>
            @endforeach
        </select>
        {{-- Field tersembunyi yang benar-benar dikirim ke server, formatnya YYYY-MM --}}
        <input type="hidden" name="bulan" id="bulanGabungan" value="{{ $bulanIni }}">
    </form>
</div>

<script>
    function submitFilterBulan() {
        const bulan = document.getElementById('filterBulan').value;
        const tahun = document.getElementById('filterTahun').value;
        document.getElementById('bulanGabungan').value = tahun + '-' + bulan;
        document.getElementById('formFilterBulan').submit();
    }
</script>

{{-- KPI: Bulan Terpilih --}}
<div class="kpi-section-label">
    <span class="dot" style="background:#2DB523;"></span> {{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#2DB523;"><i class="bi bi-cash-stack"></i></div>
            <div>
                <p class="kpi-label">Pemasukan</p>
                <p class="kpi-value" id="js-pendapatan-bulan-ini">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#D93025;"><i class="bi bi-wallet2"></i></div>
            <div>
                <p class="kpi-label">Pengeluaran</p>
                <p class="kpi-value" id="js-total-pengeluaran-bulan-ini">Rp {{ number_format($totalPengeluaranBulanIni ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:#4B9BFF;"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <p class="kpi-label">Laba Bersih</p>
                <p class="kpi-value" id="js-laba-bersih-bulan-ini">Rp {{ number_format($labaBersihBulanIni ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
</div>

{{-- KPI: Total Keseluruhan --}}
<div class="kpi-section-label">
    <span class="dot" style="background:#999;"></span> Total Keseluruhan (Sepanjang Waktu)
</div>
<div style="display: flex; gap: 1rem; margin-bottom: 1rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="kpi-card kpi-total">
            <div class="kpi-icon" style="background:#6c757d;"><i class="bi bi-cash-stack"></i></div>
            <div>
                <p class="kpi-label">Total Pemasukan</p>
                <p class="kpi-value" id="js-total-pendapatan-keseluruhan">Rp {{ number_format($totalPendapatanKeseluruhan, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="kpi-card kpi-total">
            <div class="kpi-icon" style="background:#6c757d;"><i class="bi bi-wallet2"></i></div>
            <div>
                <p class="kpi-label">Total Pengeluaran</p>
                <p class="kpi-value" id="js-total-pengeluaran-keseluruhan">Rp {{ number_format($totalPengeluaranKeseluruhan, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="kpi-card kpi-total">
            <div class="kpi-icon" style="background:#198754;"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <p class="kpi-label">Total Laba Bersih</p>
                <p class="kpi-value" id="js-total-laba-bersih-all-time">Rp {{ number_format($totalLabaBersihAllTime, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
</div>
<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="kpi-card kpi-total">
            <div class="kpi-icon" style="background:#0d6efd;"><i class="bi bi-wallet2"></i></div>
            <div>
                <p class="kpi-label">Total Pendapatan COD</p>
                <p class="kpi-value" id="js-total-pendapatan-keseluruhan-cod">Rp {{ number_format($totalCOD ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="kpi-card kpi-total">
            <div class="kpi-icon" style="background:#198754;"><i class="bi bi-cash-stack"></i></div>
            <div>
                <p class="kpi-label">Total Pendapatan Cash (Tunai Langsung)</p>
                <p class="kpi-value" id="js-total-pendapatan-keseluruhan-cash">Rp {{ number_format($totalCash ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div style="flex: 1; min-width: 0;">
        <div class="kpi-card kpi-total">
            <div class="kpi-icon" style="background:#fd7e14;"><i class="bi bi-bank"></i></div>
            <div>
                <p class="kpi-label">Total Pendapatan Transfer Manual</p>
                <p class="kpi-value" id="js-total-pendapatan-keseluruhan-transfer">Rp {{ number_format($totalTransfer ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
</div>

{{-- Top 5 Produk Terlaris (redesign) --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    <div class="card-header-custom">
        <h5><i class="bi bi-fire" style="margin-right:8px;"></i>Top 5 Produk Terlaris</h5>
        <span style="font-size:11.5px;color:#aaa;font-weight:600;">{{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}</span>
    </div>
    <div class="card-body" style="padding:0;" id="js-top-barang-container">
        @if($topBarang->isEmpty())
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <p style="font-size:14px;margin:0;">Tidak ada penjualan pada periode ini.</p>
            </div>
        @else
            @foreach($topBarang as $index => $item)
                @php
                    $rank = $index + 1;
                    $rankClass = match(true) {
                        $rank === 1 => 'rank-1',
                        $rank === 2 => 'rank-2',
                        $rank === 3 => 'rank-3',
                        default => 'rank-other',
                    };
                    $persentase = $maxTerjual > 0 ? round(($item->total_terjual / $maxTerjual) * 100) : 0;
                @endphp
                <div class="barang-item">
                    <div class="barang-thumb-wrap">
                        @if($item->barang && $item->barang->foto)
                            <img
                                src="{{ asset('storage/' . $item->barang->foto) }}"
                                alt="{{ $item->barang->nama }}"
                                class="barang-thumb"
                                onerror="this.onerror=null;this.replaceWith(Object.assign(document.createElement('div'), {className:'barang-thumb-placeholder', innerHTML:'<i class=\'bi bi-box-seam\'></i>'}));"
                            >
                        @else
                            <div class="barang-thumb-placeholder"><i class="bi bi-box-seam"></i></div>
                        @endif
                        <div class="rank-badge {{ $rankClass }}">{{ $rank }}</div>
                    </div>
                    <div class="barang-info">
                        <p class="barang-nama">{{ $item->barang->nama ?? 'Tidak diketahui' }}</p>
                        <div class="barang-progress-track">
                            <div class="barang-progress-fill" style="width: {{ $persentase }}%;"></div>
                        </div>
                    </div>
                    <div class="barang-terjual">
                        <span class="angka">{{ $item->total_terjual }}</span>
                        <span class="satuan">Terjual</span>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

{{--
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;margin-top:24px;">
    <div class="card-header-custom">
        <h5><i class="bi bi-receipt" style="margin-right:8px;"></i>Daftar Transaksi</h5>
        <span style="font-size:11.5px;color:#aaa;font-weight:600;">{{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}</span>
    </div>
    <div class="card-body">
        <div style="max-height:400px;overflow-y:auto;">
            @if($daftarTransaksi->isEmpty())
                <div style="text-align:center;padding:40px 0;color:#aaa;">
                    <p style="font-size:14px;margin:0;">Tidak ada transaksi pada periode ini.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="transaksi-table">
                        <thead>
                            <tr>
                                <th style="width:140px;">No. Transaksi</th>
                                <th style="width:150px;">Tanggal</th>
                                <th style="width:180px;">Nama</th>
                                <th style="width:150px;">No. Telepon</th>
                                <th>Alamat</th>
                                <th style="width:150px; text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($daftarTransaksi as $item)
                                <tr>
                                    <td>{{ $item['nomor_transaksi'] }}</td>
                                    <td>{{ $item['tanggal'] }}</td>
                                    <td>{{ $item['nama'] }}</td>
                                    <td>{{ $item['telepon'] }}</td>
                                    <td>{{ $item['alamat'] }}</td>
                                    <td style="text-align:right;font-weight:700;color:#1a1a2e;">Rp {{ number_format($item['total'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
--}}

<script>
(function() {
    let lastDataString = null;

    function formatRupiah(value) {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    }

    function formatNumber(value) {
        return Math.round(value).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function rankClass(rank) {
        if (rank === 1) return 'rank-1';
        if (rank === 2) return 'rank-2';
        if (rank === 3) return 'rank-3';
        return 'rank-other';
    }

    function renderTopBarang(topBarang) {
        const container = document.getElementById('js-top-barang-container');
        if (!container) return;

        if (topBarang.length === 0) {
            container.innerHTML = `
                <div style="text-align:center;padding:40px 0;color:#aaa;">
                    <p style="font-size:14px;margin:0;">Tidak ada penjualan pada periode ini.</p>
                </div>
            `;
            return;
        }

        let html = '';
        topBarang.forEach(function(item) {
            const thumbHtml = item.foto
                ? `<img src="${item.foto}" alt="${escapeHtml(item.nama)}" class="barang-thumb">`
                : `<div class="barang-thumb-placeholder"><i class="bi bi-box-seam"></i></div>`;

            html += `
                <div class="barang-item">
                    <div class="barang-thumb-wrap">
                        ${thumbHtml}
                        <div class="rank-badge ${rankClass(item.rank)}">${item.rank}</div>
                    </div>
                    <div class="barang-info">
                        <p class="barang-nama">${escapeHtml(item.nama)}</p>
                        <div class="barang-progress-track">
                            <div class="barang-progress-fill" style="width: ${item.persentase}%;"></div>
                        </div>
                    </div>
                    <div class="barang-terjual">
                        <span class="angka">${item.total_terjual}</span>
                        <span class="satuan">Terjual</span>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }

    async function refreshLaporan() {
        const filterBulan = document.getElementById('filterBulan');
        const filterTahun = document.getElementById('filterTahun');
        if (document.activeElement === filterBulan || document.activeElement === filterTahun) return;

        try {
            const bulanAktif = document.getElementById('bulanGabungan').value;
            const response = await fetch(`{{ route($laporanDataRoute) }}?bulan=${bulanAktif}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();

            const newDataString = JSON.stringify(data);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;

                const elPendapatanBulanIni = document.getElementById('js-pendapatan-bulan-ini');
                if (elPendapatanBulanIni) elPendapatanBulanIni.textContent = formatRupiah(data.pendapatanBulanIni);

                const elTotalPesananBulanIni = document.getElementById('js-total-pesanan-bulan-ini');
                if (elTotalPesananBulanIni) elTotalPesananBulanIni.textContent = formatNumber(data.totalPesananBulanIni);

                const elBarangTerlarisBulanIni = document.getElementById('js-barang-terlaris-bulan-ini');
                if (elBarangTerlarisBulanIni) elBarangTerlarisBulanIni.textContent = data.barangTerlarisBulanIni;

                const elTotalPendapatanKeseluruhan = document.getElementById('js-total-pendapatan-keseluruhan');
                if (elTotalPendapatanKeseluruhan) elTotalPendapatanKeseluruhan.textContent = formatRupiah(data.totalPendapatanKeseluruhan);

                const elTotalPendapatanCod = document.getElementById('js-total-pendapatan-keseluruhan-cod');
                if (elTotalPendapatanCod) elTotalPendapatanCod.textContent = formatRupiah(data.totalCOD || 0);

                    const elTotalLabaBersihAllTime = document.getElementById('js-total-laba-bersih-all-time');
                    if (elTotalLabaBersihAllTime) elTotalLabaBersihAllTime.textContent = formatRupiah(data.totalLabaBersihAllTime || 0);

                const elTotalPendapatanCash = document.getElementById('js-total-pendapatan-keseluruhan-cash');
                if (elTotalPendapatanCash) elTotalPendapatanCash.textContent = formatRupiah(data.totalCash || 0);

                const elTotalPendapatanTransfer = document.getElementById('js-total-pendapatan-keseluruhan-transfer');
                if (elTotalPendapatanTransfer) elTotalPendapatanTransfer.textContent = formatRupiah(data.totalTransfer || 0);

                const elTotalPesananKeseluruhan = document.getElementById('js-total-pesanan-keseluruhan');
                if (elTotalPesananKeseluruhan) elTotalPesananKeseluruhan.textContent = formatNumber(data.totalPesananKeseluruhan);

                const elBarangTerlarisKeseluruhan = document.getElementById('js-barang-terlaris-keseluruhan');
                if (elBarangTerlarisKeseluruhan) elBarangTerlarisKeseluruhan.textContent = data.barangTerlarisKeseluruhan;

                renderTopBarang(data.topBarang);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshLaporan, 10000);
})();
</script>

@endsection