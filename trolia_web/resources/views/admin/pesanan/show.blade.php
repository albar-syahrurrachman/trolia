@extends('admin.layouts.app')

@section('title', 'Detail Pesanan')

@section('content')

<style>
    .pickup-cancel-trigger {
        display: flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 9px 14px;
        color: #a61b1b;
        background: #fff6f5;
        border: 1px solid #f1c7c3;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        transition: background .15s ease, border-color .15s ease, color .15s ease;
    }
    .pickup-cancel-trigger:hover {
        color: #8f1717;
        background: #ffeded;
        border-color: #e8aaa5;
    }
</style>

@php
    $isPickup = $pesanan->metode_pengiriman === 'pickup';
@endphp

{{-- ── Header --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <a href="{{ $isPickup && request()->query('from') === 'pickup' ? route('admin.pesanan.pickup') : route('admin.pesanan') }}" class="btn btn-sm btn-outline-secondary admin-detail-back">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <div>
            <h4 class="fw-700 mb-1" style="color:#1a1a1a;">Detail Pesanan</h4>
            <p class="text-muted mb-0" style="font-size:13px;">{{ \Carbon\Carbon::parse($pesanan->created_at)->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') }}</p>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        @php
            $statusLabelMap = [
                'pending' => 'Pending',
                'diproses' => 'Diproses',
                'dikirim' => 'Dikirim',
                'tiba' => 'Tiba di Lokasi',
                'siap_diambil' => 'Siap Diambil',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
            ];

            $statusColorMap = [
                'pending' => ['bg' => '#FFF8E1', 'color' => '#F57F17'],
                'diproses' => ['bg' => '#E3F2FD', 'color' => '#1565C0'],
                'dikirim' => ['bg' => '#E8F5E9', 'color' => '#2E7D32'],
                'tiba' => ['bg' => '#D0E8FF', 'color' => '#0D47A1'],
                'siap_diambil' => ['bg' => '#FFF8E1', 'color' => '#FFA000'],
                'selesai' => ['bg' => '#E8F5E9', 'color' => '#1B5E20'],
                'dibatalkan' => ['bg' => '#FFEBEE', 'color' => '#B71C1C'],
            ];

            $statusColor = $statusColorMap[$pesanan->status] ?? ['bg' => '#F0F0F0', 'color' => '#333333'];
        @endphp
        <span class="badge px-3 py-2 js-header-status" id="js-header-status" data-status="{{ $pesanan->status }}" style="font-size:13px; border-radius:20px; background:{{ $statusColor['bg'] }}; color:{{ $statusColor['color'] }};">
            {{ $statusLabelMap[$pesanan->status] ?? ucfirst($pesanan->status) }}
        </span>
        @if($pesanan->luar_jam_operasional == true)
            <span class="badge px-3 py-2" style="font-size:12px; border-radius:12px; background:#FFF8E1; color:#F57F17; border:1px solid #FFB300;">
                ⏰ Diluar Jam Operasional
            </span>
        @endif
        @php
            $pickupAlamat = $isPickup && isset($toko)
                ? $toko->alamat
                : ($pesanan->alamat_pengiriman ?? '-');
            $pickupAlamat = remove_plus_codes_from_address($pickupAlamat);
        @endphp
        <span class="badge px-3 py-2 js-method-badge" id="js-method-badge" data-method="{{ $isPickup ? 'pickup' : 'delivery' }}" style="font-size:13px;border-radius:20px;background:{{ $isPickup ? '#E8F5E9' : '#D0E8FF' }};color:{{ $isPickup ? '#1B5E20' : '#0D47A1' }};margin-left:8px;">
            {{ $isPickup ? 'Pickup' : 'Delivery' }}
        </span>
        @php
            $nomorWhatsappRaw = $pesanan->user->whatsapp ?? $pesanan->whatsapp_pembeli_manual ?? null;
            $nomorWhatsappNormalized = null;

            if (!empty($nomorWhatsappRaw)) {
                $cleaned = preg_replace('/\D+/', '', (string) $nomorWhatsappRaw);
                if ($cleaned !== '') {
                    $nomorWhatsappNormalized = preg_match('/^62/', $cleaned) ? $cleaned : ('0' === substr($cleaned, 0, 1) ? '62' . substr($cleaned, 1) : $cleaned);
                }
            }

            $waNama = $pesanan->user->name ?? $pesanan->nama_pembeli_manual ?? 'Customer';
            $waMessage = 'Halo ' . $waNama . ', berikut invoice pesanan Anda ' . $pesanan->nomor_transaksi . '. Silakan download invoice yang sudah dikirim terpisah. Terima kasih sudah berbelanja di Trolia! 🙏';
            $waHref = $nomorWhatsappNormalized ? 'https://wa.me/' . $nomorWhatsappNormalized . '?text=' . urlencode($waMessage) : 'javascript:void(0)';
            $waDisabled = empty($nomorWhatsappNormalized);
        @endphp

        <a href="{{ route('admin.pesanan.invoice', $pesanan->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
            <i class="bi bi-download me-1"></i> Download Invoice
        </a>

        <a href="{{ $waHref }}"
           target="{{ $waDisabled ? '_self' : '_blank' }}"
           class="btn btn-sm {{ $waDisabled ? 'btn-outline-secondary disabled' : 'btn-success' }}"
           style="border-radius:8px; {{ $waDisabled ? 'pointer-events:none; opacity:0.65;' : '' }}"
           title="{{ $waDisabled ? 'Nomor WhatsApp tidak tersedia' : 'Kirim via WhatsApp' }}"
           onclick="{{ $waDisabled ? 'return false;' : '' }}">
            <i class="bi bi-whatsapp me-1"></i> Kirim via WhatsApp
        </a>
    </div>
</div>

<div class="row g-4">

    {{-- ── Kolom Kiri --}}
    <div class="col-lg-8">

        {{-- Info Customer --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-person-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Informasi Customer</h6>
                </div>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <p class="text-muted mb-1" style="font-size:12px;">Nama</p>
                        <p class="fw-600 mb-0">{{ $pesanan->user->name ?? $pesanan->nama_pembeli_manual ?? '-' }}</p>
                    </div>
                    <div class="col-sm-4">
                        <p class="text-muted mb-1" style="font-size:12px;">Email</p>
                        <p class="fw-600 mb-0">{{ $pesanan->user->email ?? $pesanan->email_pembeli_manual ?? '-' }}</p>
                    </div>
                    <div class="col-sm-4">
                        <p class="text-muted mb-1" style="font-size:12px;">Nomor HP</p>
                        <p class="fw-600 mb-0">{{ format_phone_local($pesanan->user->whatsapp ?? $pesanan->whatsapp_pembeli_manual ?? null) }}</p>
                    </div>
                </div>
                @if($pesanan->is_manual)
                    <div class="mt-3 p-3" style="background:#FFF3E0;border-radius:12px;border:1px solid #FFE0B2;">
                        <p class="mb-1" style="font-size:13px;font-weight:700;color:#E65100;">Pesanan Manual</p>
                        <p class="mb-0" style="font-size:13px;color:#5D4037;">
                            Dibuat oleh admin: {{ $pesanan->adminPembuat->name ?? '-' }}
                        </p>
                        @if($pesanan->role_pembeli_manual)
                            <p class="mb-0 mt-2" style="font-size:13px;">
                                Role: 
                                @if($pesanan->role_pembeli_manual === 'mitra')
                                    <span class="role-badge-mitra" style="display:inline-block;vertical-align:middle;">Mitra</span>
                                @elseif($pesanan->role_pembeli_manual === 'karyawan')
                                    <span class="role-badge-pelanggan" style="display:inline-block;vertical-align:middle;">Karyawan</span>
                                @else
                                    <span class="role-badge-pelanggan" style="display:inline-block;vertical-align:middle;">Pelanggan</span>
                                @endif
                            </p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Alamat Pengiriman --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-geo-alt-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">{{ $isPickup ? 'Alamat Pengambilan' : 'Alamat Pengiriman' }}</h6>
                </div>
                <p class="mb-0" style="font-size:14px;line-height:1.6;">{{ $pickupAlamat }}</p>
                @if($pesanan->catatan)
                    <div class="mt-3 p-3" style="background:#F9FBE7;border-radius:10px;border-left:3px solid #C6E02A;">
                        <p class="text-muted mb-1" style="font-size:12px;"><i class="bi bi-chat-left-text me-1"></i>Catatan</p>
                        <p class="mb-0" style="font-size:13px;">{{ $pesanan->catatan }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Detail Barang --}}
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-box-seam-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Detail Barang</h6>
                </div>
                @if($pesanan->detailPesanan->isEmpty())
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size:40px;"></i>
                        <p class="text-muted mt-2 mb-0">Tidak ada barang pada pesanan ini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" style="font-size:14px;">
                            <thead>
                                <tr style="background:#F8F9FA;">
                                    <th class="border-0 py-3 ps-3" style="border-radius:10px 0 0 10px;">#</th>
                                    <th class="border-0 py-3">Nama Barang</th>
                                    <th class="border-0 py-3 text-center">Jumlah</th>
                                    <th class="border-0 py-3 text-end">Harga</th>
                                    <th class="border-0 py-3 text-end pe-3" style="border-radius:0 10px 10px 0;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pesanan->detailPesanan as $index => $detail)
                                    <tr style="border-bottom:1px solid #F0F0F0;">
                                        <td class="py-3 ps-3 text-muted">{{ $index + 1 }}</td>
                                        <td class="py-3 fw-600">
                                            <div class="d-flex align-items-center gap-2">
                                                @if($detail->barang && $detail->barang->foto)
                                                    <img src="{{ asset('storage/' . $detail->barang->foto) }}"
                                                         alt="{{ $detail->barang->nama ?? '' }}"
                                                         style="width:40px; height:40px; object-fit:cover; border-radius:6px; border:1px solid #e5e7eb;">
                                                @else
                                                    <div style="width:40px; height:40px; display:flex; align-items:center; justify-content:center; background:#f3f4f6; border-radius:6px; border:1px solid #e5e7eb;">
                                                        <i class="bi bi-box-seam" style="font-size:16px; color:#9ca3af;"></i>
                                                    </div>
                                                @endif
                                                <span>{{ $detail->barang->nama ?? '-' }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3 text-center">
                                            <span class="badge" style="background:#E8F5E9;color:#2DB523;padding:5px 12px;border-radius:20px;">
                                                {{ $detail->jumlah }}
                                            </span>
                                        </td>
                                        <td class="py-3 text-end text-muted">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                        <td class="py-3 text-end pe-3 fw-bold" style="color:#2DB523;">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 pt-3" style="border-top:2px dashed #E0E0E0;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted" style="font-size:13px;">Subtotal Produk</span>
                            <span style="font-size:13px;">Rp {{ number_format($pesanan->detailPesanan->sum('subtotal'), 0, ',', '.') }}</span>
                        </div>
                        @if(!$isPickup)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted" style="font-size:13px;">Biaya Pengiriman</span>
                                <span style="font-size:13px;">Rp {{ number_format($pesanan->ongkir ?? 0, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between align-items-center pt-2" style="border-top:1px solid #F0F0F0;">
                            <span class="fw-bold" style="font-size:14px;">Total Pembayaran</span>
                            <h5 class="fw-bold mb-0" style="color:#2DB523;">Rp {{ number_format($pesanan->total_harga ?? 0, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ── Kolom Kanan --}}
    <div class="col-lg-4">

        {{-- Ringkasan Pembayaran --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-credit-card-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Ringkasan Pembayaran</h6>
                </div>

                <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #F0F0F0;">
                    <span class="text-muted" style="font-size:13px;">Total Harga</span>
                    <span class="fw-bold">Rp {{ number_format($pesanan->total_harga ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #F0F0F0;">
                    <span class="text-muted" style="font-size:13px;">Metode</span>
                    @php
                        $metodeRaw = strtolower((string) ($pesanan->pembayaran->metode ?? $pesanan->metode_pembayaran ?? ''));
                        $metodeLabel = match($metodeRaw) {
                            'cash' => 'Cash (Tunai Langsung)',
                            'cod' => 'COD',
                            'transfer' => 'Transfer Manual',
                            default => strtoupper((string) ($pesanan->pembayaran->metode ?? $pesanan->metode_pembayaran ?? '-')),
                        };
                    @endphp
                    <span class="fw-600">{{ $metodeLabel }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2">
                    <span class="text-muted" style="font-size:13px;">Status Pembayaran</span>
                    @php
                        $sp = $pesanan->pembayaran->status ?? 'belum_bayar';
                        $spLabel = $sp === 'sudah_bayar' ? 'Sudah Bayar' : 'Belum Bayar';
                        $spColor = $sp === 'sudah_bayar' ? '#2DB523' : '#F57F17';
                        $spBg    = $sp === 'sudah_bayar' ? '#E8F5E9' : '#FFF8E1';
                    @endphp
                    <span class="badge px-3 py-2" id="js-payment-status" data-status="{{ $sp }}" style="background:{{ $spBg }};color:{{ $spColor }};border-radius:20px;font-size:12px;">
                        {{ $spLabel }}
                    </span>
                </div>

                @if($pesanan->pembayaran?->bukti_transfer)
                    <div class="mt-3">
                        <p class="text-muted mb-2" style="font-size:12px;">Bukti Transfer</p>
                        <a href="{{ asset('storage/' . $pesanan->pembayaran->bukti_transfer) }}" target="_blank">
                            <img src="{{ asset('storage/' . $pesanan->pembayaran->bukti_transfer) }}"
                                 alt="Bukti Transfer"
                                 class="img-fluid rounded"
                                 style="border-radius:10px;border:1px solid #E0E0E0;max-height:180px;object-fit:cover;width:100%;">
                        </a>
                    </div>
                @endif

                @if($pesanan->pembayaran?->status_refund === 'perlu_refund')
                    <div class="mt-3 p-3" style="background:#FFEBEE;border:1px solid #F44336;border-radius:16px;">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width:36px;height:36px;border-radius:12px;background:#FFCDD2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-exclamation-triangle-fill" style="color:#B71C1C;font-size:18px;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <p class="mb-1 fw-bold" style="color:#B71C1C;">Refund Diperlukan</p>
                                <p class="mb-2" style="font-size:13px;color:#5D4037;">Pesanan dibatalkan, dana transfer perlu dikembalikan ke pelanggan/mitra.</p>
                                <button type="button" class="btn btn-sm" style="background:#B71C1C;color:#fff;border-radius:999px;" data-bs-toggle="modal" data-bs-target="#refundModal">
                                    Tandai Sudah Direfund
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                @if($pesanan->pembayaran?->status_refund === 'sudah_direfund')
                    <div class="mt-3 p-3" style="background:#E8F5E9;border:1px solid #2DB523;border-radius:16px;">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width:36px;height:36px;border-radius:12px;background:#C8E6C9;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-check-circle-fill" style="color:#2DB523;font-size:18px;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <p class="mb-1 fw-bold" style="color:#2DB523;">Refund Selesai</p>
                                <p class="mb-2" style="font-size:13px;color:#2E7D32;">{{ $pesanan->pembayaran->catatan_refund }}</p>
                                <p class="mb-0" style="font-size:12px;color:#4E6C4B;">Direfund pada {{ \Carbon\Carbon::parse($pesanan->pembayaran->direfund_at)->locale('id')->isoFormat('D MMMM YYYY, HH:mm') }} oleh {{ $pesanan->pembayaran->adminRefund->name ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="modal fade" id="refundModal" tabindex="-1" aria-labelledby="refundModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius:16px;">
                    <div class="modal-header" style="border-bottom:none;">
                        <h5 class="modal-title" id="refundModalLabel">Tandai Refund Selesai</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form action="{{ route('admin.pesanan.tandai-refund', $pesanan->id) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="catatan_refund" class="form-label">Catatan Refund</label>
                                <textarea name="catatan_refund" id="catatan_refund" class="form-control" rows="4" required placeholder="Contoh: Sudah transfer balik ke rekening BCA 1234567890 a.n. Budi"></textarea>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn" style="background:#2DB523;color:#fff;border-radius:999px;">Konfirmasi Refund</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Update Status --}}
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-arrow-repeat" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Update Status Pesanan</h6>
                </div>
                @if($isPickup)
                    @if($pesanan->kode_pengambilan && $pesanan->status !== 'dibatalkan')
                        <div class="mb-3 p-3" style="background:#F2FAF2;border:1px solid #DDEEDD;border-radius:12px;">
                            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                                <div>
                                    <div class="fw-bold" style="font-size:13px;color:#245f27;">Kode Pengambilan</div>
                                    <div class="text-muted" style="font-size:12px;">Kode aktif untuk verifikasi pesanan di toko.</div>
                                </div>
                                <code class="px-3 py-2" style="background:#fff;border:1px solid #DDEEDD;border-radius:9px;color:#1b5e20;font-size:20px;font-weight:800;letter-spacing:4px;">{{ $pesanan->kode_pengambilan }}</code>
                            </div>
                        </div>
                    @endif

                    @if($pesanan->status === 'pending')
                        <p class="text-muted mb-3" style="font-size:13px;">Konfirmasi pesanan terlebih dahulu agar tim toko dapat mulai menyiapkannya.</p>
                        <form action="/admin/pesanan/{{ $pesanan->id }}" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="diproses">
                            <input type="hidden" name="from_detail" value="1">
                            <button type="submit" class="btn w-100 fw-bold" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px;">
                                <i class="bi bi-check-lg me-2"></i>Konfirmasi Pesanan Pickup
                            </button>
                        </form>
                    @elseif($pesanan->status === 'diproses')
                        <p class="text-muted mb-3" style="font-size:13px;">Pastikan seluruh barang sudah siap sebelum memberi tahu pelanggan untuk datang mengambilnya.</p>
                        <form action="{{ route('admin.pesanan.siap-diambil', $pesanan->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="from_detail" value="1">
                            <button type="submit" class="btn w-100 fw-bold" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px;">
                                <i class="bi bi-box-seam me-2"></i>Tandai Siap Diambil
                            </button>
                        </form>
                    @elseif($pesanan->status === 'siap_diambil')
                        <p class="text-muted mb-3" style="font-size:13px;">Minta kode dari pelanggan, lalu masukkan untuk mengonfirmasi pesanan telah diambil.</p>
                        @if(session('error'))
                            <div class="alert alert-danger py-2" role="alert">{{ session('error') }}</div>
                        @endif
                        @error('kode')
                            <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
                        @enderror
                        <form action="{{ route('admin.pesanan.verifikasi-pengambilan', $pesanan->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="from_detail" value="1">
                            <div class="mb-3">
                                <label for="pickupVerificationCode" class="form-label text-muted" style="font-size:13px;">Kode dari pelanggan</label>
                                <input type="text" name="kode" id="pickupVerificationCode" class="form-control form-control-lg text-center" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" autocomplete="one-time-code" required>
                            </div>
                            <button type="submit" class="btn w-100 fw-bold" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px;">
                                <i class="bi bi-shield-check me-2"></i>Verifikasi Pengambilan
                            </button>
                        </form>
                    @elseif($pesanan->status === 'selesai')
                        <div class="alert alert-success mb-0" role="status">
                            <i class="bi bi-check-circle-fill me-2"></i>Pesanan pickup telah selesai diambil.
                        </div>
                    @elseif($pesanan->status === 'dibatalkan')
                        <div class="alert alert-secondary mb-0" role="status">
                            <i class="bi bi-x-circle me-2"></i>Pesanan pickup ini telah dibatalkan.
                        </div>
                    @else
                        <div class="alert alert-warning mb-0" role="alert">
                            Status pesanan ini tidak sesuai dengan alur pickup. Periksa kembali status sebelum melanjutkan.
                        </div>
                    @endif

                    @if(in_array($pesanan->status, ['pending', 'diproses', 'siap_diambil'], true))
                        <div class="mt-3 pt-3" style="border-top:1px solid #eef0f2;">
                            <button type="button" class="btn pickup-cancel-trigger w-100" data-bs-toggle="modal" data-bs-target="#cancelPickupModal">
                                <i class="bi bi-x-circle"></i><span>Batalkan Pesanan Pickup</span>
                            </button>
                        </div>
                        <div class="modal fade" id="cancelPickupModal" tabindex="-1" aria-labelledby="cancelPickupModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content" style="border-radius:16px;">
                                    <form action="/admin/pesanan/{{ $pesanan->id }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="dibatalkan">
                                        <input type="hidden" name="from_detail" value="1">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold" id="cancelPickupModalLabel">Batalkan Pesanan Pickup</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="text-muted" style="font-size:13px;">Pesanan {{ $pesanan->nomor_transaksi }} akan dibatalkan. Tindakan ini tidak dapat dibatalkan kembali.</p>
                                            <label for="pickupCancellationReason" class="form-label">Alasan pembatalan <span class="text-muted">(opsional)</span></label>
                                            <textarea name="alasan_pembatalan" id="pickupCancellationReason" class="form-control" rows="3" maxlength="500" placeholder="Tuliskan alasan pembatalan"></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button>
                                            <button type="submit" class="btn btn-danger">Ya, Batalkan Pesanan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    <form action="/admin/pesanan/{{ $pesanan->id }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="status" class="form-label text-muted" style="font-size:13px;">Status</label>
                            <select name="status" id="status" class="form-select" style="border-radius:10px;font-size:14px;">
                                <option value="pending"     {{ $pesanan->status === 'pending'     ? 'selected' : '' }}>⏳ Pending</option>
                                <option value="diproses"    {{ $pesanan->status === 'diproses'    ? 'selected' : '' }}>⚙️ Diproses</option>
                                <option value="dikirim"     {{ $pesanan->status === 'dikirim'     ? 'selected' : '' }}>🚚 Dikirim</option>
                                <option value="tiba"        {{ $pesanan->status === 'tiba'        ? 'selected' : '' }}>📍 Tiba di Lokasi</option>
                                <option value="siap_diambil"{{ $pesanan->status === 'siap_diambil'? 'selected' : '' }}>🏪 Siap Diambil</option>
                                <option value="selesai"     {{ $pesanan->status === 'selesai'     ? 'selected' : '' }}>✅ Selesai</option>
                                <option value="dibatalkan"  {{ $pesanan->status === 'dibatalkan'  ? 'selected' : '' }}>❌ Dibatalkan</option>
                            </select>
                        </div>
                        <button type="submit" class="btn w-100 fw-bold" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px;">
                            <i class="bi bi-check-lg me-2"></i>Update Status
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if(!$isPickup)
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-person-plus-fill" style="color:#2DB523;font-size:16px;"></i>
                    </div>
                    <h6 class="fw-bold mb-0">Tugaskan Kurir</h6>
                </div>

                @if(!$pesanan->kurirPengiriman || $pesanan->kurirPengiriman->status === 'ditolak')
                    @if($pesanan->kurirPengiriman && $pesanan->kurirPengiriman->status === 'ditolak')
                        <div class="alert alert-warning py-2" style="border-radius:12px;font-size:13px;">
                            Kurir sebelumnya menolak tugas ini, silakan pilih kurir lain.
                        </div>
                    @endif

                    <form action="{{ route('admin.kurir.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="pesanan_id" value="{{ $pesanan->id }}">
                        <div class="mb-3">
                            <label for="kurir_id" class="form-label text-muted" style="font-size:13px;">Pilih Kurir</label>
                            <select name="kurir_id" id="kurir_id" class="form-select" style="border-radius:10px;font-size:14px;" required>
                                <option value="">Pilih kurir</option>
                                @foreach($kurirs as $kurir)
                                    <option value="{{ $kurir->id }}">{{ $kurir->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn w-100 fw-bold" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px;">
                            Tugaskan Kurir
                        </button>
                    </form>
                @else
                    <div class="mb-3">
                        <p class="text-muted mb-1" style="font-size:13px;">Kurir yang ditugaskan</p>
                        <p class="fw-bold mb-0">{{ $pesanan->kurirPengiriman->kurir->name ?? '-' }}</p>
                    </div>
                    @php
                        $statusLabel = match($pesanan->kurirPengiriman->status) {
                            'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi Kurir', 'bg' => '#FFF8E1', 'color' => '#F57F17'],
                            'diterima' => ['label' => 'Diterima Kurir', 'bg' => '#E8F5E9', 'color' => '#2DB523'],
                            'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'bg' => '#E3F2FD', 'color' => '#1565C0'],
                            'tiba' => ['label' => 'Tiba di Lokasi', 'bg' => '#D0E8FF', 'color' => '#0D47A1'],
                            'selesai' => ['label' => 'Selesai', 'bg' => '#E8F5E9', 'color' => '#1B5E20'],
                            default => ['label' => ucfirst($pesanan->kurirPengiriman->status), 'bg' => '#F0F0F0', 'color' => '#333333'],
                        };
                    @endphp
                    <div class="p-3" style="background:#F8F9FA;border-radius:12px;">
                        <span class="badge" id="js-kurir-status" data-status="{{ $pesanan->kurirPengiriman->status }}" style="background:{{ $statusLabel['bg'] }};color:{{ $statusLabel['color'] }};border-radius:20px;padding:8px 14px;font-size:13px;">
                            {{ $statusLabel['label'] }}
                        </span>
                    </div>
                @endif
            </div>
        </div>
        @endif

    </div>
</div>

<script>
(function() {
    const pesananId = {{ $pesanan->id }};
    const detailUrl = '{{ route("admin.pesanan.detail-data", $pesanan->id) }}';

    const statusColorMap = {
        'pending': ['#FFF8E1', '#F57F17'],
        'diproses': ['#E3F2FD', '#1565C0'],
        'dikirim': ['#E8F5E9', '#2E7D32'],
        'tiba': ['#D0E8FF', '#0D47A1'],
        'siap_diambil': ['#FFF8E1', '#FFA000'],
        'selesai': ['#E8F5E9', '#1B5E20'],
        'dibatalkan': ['#FFEBEE', '#B71C1C'],
    };

    const kurirColorMap = {
        'menunggu_konfirmasi': ['#FFF8E1', '#F57F17'],
        'diterima': ['#E8F5E9', '#2DB523'],
        'menuju_lokasi': ['#E3F2FD', '#1565C0'],
        'tiba': ['#D0E8FF', '#0D47A1'],
        'selesai': ['#E8F5E9', '#1B5E20'],
    };

    async function refreshDetail() {
        try {
            const response = await fetch(detailUrl, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();

            const headerBadge = document.getElementById('js-header-status');
            if (headerBadge && headerBadge.getAttribute('data-status') !== data.status) {
                headerBadge.setAttribute('data-status', data.status);
                headerBadge.textContent = data.status_label;
                const colors = statusColorMap[data.status] || ['#F0F0F0', '#333333'];
                headerBadge.style.background = colors[0];
                headerBadge.style.color = colors[1];
            }

            const statusSelect = document.getElementById('status');
            if (statusSelect && document.activeElement !== statusSelect && statusSelect.value !== data.status) {
                statusSelect.value = data.status;
            }

            const paymentBadge = document.getElementById('js-payment-status');
            if (paymentBadge && paymentBadge.getAttribute('data-status') !== data.pembayaran_status) {
                paymentBadge.setAttribute('data-status', data.pembayaran_status);
                const isPaid = data.pembayaran_status === 'sudah_bayar';
                paymentBadge.textContent = isPaid ? 'Sudah Bayar' : 'Belum Bayar';
                paymentBadge.style.background = isPaid ? '#E8F5E9' : '#FFF8E1';
                paymentBadge.style.color = isPaid ? '#2DB523' : '#F57F17';
            }

            const kurirBadge = document.getElementById('js-kurir-status');
            if (kurirBadge && data.kurir && kurirBadge.getAttribute('data-status') !== data.kurir.status) {
                kurirBadge.setAttribute('data-status', data.kurir.status);
                kurirBadge.textContent = data.kurir.status_label;
                const colors = kurirColorMap[data.kurir.status] || ['#F0F0F0', '#333333'];
                kurirBadge.style.background = colors[0];
                kurirBadge.style.color = colors[1];
            }
            const methodBadge = document.getElementById('js-method-badge');
            if (methodBadge && Object.prototype.hasOwnProperty.call(data, 'metode_pengiriman') && data.metode_pengiriman !== null) {
                const isPickup = data.metode_pengiriman === 'pickup';
                methodBadge.setAttribute('data-method', isPickup ? 'pickup' : 'delivery');
                methodBadge.textContent = isPickup ? 'Pickup' : 'Delivery';
                methodBadge.style.background = isPickup ? '#E8F5E9' : '#D0E8FF';
                methodBadge.style.color = isPickup ? '#1B5E20' : '#0D47A1';
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshDetail, 10000);
})();
</script>

@endsection