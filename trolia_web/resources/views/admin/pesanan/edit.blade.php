@extends('admin.layouts.app')

@section('title', 'Edit Pesanan')

@section('content')

@php
    $statusLabelMap = [
        'pending'      => 'Pending',
        'diproses'     => 'Diproses',
        'dikirim'      => 'Dikirim',
        'tiba'         => 'Tiba di Lokasi',
        'siap_diambil' => 'Siap Diambil',
        'selesai'      => 'Selesai',
        'dibatalkan'   => 'Dibatalkan',
    ];

    $statusColorMap = [
        'pending'      => ['bg' => '#FFF8E1', 'color' => '#F57F17'],
        'diproses'     => ['bg' => '#E3F2FD', 'color' => '#1565C0'],
        'dikirim'      => ['bg' => '#E8F5E9', 'color' => '#2E7D32'],
        'tiba'         => ['bg' => '#D0E8FF', 'color' => '#0D47A1'],
        'siap_diambil' => ['bg' => '#FFF8E1', 'color' => '#FFA000'],
        'selesai'      => ['bg' => '#E8F5E9', 'color' => '#1B5E20'],
        'dibatalkan'   => ['bg' => '#FFEBEE', 'color' => '#B71C1C'],
    ];

    $statusColor = $statusColorMap[$pesanan->status] ?? ['bg' => '#F0F0F0', 'color' => '#333333'];
    $isPickup = $pesanan->metode_pengiriman === 'pickup';
    $subtotalBarang = $pesanan->detailPesanan->sum('subtotal');
    $diskonVoucher = (float)($pesanan->diskon_voucher ?? 0);
@endphp

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-700 mb-1" style="color:#1a1a1a;">Edit Pesanan</h4>
        <p class="text-muted mb-0" style="font-size:13px;">{{ \Carbon\Carbon::parse($pesanan->created_at)->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') }}</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge px-3 py-2 js-header-status" id="js-header-status" data-status="{{ $pesanan->status }}" style="font-size:13px; border-radius:20px; background:{{ $statusColor['bg'] }}; color:{{ $statusColor['color'] }};">
            {{ $statusLabelMap[$pesanan->status] ?? ucfirst($pesanan->status) }}
        </span>
        <span class="badge px-3 py-2 js-method-badge" id="js-method-badge" data-method="{{ $isPickup ? 'pickup' : 'delivery' }}" style="font-size:13px;border-radius:20px;background:{{ $isPickup ? '#E8F5E9' : '#D0E8FF' }};color:{{ $isPickup ? '#1B5E20' : '#0D47A1' }};margin-left:8px;">
            {{ $isPickup ? 'Pickup' : 'Delivery' }}
        </span>

        <a href="/admin/pesanan/{{ $pesanan->id }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
            <i class="bi bi-eye me-1"></i> Lihat Detail
        </a>

        <a href="/admin/pesanan" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius:12px; font-weight:600;">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger mb-4" style="border-radius:12px;">
        <ul class="mb-0 ps-3" style="font-size:13px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.pesanan.update', $pesanan->id) }}" method="POST">
    @csrf
    @method('PUT')
    <input type="hidden" name="_from_edit" value="1">

    <div class="row g-4">

        {{-- Kolom Kiri --}}
        <div class="col-lg-8">

            {{-- Informasi Customer --}}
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
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Nama</label>
                            @if($pesanan->is_manual)
                                <input type="text" name="nama_pembeli_manual" class="form-control" style="border-radius:8px;font-size:13.5px;" value="{{ old('nama_pembeli_manual', $pesanan->nama_pembeli_manual) }}" required>
                            @else
                                <input type="text" class="form-control bg-light" style="border-radius:8px;font-size:13.5px;" value="{{ $pesanan->user->name ?? '-' }}" readonly title="Akun Terdaftar">
                            @endif
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Email</label>
                            <input type="email" name="email_pembeli_manual" class="form-control" style="border-radius:8px;font-size:13.5px;" value="{{ old('email_pembeli_manual', $pesanan->email_pembeli_manual ?? ($pesanan->user->email ?? '')) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Nomor HP</label>
                            <input type="text" name="whatsapp_pembeli_manual" class="form-control" style="border-radius:8px;font-size:13.5px;" value="{{ old('whatsapp_pembeli_manual', $pesanan->whatsapp_pembeli_manual ?? ($pesanan->user->whatsapp ?? '')) }}">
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
                                        <span class="badge" style="background:#FEF3C7;color:#D97706;border-radius:6px;">Mitra</span>
                                    @elseif($pesanan->role_pembeli_manual === 'karyawan')
                                        <span class="badge" style="background:#E0E7FF;color:#4338CA;border-radius:6px;">Karyawan</span>
                                    @else
                                        <span class="badge" style="background:#E5E7EB;color:#374151;border-radius:6px;">Pelanggan</span>
                                    @endif
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Alamat Pengiriman / Pengambilan --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius:16px;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-geo-alt-fill" style="color:#2DB523;font-size:16px;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">{{ $isPickup ? 'Alamat Pengambilan' : 'Alamat Pengiriman' }}</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Metode Pengiriman</label>
                            <select name="metode_pengiriman" id="metode_pengiriman" class="form-select" style="border-radius:8px;font-size:13.5px;" onchange="handleMetodePengirimanChange(this.value)">
                                <option value="pickup" {{ old('metode_pengiriman', $pesanan->metode_pengiriman) === 'pickup' ? 'selected' : '' }}>Pickup (Ambil di Toko)</option>
                                <option value="delivery" {{ old('metode_pengiriman', $pesanan->metode_pengiriman) === 'delivery' ? 'selected' : '' }}>Delivery (Diantar Kurir)</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Biaya Pengiriman (Ongkir)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white" style="border-radius:8px 0 0 8px;font-size:13px;">Rp</span>
                                <input type="number" name="ongkir" id="ongkir" min="0" step="1000" class="form-control" style="border-radius:0 8px 8px 0;font-size:13.5px;" value="{{ old('ongkir', (int)$pesanan->ongkir) }}" oninput="updateTotalPerhitungan()">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Alamat</label>
                            <textarea name="alamat_pengiriman" id="alamat_pengiriman" rows="2" class="form-control" style="border-radius:8px;font-size:13.5px;">{{ old('alamat_pengiriman', $pesanan->alamat_pengiriman) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted mb-1" style="font-size:12px;">Catatan Tambahan Pesanan</label>
                            <textarea name="catatan" id="catatan" rows="2" class="form-control" style="border-radius:8px;font-size:13.5px;">{{ old('catatan', $pesanan->catatan) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Detail Barang (Sama dengan Halaman Detail) --}}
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
                                <span style="font-size:13px;">Rp {{ number_format($subtotalBarang, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2" id="rowBiayaPengiriman">
                                <span class="text-muted" style="font-size:13px;">Biaya Pengiriman</span>
                                <span style="font-size:13px;" id="displayOngkir">Rp {{ number_format($pesanan->ongkir ?? 0, 0, ',', '.') }}</span>
                            </div>
                            @if($diskonVoucher > 0)
                                <div class="d-flex justify-content-between align-items-center mb-2 text-danger">
                                    <span style="font-size:13px;">Diskon Voucher</span>
                                    <span style="font-size:13px;">- Rp {{ number_format($diskonVoucher, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between align-items-center pt-2" style="border-top:1px solid #F0F0F0;">
                                <span class="fw-bold" style="font-size:14px;">Total Pembayaran</span>
                                <h5 class="fw-bold mb-0" id="displayTotal" style="color:#2DB523;">Rp {{ number_format($pesanan->total_harga ?? 0, 0, ',', '.') }}</h5>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Kolom Kanan --}}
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
                        <span class="fw-bold" id="displayRightTotal">Rp {{ number_format($pesanan->total_harga ?? 0, 0, ',', '.') }}</span>
                    </div>

                    <div class="py-2" style="border-bottom:1px solid #F0F0F0;">
                        <label class="form-label text-muted mb-1" style="font-size:12px;">Metode Pembayaran</label>
                        <select name="metode_pembayaran" class="form-select" style="border-radius:8px;font-size:13.5px;">
                            <option value="cash" {{ old('metode_pembayaran', $pesanan->metode_pembayaran) === 'cash' ? 'selected' : '' }}>Cash (Tunai Langsung)</option>
                            <option value="transfer" {{ old('metode_pembayaran', $pesanan->metode_pembayaran) === 'transfer' ? 'selected' : '' }}>Transfer Manual / QRIS</option>
                        </select>
                    </div>

                    <div class="pt-2">
                        @php
                            $sp = $pesanan->pembayaran->status ?? 'belum_bayar';
                        @endphp
                        <label class="form-label text-muted mb-1" style="font-size:12px;">Status Pembayaran</label>
                        <select name="status_pembayaran" class="form-select" style="border-radius:8px;font-size:13.5px;">
                            <option value="belum_bayar" {{ old('status_pembayaran', $sp) === 'belum_bayar' ? 'selected' : '' }}>Belum Bayar</option>
                            <option value="sudah_bayar" {{ old('status_pembayaran', $sp) === 'sudah_bayar' ? 'selected' : '' }}>Sudah Bayar</option>
                        </select>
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
                </div>
            </div>

            {{-- Update Status & Aksi Simpan --}}
            <div class="card border-0 shadow-sm" style="border-radius:16px;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;border-radius:10px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-arrow-repeat" style="color:#2DB523;font-size:16px;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">Update Status Pesanan</h6>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label text-muted" style="font-size:13px;">Status</label>
                        <select name="status" id="status" class="form-select" style="border-radius:10px;font-size:14px;" onchange="toggleAlasanPembatalan(this.value)">
                            <option value="pending"     {{ old('status', $pesanan->status) === 'pending'     ? 'selected' : '' }}>⏳ Pending</option>
                            <option value="diproses"    {{ old('status', $pesanan->status) === 'diproses'    ? 'selected' : '' }}>📦 Diproses</option>
                            <option value="dikirim"     {{ old('status', $pesanan->status) === 'dikirim'     ? 'selected' : '' }}>🚚 Dikirim</option>
                            <option value="tiba"        {{ old('status', $pesanan->status) === 'tiba'        ? 'selected' : '' }}>📍 Tiba di Lokasi</option>
                            <option value="siap_diambil"{{ old('status', $pesanan->status) === 'siap_diambil'? 'selected' : '' }}>🏪 Siap Diambil</option>
                            <option value="selesai"     {{ old('status', $pesanan->status) === 'selesai'     ? 'selected' : '' }}>✅ Selesai</option>
                            <option value="dibatalkan"  {{ old('status', $pesanan->status) === 'dibatalkan'  ? 'selected' : '' }}>❌ Dibatalkan</option>
                        </select>
                    </div>

                    <div class="mb-3" id="wrapperAlasanPembatalan" style="{{ old('status', $pesanan->status) === 'dibatalkan' ? '' : 'display:none;' }}">
                        <label for="alasan_pembatalan" class="form-label text-muted" style="font-size:13px;">Alasan Pembatalan</label>
                        <input type="text" name="alasan_pembatalan" id="alasan_pembatalan" class="form-control" style="border-radius:8px;font-size:13px;" value="{{ old('alasan_pembatalan', $pesanan->alasan_pembatalan) }}" placeholder="Alasan pembatalan...">
                    </div>

                    <button type="submit" class="btn w-100 fw-bold mb-2" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px;">
                        <i class="bi bi-check-lg me-2"></i>Simpan Perubahan
                    </button>
                    <a href="/admin/pesanan" class="btn btn-sm btn-outline-secondary w-100" style="border-radius:10px;padding:8px;">
                        Batal
                    </a>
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
        const displayRightTotal = document.getElementById('displayRightTotal');

        if (displayOngkir) displayOngkir.textContent = formatRupiah(ongkirVal);
        if (displayTotal) displayTotal.textContent = formatRupiah(totalAkhir);
        if (displayRightTotal) displayRightTotal.textContent = formatRupiah(totalAkhir);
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
