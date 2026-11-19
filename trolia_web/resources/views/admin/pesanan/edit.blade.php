@extends('admin.layouts.app')

@section('title', 'Edit Pesanan ' . $pesanan->nomor_transaksi)

@section('content')
<style>
    .card-modern {
        border-radius: 16px;
        border: none;
        box-shadow: 0 2px 14px rgba(0, 0, 0, 0.05);
        background: #ffffff;
        transition: box-shadow 0.2s;
    }
    .card-modern:hover {
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }
    .section-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }
    .form-label-custom {
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 6px;
    }
    .form-control-custom, .form-select-custom {
        border-radius: 10px;
        border: 1.5px solid #E5E7EB;
        padding: 9px 14px;
        font-size: 13.5px;
        color: #1F2937;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .form-control-custom:focus, .form-select-custom:focus {
        border-color: #2DB523;
        box-shadow: 0 0 0 3px rgba(45, 181, 35, 0.15);
        outline: none;
    }
    .status-select-wrapper select {
        font-weight: 600;
    }
    .product-thumb {
        width: 52px;
        height: 52px;
        border-radius: 10px;
        object-fit: cover;
        background: #F3F4F6;
        border: 1px solid #E5E7EB;
        flex-shrink: 0;
    }
    .btn-submit-custom {
        background: #2DB523;
        color: #fff;
        border: none;
        border-radius: 12px;
        font-weight: 700;
        padding: 12px 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(45, 181, 35, 0.25);
        transition: all 0.2s;
    }
    .btn-submit-custom:hover {
        background: #259e1d;
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(45, 181, 35, 0.35);
    }
</style>

{{-- Header Navigation & Info --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb mb-0" style="font-size: 12.5px;">
                <li class="breadcrumb-item"><a href="/admin/pesanan" style="color: #6B7280; text-decoration: none;">Daftar Pesanan</a></li>
                <li class="breadcrumb-item active" aria-current="page" style="color: #2DB523; font-weight: 600;">Edit Pesanan</li>
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0" style="color:#111827;">Edit Pesanan</h4>
            <span class="badge" style="background: #E8F5E9; color: #1B5E20; font-size: 14px; font-weight: 700; border-radius: 8px; padding: 6px 12px;">
                {{ $pesanan->nomor_transaksi }}
            </span>
            @if($pesanan->is_manual)
                <span class="badge" style="background:#FFF3E0; color:#E65100; font-size:12px; border-radius:8px;">
                    <i class="bi bi-pencil-square me-1"></i>Pesanan Manual
                </span>
            @else
                <span class="badge" style="background:#E3F2FD; color:#0D47A1; font-size:12px; border-radius:8px;">
                    <i class="bi bi-phone me-1"></i>Dari Aplikasi
                </span>
            @endif
        </div>
        <p class="text-muted mb-0 mt-1" style="font-size: 13px;">
            <i class="bi bi-calendar3 me-1"></i>Dibuat: {{ \Carbon\Carbon::parse($pesanan->created_at)->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') }} WIB
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="/admin/pesanan/{{ $pesanan->id }}" class="btn btn-outline-primary btn-sm px-3" style="border-radius: 10px; font-weight: 600;">
            <i class="bi bi-eye me-1"></i>Lihat Detail
        </a>
        <a href="/admin/pesanan" class="btn btn-outline-secondary btn-sm px-3" style="border-radius: 10px; font-weight: 600;">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius: 12px; border: none; background: #E8F5E9; color: #1B5E20; font-weight: 600;">
        <i class="bi bi-check-circle-fill font-size-18"></i> {{ session('success') }}
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger mb-4" style="border-radius: 12px; border: none; background: #FFEBEE; color: #B71C1C;">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Terjadi kesalahan pengisian form:</div>
        <ul class="mb-0 ps-3" style="font-size: 13px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.pesanan.update', $pesanan->id) }}" method="POST" id="editPesananForm">
    @csrf
    @method('PUT')
    <input type="hidden" name="_from_edit" value="1">

    <div class="row g-4">
        {{-- KOLOM KIRI (Main Inputs) --}}
        <div class="col-lg-8">

            {{-- 1. Status & Progres Pesanan --}}
            <div class="card-modern p-4 mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="section-icon" style="background: #E8F5E9; color: #2DB523;">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="color:#111827;">Status & Alur Pesanan</h6>
                        <small class="text-muted">Perbarui status alur pengiriman atau pembatalan pesanan</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="status" class="form-label-custom">Status Pesanan <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select form-select-custom" required onchange="toggleAlasanPembatalan(this.value)">
                            <option value="pending" {{ old('status', $pesanan->status) === 'pending' ? 'selected' : '' }}>⏳ Pending (Menunggu Konfirmasi)</option>
                            <option value="diproses" {{ old('status', $pesanan->status) === 'diproses' ? 'selected' : '' }}>📦 Diproses (Sedang Disiapkan)</option>
                            <option value="dikirim" {{ old('status', $pesanan->status) === 'dikirim' ? 'selected' : '' }}>🚚 Dikirim (Dalam Perjalanan)</option>
                            <option value="tiba" {{ old('status', $pesanan->status) === 'tiba' ? 'selected' : '' }}>📍 Tiba di Lokasi</option>
                            <option value="siap_diambil" {{ old('status', $pesanan->status) === 'siap_diambil' ? 'selected' : '' }}>🏪 Siap Diambil di Toko</option>
                            <option value="selesai" {{ old('status', $pesanan->status) === 'selesai' ? 'selected' : '' }}>✅ Selesai</option>
                            <option value="dibatalkan" {{ old('status', $pesanan->status) === 'dibatalkan' ? 'selected' : '' }}>❌ Dibatalkan</option>
                        </select>
                    </div>

                    <div class="col-md-6" id="wrapperAlasanPembatalan" style="{{ old('status', $pesanan->status) === 'dibatalkan' ? '' : 'display:none;' }}">
                        <label for="alasan_pembatalan" class="form-label-custom">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <input type="text" name="alasan_pembatalan" id="alasan_pembatalan" class="form-control form-control-custom"
                               value="{{ old('alasan_pembatalan', $pesanan->alasan_pembatalan) }}"
                               placeholder="Contoh: Stok barang habis / Permintaan pembeli">
                        <small class="text-muted" style="font-size: 11.5px;">*Stok barang akan otomatis dikembalikan ke etalase jika dibatalkan.</small>
                    </div>
                </div>
            </div>

            {{-- 2. Informasi Customer / Pembeli --}}
            <div class="card-modern p-4 mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="section-icon" style="background: #EEF2FF; color: #4F46E5;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="color:#111827;">Informasi Customer / Pembeli</h6>
                        <small class="text-muted">Data kontak pemesan untuk verifikasi dan pengiriman</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="nama_pembeli_manual" class="form-label-custom">Nama Pembeli</label>
                        @if($pesanan->is_manual)
                            <input type="text" name="nama_pembeli_manual" id="nama_pembeli_manual" class="form-control form-control-custom"
                                   value="{{ old('nama_pembeli_manual', $pesanan->nama_pembeli_manual) }}" required>
                        @else
                            <input type="text" class="form-control form-control-custom bg-light"
                                   value="{{ $pesanan->user->name ?? '-' }}" readonly title="Akun Pengguna Terdaftar">
                            <small class="text-muted" style="font-size: 11px;">Akun terdaftar aplikasi (User ID: #{{ $pesanan->user_id }})</small>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <label for="whatsapp_pembeli_manual" class="form-label-custom">No. WhatsApp / HP</label>
                        <input type="text" name="whatsapp_pembeli_manual" id="whatsapp_pembeli_manual" class="form-control form-control-custom"
                               value="{{ old('whatsapp_pembeli_manual', $pesanan->whatsapp_pembeli_manual ?? ($pesanan->user->whatsapp ?? '')) }}"
                               placeholder="0812xxxxxxxx">
                    </div>

                    <div class="col-md-4">
                        <label for="email_pembeli_manual" class="form-label-custom">Alamat Email</label>
                        <input type="email" name="email_pembeli_manual" id="email_pembeli_manual" class="form-control form-control-custom"
                               value="{{ old('email_pembeli_manual', $pesanan->email_pembeli_manual ?? ($pesanan->user->email ?? '')) }}"
                               placeholder="email@example.com">
                    </div>
                </div>
            </div>

            {{-- 3. Pengiriman & Alamat --}}
            <div class="card-modern p-4 mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="section-icon" style="background: #FEF3C7; color: #D97706;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="color:#111827;">Metode & Alamat Pengiriman</h6>
                        <small class="text-muted">Atur cara pengiriman, tarif ongkir, dan alamat tujuan</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="metode_pengiriman" class="form-label-custom">Metode Pengiriman <span class="text-danger">*</span></label>
                        <select name="metode_pengiriman" id="metode_pengiriman" class="form-select form-select-custom" required onchange="handleMetodePengirimanChange(this.value)">
                            <option value="pickup" {{ old('metode_pengiriman', $pesanan->metode_pengiriman) === 'pickup' ? 'selected' : '' }}>🏪 Ambil di Toko (Pickup)</option>
                            <option value="delivery" {{ old('metode_pengiriman', $pesanan->metode_pengiriman) === 'delivery' ? 'selected' : '' }}>🚚 Diantar Kurir (Delivery)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="ongkir" class="form-label-custom">Ongkos Kirim (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white" style="border: 1.5px solid #E5E7EB; border-right: none; border-radius: 10px 0 0 10px; font-size: 13.5px; font-weight: 600; color: #6B7280;">Rp</span>
                            <input type="number" name="ongkir" id="ongkir" min="0" step="1000" class="form-control form-control-custom"
                                   style="border-radius: 0 10px 10px 0;"
                                   value="{{ old('ongkir', (int)$pesanan->ongkir) }}"
                                   oninput="updateTotalPerhitungan()">
                        </div>
                        <small class="text-muted" style="font-size: 11.5px;">*Total harga di sebelah kanan akan otomatis menyesuaikan.</small>
                    </div>

                    <div class="col-12" id="wrapperAlamatPengiriman">
                        <label for="alamat_pengiriman" class="form-label-custom">Alamat Pengiriman Lengkap</label>
                        <textarea name="alamat_pengiriman" id="alamat_pengiriman" rows="3" class="form-control form-control-custom"
                                  placeholder="Nama jalan, nomor rumah, RT/RW, patokan...">{{ old('alamat_pengiriman', $pesanan->alamat_pengiriman) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label for="catatan" class="form-label-custom">Catatan Tambahan Pesanan</label>
                        <textarea name="catatan" id="catatan" rows="2" class="form-control form-control-custom"
                                  placeholder="Catatan dari pelanggan atau catatan internal admin...">{{ old('catatan', $pesanan->catatan) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- 4. Pembayaran --}}
            <div class="card-modern p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="section-icon" style="background: #F3E8FF; color: #7C3AED;">
                        <i class="bi bi-credit-card-fill"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" style="color:#111827;">Metode & Status Pembayaran</h6>
                        <small class="text-muted">Konfirmasi penerimaan pembayaran pesanan</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="metode_pembayaran" class="form-label-custom">Metode Pembayaran</label>
                        <select name="metode_pembayaran" id="metode_pembayaran" class="form-select form-select-custom">
                            <option value="cash" {{ old('metode_pembayaran', $pesanan->metode_pembayaran) === 'cash' ? 'selected' : '' }}>💵 Tunai / Cash saat Terima</option>
                            <option value="transfer" {{ old('metode_pembayaran', $pesanan->metode_pembayaran) === 'transfer' ? 'selected' : '' }}>🏦 Transfer Bank / QRIS</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        @php
                            $statusBayarSekarang = $pesanan->pembayaran->status ?? 'belum_bayar';
                        @endphp
                        <label for="status_pembayaran" class="form-label-custom">Status Pembayaran</label>
                        <select name="status_pembayaran" id="status_pembayaran" class="form-select form-select-custom">
                            <option value="belum_bayar" {{ old('status_pembayaran', $statusBayarSekarang) === 'belum_bayar' ? 'selected' : '' }}>⏳ Belum Bayar</option>
                            <option value="sudah_bayar" {{ old('status_pembayaran', $statusBayarSekarang) === 'sudah_bayar' ? 'selected' : '' }}>✅ Sudah Bayar (Lunas)</option>
                        </select>
                    </div>

                    @if($pesanan->pembayaran && $pesanan->pembayaran->bukti_transfer)
                        <div class="col-12 mt-2">
                            <label class="form-label-custom">Bukti Transfer Customer</label>
                            <div class="d-flex align-items-center gap-3 p-2 border rounded" style="background: #F9FAFB;">
                                <img src="{{ asset('storage/' . $pesanan->pembayaran->bukti_transfer) }}" alt="Bukti Transfer"
                                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid #E5E7EB; cursor: pointer;"
                                     onclick="window.open(this.src, '_blank')">
                                <div>
                                    <p class="mb-0 fw-bold" style="font-size: 13px;">File bukti transfer terlampir</p>
                                    <small class="text-muted">Klik thumbnail gambar untuk melihat ukuran penuh</small>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- KOLOM KANAN (Ringkasan Produk & Action Button) --}}
        <div class="col-lg-4">

            {{-- Ringkasan Produk --}}
            <div class="card-modern p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0" style="color:#111827;">Rincian Barang</h6>
                    <span class="badge bg-light text-dark" style="font-size: 12px; border-radius: 6px;">
                        {{ $pesanan->detailPesanan->count() }} item
                    </span>
                </div>

                <div class="d-flex flex-column gap-3 mb-3" style="max-height: 380px; overflow-y: auto;">
                    @foreach($pesanan->detailPesanan as $detail)
                        @php
                            $fotoPath = null;
                            if ($detail->barang) {
                                if (!empty($detail->barang->foto)) {
                                    $fotoPath = asset('storage/' . $detail->barang->foto);
                                } elseif ($detail->barang->fotos && $detail->barang->fotos->isNotEmpty()) {
                                    $fotoPath = asset('storage/' . $detail->barang->fotos->first()->foto);
                                }
                            }
                        @endphp
                        <div class="d-flex align-items-center gap-2 p-2 rounded" style="background: #F9FAFB;">
                            @if($fotoPath)
                                <img src="{{ $fotoPath }}" class="product-thumb" alt="{{ $detail->barang->nama ?? 'Produk' }}">
                            @else
                                <div class="product-thumb d-flex align-items-center justify-content-center text-muted">
                                    <i class="bi bi-box-seam" style="font-size: 20px;"></i>
                                </div>
                            @endif
                            <div class="flex-grow-1" style="min-width: 0;">
                                <p class="fw-bold mb-0 text-truncate" style="font-size: 13px; color: #1F2937;" title="{{ $detail->barang->nama ?? 'Barang Dihapus' }}">
                                    {{ $detail->barang->nama ?? 'Barang Dihapus' }}
                                </p>
                                <small class="text-muted d-block" style="font-size: 12px;">
                                    {{ $detail->jumlah }} x Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                                </small>
                            </div>
                            <div class="text-end ps-2">
                                <span class="fw-bold" style="font-size: 13px; color: #111827;">
                                    Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <hr style="border-top: 1px dashed #D1D5DB; margin: 16px 0;">

                @php
                    $subtotalBarang = $pesanan->detailPesanan->sum('subtotal');
                    $diskonVoucher = (float)($pesanan->diskon_voucher ?? 0);
                @endphp

                <div class="d-flex flex-column gap-2" style="font-size: 13px;">
                    <div class="d-flex justify-content-between text-muted">
                        <span>Subtotal Produk</span>
                        <span class="fw-semibold text-dark">Rp {{ number_format($subtotalBarang, 0, ',', '.') }}</span>
                    </div>

                    @if($diskonVoucher > 0)
                        <div class="d-flex justify-content-between text-danger">
                            <span>Diskon Voucher</span>
                            <span class="fw-semibold">- Rp {{ number_format($diskonVoucher, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between text-muted">
                        <span>Ongkos Kirim</span>
                        <span class="fw-semibold text-dark" id="displayOngkir">Rp {{ number_format($pesanan->ongkir, 0, ',', '.') }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 mt-1" style="border-top: 1.5px solid #E5E7EB;">
                        <span class="fw-bold" style="font-size: 15px; color:#111827;">Total Keseluruhan</span>
                        <span class="fw-bold" id="displayTotal" style="font-size: 18px; color: #2DB523;">
                            Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Action Submit Box --}}
            <div class="card-modern p-4">
                <button type="submit" class="btn-submit-custom w-100 mb-2">
                    <i class="bi bi-check2-circle" style="font-size: 18px;"></i> Simpan Perubahan
                </button>
                <a href="/admin/pesanan" class="btn btn-outline-secondary w-100" style="border-radius: 12px; font-weight: 600; padding: 11px;">
                    Batal
                </a>
                <div class="text-center mt-3">
                    <small class="text-muted" style="font-size: 12px;">
                        <i class="bi bi-shield-check text-success me-1"></i>Perubahan akan langsung tercatat di sistem
                    </small>
                </div>
            </div>

        </div>
    </div>
</form>

<script>
    const subtotalBarangVal = {{ (float)$subtotalBarang }};
    const diskonVoucherVal = {{ (float)$diskonVoucher }};

    function formatRupiah(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function updateTotalPerhitungan() {
        const ongkirInput = document.getElementById('ongkir');
        let ongkirVal = parseFloat(ongkirInput.value) || 0;
        if (ongkirVal < 0) ongkirVal = 0;

        const totalAkhir = Math.max(0, subtotalBarangVal + ongkirVal - diskonVoucherVal);

        const displayOngkir = document.getElementById('displayOngkir');
        const displayTotal = document.getElementById('displayTotal');

        if (displayOngkir) displayOngkir.textContent = formatRupiah(ongkirVal);
        if (displayTotal) displayTotal.textContent = formatRupiah(totalAkhir);
    }

    function toggleAlasanPembatalan(status) {
        const wrapper = document.getElementById('wrapperAlasanPembatalan');
        const input = document.getElementById('alasan_pembatalan');
        if (status === 'dibatalkan') {
            wrapper.style.display = 'block';
            if (input && !input.value) {
                input.value = 'Dibatalkan oleh Admin';
            }
        } else {
            wrapper.style.display = 'none';
        }
    }

    function handleMetodePengirimanChange(metode) {
        const ongkirInput = document.getElementById('ongkir');
        if (metode === 'pickup') {
            if (ongkirInput) {
                ongkirInput.value = 0;
                updateTotalPerhitungan();
            }
        }
    }
</script>
@endsection
