<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Invoice {{ $pesanan->nomor_transaksi }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1f1f1f;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        .page {
            width: 100%;
            padding: 0;
            margin: 0;
        }

        .receipt {
            width: 100%;
            max-width: 380px;
            margin: 0 auto;
            padding: 18px 14px 20px;
            background: #ffffff;
        }

        .center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #6b7280; }
        .green { color: #2DB523; }

        .brand-wrap {
            margin-bottom: 8px;
        }

        .logo {
            max-width: 100px;
            height: auto;
            display: block;
            margin: 0 auto 8px;
        }

        .logo-fallback {
            font-size: 26px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #2DB523;
            margin: 0 0 8px;
        }

        .shop-name {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
        }

        .shop-info {
            font-size: 9px;
            color: #6b7280;
            line-height: 1.4;
            margin: 2px 0 0;
        }

        .divider {
            border-top: 1px dashed #c7c7c7;
            margin: 12px 0;
        }

        .title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.7px;
            margin: 0 0 10px;
            text-transform: uppercase;
        }

        .meta {
            width: 100%;
            margin: 0 0 8px;
        }

        .meta-row {
            display: block;
            margin-bottom: 4px;
            font-size: 10px;
            line-height: 1.4;
        }

        .meta-label {
            display: inline-block;
            width: 115px;
            color: #4b5563;
            vertical-align: top;
        }

        .meta-value {
            display: inline-block;
            font-weight: bold;
            color: #1f1f1f;
            vertical-align: top;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 8px;
        }

        .items-table th,
        .items-table td {
            width: 45%;
        }

        .items-table th.col-qty,
        .items-table td.col-qty {
            width: 25%;
        }

        .items-table th.col-price,
        .items-table td.col-price {
            width: 30%;
        }

        .items-table th {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #111827;
            padding-bottom: 4px;
            text-align: left;
        }

        .items-table th.col-qty { text-align: center; }
        .items-table th.col-price { text-align: right; }

        .items-table td {
            font-size: 10px;
            padding: 3px 0;
            vertical-align: top;
        }

        .items-table td.col-qty { text-align: center; }
        .items-table td.col-price { text-align: right; }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .totals-table td {
            font-size: 10px;
            padding: 3px 0;
            color: #1f1f1f;
        }

        .totals-table td.total-label {
            color: #4b5563;
            text-align: left;
        }

        .totals-table td.total-value {
            text-align: right;
        }

        .totals-table tr.grand td {
            padding-top: 10px;
            font-size: 16px;
            font-weight: bold;
            color: #2DB523;
            border-top: 1px dashed #c7c7c7;
        }

        .thank-box {
            margin-top: 12px;
            border: 1px solid #E0E0E0;
            border-radius: 12px;
            padding: 10px 10px 8px;
            text-align: center;
            background: #ffffff;
        }

        .thank-icon {
            font-size: 18px;
            display: block;
            margin-bottom: 4px;
        }

        .thank-text {
            font-size: 10px;
            font-weight: bold;
            line-height: 1.4;
            margin: 0;
        }

        .thank-note {
            font-size: 8px;
            color: #6b7280;
            line-height: 1.5;
            margin: 6px 0 0;
        }

        .barcode-wrap {
            margin-top: 12px;
            text-align: center;
        }

        .barcode {
            display: block;
            margin: 0 auto;
            max-width: 220px;
            height: auto;
        }

        .txn-number {
            margin-top: 6px;
            font-size: 9px;
            letter-spacing: 1px;
            color: #4b5563;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="receipt">
            <div class="brand-wrap center">
                @if (!empty($logoBase64))
                    <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Trolia Logo" class="logo">
                @else
                    <div class="logo-fallback">trolia</div>
                @endif
                <div class="shop-name">{{ $toko->nama ?? '-' }}</div>
            </div>

            <div class="shop-info center">
                {{ $toko->alamat ?? '-' }}<br>
                {{ $toko->telepon ? 'Telp. ' . $toko->telepon : 'Telp. -' }}
            </div>

            <div class="divider"></div>

            <div class="title center">Struk Pembelian</div>

            <div class="meta">
                <div class="meta-row">
                    <span class="meta-label">No. Transaksi</span>
                    <span class="meta-value">{{ $pesanan->nomor_transaksi }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Tanggal</span>
                    <span class="meta-value">{{ \Carbon\Carbon::parse($pesanan->created_at)->locale('id')->translatedFormat('d F Y') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Waktu</span>
                    <span class="meta-value">{{ \Carbon\Carbon::parse($pesanan->created_at)->locale('id')->translatedFormat('H:i') }} WIB</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Metode Pembelian</span>
                    <span class="meta-value">{{ $pesanan->metode_pengiriman === 'pickup' ? 'Pickup' : 'Delivery' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Metode Bayar</span>
                    <span class="meta-value">
                        @php
                            $metodeBayar = strtolower((string) ($pesanan->pembayaran->metode ?? $pesanan->metode_pembayaran ?? ''));
                            $labelBayar = match ($metodeBayar) {
                                'cash' => 'Cash (Tunai Langsung)',
                                'cod' => 'COD',
                                'transfer' => 'Transfer Manual',
                                default => strtoupper((string) ($pesanan->pembayaran->metode ?? $pesanan->metode_pembayaran ?? '-')),
                            };
                        @endphp
                        {{ $labelBayar }}
                    </span>
                </div>
            </div>

            <div class="divider"></div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-name">Produk</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-price">Harga</th>
                    </tr>
                </thead>
            </table>

            <div class="divider" style="margin-top: 6px;"></div>

            <table class="items-table">
                <tbody>
                    @foreach($pesanan->detailPesanan as $detail)
                        <tr>
                            <td class="col-name">{{ $detail->barang->nama ?? '-' }}</td>
                            <td class="col-qty">{{ $detail->jumlah }}</td>
                            <td class="col-price">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="divider"></div>

            @php
                $subtotalProduk = $pesanan->detailPesanan->sum('subtotal');
                $ongkir = (float) ($pesanan->ongkir ?? 0);
                $displayOngkir = ($pesanan->metode_pengiriman === 'pickup' || $ongkir <= 0) ? 'Gratis' : 'Rp ' . number_format($ongkir, 0, ',', '.');
            @endphp

            <table class="totals-table">
                <tr>
                    <td class="total-label">Subtotal</td>
                    <td class="total-value">Rp {{ number_format($subtotalProduk, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="total-label">Ongkir</td>
                    <td class="total-value">{{ $displayOngkir }}</td>
                </tr>
                <tr class="grand">
                    <td class="total-label">TOTAL</td>
                    <td class="total-value">Rp {{ number_format($pesanan->total_harga ?? 0, 0, ',', '.') }}</td>
                </tr>
            </table>

            <div class="thank-box">
                <span class="thank-icon">✓</span>
                <p class="thank-text">Terima kasih telah berbelanja di Trolia!</p>
                <p class="thank-note">Barang yang dibeli tidak dapat dikembalikan kecuali terdapat cacat produksi.</p>
            </div>

            <div class="divider"></div>

            <div class="barcode-wrap">
                <img src="data:image/png;base64,{{ $barcodeBase64 }}" alt="Barcode" class="barcode">
                <div class="txn-number">{{ $pesanan->nomor_transaksi }}</div>
            </div>
        </div>
    </div>
</body>
</html>
