<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan {{ ($kategoriLaporan ?? null) === 'Kantin' ? 'Kantin' : 'Bisnis' }} Trolia</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1a1a2e;
            margin: 0;
            padding: 0;
        }

        /* ===== COVER HEADER ===== */
        .cover {
            width: 100%;
            background: #1E8E3E;
            color: #ffffff;
            padding: 18px 28px 14px 28px;
        }
        .cover .brand {
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0 0 2px 0;
        }
        .cover .subbrand {
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 10px 0;
        }
        .cover table.meta { width: 100%; border-collapse: collapse; }
        .cover table.meta td {
            font-size: 9.5px;
            color: #ffffff;
            padding: 1px 0;
            width: 50%;
        }

        .content { padding: 18px 28px 18px 28px; }

        /* ===== SECTION TITLE ===== */
        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1E8E3E;
            border-bottom: 2px solid #1E8E3E;
            padding-bottom: 4px;
            margin: 18px 0 10px 0;
        }
        .section-title.first { margin-top: 4px; }

        /* ===== KPI CARDS ===== */
        table.kpi-grid { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 4px; }
        table.kpi-grid td.kpi-cell { padding: 3px; vertical-align: top; }
        .kpi-card-box {
            background: #EAF6EC;
            border: 1px solid #DADCE0;
            padding: 8px 10px;
        }
        .kpi-label {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #6B7280;
            margin: 0 0 3px 0;
        }
        .kpi-value {
            font-size: 15px;
            font-weight: bold;
            color: #1E8E3E;
            margin: 0;
        }

        /* ===== TABEL PRODUK ===== */
        table.produk { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.produk th {
            background: #1E8E3E;
            color: #fff;
            text-align: left;
            padding: 7px 10px;
            font-size: 10px;
            font-weight: bold;
        }
        table.produk td {
            padding: 7px 10px;
            border-bottom: 1px solid #EEEEEE;
            font-size: 10.5px;
        }
        table.produk tbody tr.zebra td { background: #F7F7F9; }
        table.produk td.rank { font-weight: bold; text-align: center; width: 40px; }
        table.produk td.jumlah { text-align: center; width: 100px; font-weight: bold; }
        .rank-1 { color: #D4A017; }
        .rank-2 { color: #9AA2AE; }
        .rank-3 { color: #B0703A; }
        .rank-other { color: #1E8E3E; }

        /* ===== TABEL TRANSAKSI ===== */
        table.transaksi { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.transaksi th {
            background: #1E8E3E;
            color: #fff;
            text-align: left;
            padding: 7px 10px;
            font-size: 9.5px;
            font-weight: bold;
        }
        table.transaksi td {
            padding: 7px 10px;
            border-bottom: 1px solid #EEEEEE;
            font-size: 9.5px;
            vertical-align: top;
        }
        table.transaksi tbody tr.zebra td { background: #F7F7F9; }
        .kosong { text-align: center; color: #999; font-style: italic; padding: 16px 0; }

        /* ===== FOOTER (statis, di bawah konten, bukan fixed) ===== */
        .footer-static {
            margin-top: 24px;
            padding-top: 8px;
            border-top: 1px solid #E0E0E6;
            font-size: 8.5px;
            color: #9AA2AE;
        }
    </style>
</head>
<body>

    {{-- ===== COVER HEADER ===== --}}
    <div class="cover">
        <p class="brand">TROLIA</p>
            <p class="subbrand">LAPORAN {{ strtoupper($kategoriLaporan ?? 'BISNIS') }}</p>
        <table class="meta">
            <tr>
                <td>Periode Laporan: {{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}</td>
                <td>Tanggal Export: {{ now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td>Admin: {{ auth()->user()->name ?? 'Admin Trolia' }}</td>
                <td>Jam Export: {{ now()->format('H:i') }} WIB</td>
            </tr>
        </table>
    </div>

    <div class="content">

        {{-- ===== RINGKASAN KPI: BULAN TERPILIH ===== --}}
        <p class="section-title first">Ringkasan {{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}</p>
        <table class="kpi-grid">
            <tr>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Pendapatan</p>
                        <p class="kpi-value">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</p>
                    </div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Total Pesanan</p>
                        <p class="kpi-value">{{ number_format($totalPesananBulanIni, 0, ',', '.') }}</p>
                    </div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Barang Terlaris</p>
                        <p class="kpi-value" style="font-size:13px;">{{ $barangTerlarisBulanIni }}</p>
                    </div>
                </td>
            </tr>
        </table>

        {{-- ===== RINGKASAN KPI: TOTAL KESELURUHAN ===== --}}
        <p class="section-title">Total Keseluruhan (Sepanjang Waktu)</p>
        <table class="kpi-grid">
            <tr>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Total Pendapatan</p>
                        <p class="kpi-value">Rp {{ number_format($totalPendapatanKeseluruhan, 0, ',', '.') }}</p>
                    </div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Total Pendapatan COD</p>
                        <p class="kpi-value">Rp {{ number_format($totalPendapatanCod, 0, ',', '.') }}</p>
                    </div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Total Pendapatan Transfer Manual</p>
                        <p class="kpi-value">Rp {{ number_format($totalPendapatanTransfer, 0, ',', '.') }}</p>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Total Pesanan</p>
                        <p class="kpi-value">{{ number_format($totalPesananKeseluruhan, 0, ',', '.') }}</p>
                    </div>
                </td>
                <td class="kpi-cell">
                    <div class="kpi-card-box">
                        <p class="kpi-label">Barang Terlaris</p>
                        <p class="kpi-value" style="font-size:13px;">{{ $barangTerlarisKeseluruhan }}</p>
                    </div>
                </td>
                <td class="kpi-cell"></td>
            </tr>
        </table>

        {{-- ===== TOP 5 PRODUK ===== --}}
        <p class="section-title">Top 5 Produk Terlaris - {{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}</p>
        <table class="produk">
            <thead>
                <tr>
                    <th style="width:40px;">Rank</th>
                    <th>Nama Produk</th>
                    <th style="width:120px;">Jumlah Terjual</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topBarang as $index => $item)
                    @php
                        $rankClass = match(true) {
                            $index === 0 => 'rank-1',
                            $index === 1 => 'rank-2',
                            $index === 2 => 'rank-3',
                            default => 'rank-other',
                        };
                    @endphp
                    <tr class="{{ $index % 2 === 1 ? 'zebra' : '' }}">
                        <td class="rank {{ $rankClass }}">{{ $index + 1 }}</td>
                        <td>{{ $item->barang->nama ?? 'Tidak diketahui' }}</td>
                        <td class="jumlah">{{ number_format($item->total_terjual, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="kosong">Tidak ada penjualan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        {{-- ===== DAFTAR TRANSAKSI ===== --}}
        <p class="section-title">Daftar Transaksi - {{ \Carbon\Carbon::parse($bulanIni . '-01')->translatedFormat('F Y') }}</p>
        <table class="transaksi">
            <thead>
                <tr>
                    <th style="width:35px;">No</th>
                    <th style="width:110px;">No. Transaksi</th>
                    <th style="width:120px;">Tanggal</th>
                    <th style="width:120px;">Nama</th>
                    <th style="width:110px;">No. Telepon</th>
                    <th>Alamat</th>
                    <th style="width:110px;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftarTransaksi as $index => $item)
                    <tr class="{{ $index % 2 === 1 ? 'zebra' : '' }}">
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item['nomor_transaksi'] }}</td>
                        <td>{{ $item['tanggal'] }}</td>
                        <td>{{ $item['nama'] }}</td>
                        <td>{{ $item['telepon'] }}</td>
                        <td>{{ $item['alamat'] }}</td>
                        <td>Rp {{ number_format($item['total'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        {{-- ===== FOOTER ===== --}}
        <p class="footer-static">
            Laporan dibuat otomatis oleh Sistem Trolia &nbsp;|&nbsp;
            {{ now()->translatedFormat('d F Y') }}, {{ now()->format('H:i') }} WIB &nbsp;|&nbsp;
            Admin: {{ auth()->user()->name ?? 'Admin Trolia' }}
        </p>

    </div>

</body>
</html>