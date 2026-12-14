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
@endphp

{{-- Header Navigation --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <a href="/admin/pesanan" class="btn btn-sm btn-outline-secondary admin-detail-back">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <div>
            <h4 class="fw-700 mb-1" style="color:#1a1a1a;">Edit Pesanan</h4>
            <p class="text-muted mb-0" style="font-size:13px;">
                {{ $pesanan->created_at ? \Carbon\Carbon::parse($pesanan->created_at)->locale('id')->isoFormat('dddd, D MMMM YYYY • HH:mm') : '-' }}
                &nbsp;•&nbsp; <span class="fw-bold text-dark">{{ $pesanan->nomor_transaksi }}</span>
            </p>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge px-3 py-2" style="font-size:13px; border-radius:20px; background:{{ $statusColor['bg'] }}; color:{{ $statusColor['color'] }};">
            {{ $statusLabelMap[$pesanan->status] ?? ucfirst($pesanan->status) }}
        </span>
        <span class="badge px-3 py-2" style="font-size:13px; border-radius:20px; background:{{ $isPickup ? '#E8F5E9' : '#D0E8FF' }}; color:{{ $isPickup ? '#1B5E20' : '#0D47A1' }};">
            {{ $isPickup ? 'Pickup' : 'Delivery' }}
        </span>

        <a href="/admin/pesanan/{{ $pesanan->id }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;">
            <i class="bi bi-eye me-1"></i> Lihat Detail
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
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Terjadi kesalahan pengisian form:</div>
        <ul class="mb-0 ps-3" style="font-size:13px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Main Form Card (Identik dengan Modal Buat Pesanan Manual) --}}
<div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body p-4">
        <form action="{{ route('admin.pesanan.update', $pesanan->id) }}" method="POST" id="editPesananForm" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="_from_edit" value="1">
            <input type="hidden" name="items_json" id="items_json" value="">

            {{-- 1. Mode Pembeli (Radio Toggle) --}}
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <label class="form-label fw-bold">Mode Pembeli</label>
                    <div class="btn-group w-100" role="group" aria-label="Mode pembeli">
                        <input type="radio" class="btn-check" name="mode" id="mode_manual" value="manual" {{ $initialMode === 'manual' ? 'checked' : '' }}>
                        <label class="btn btn-outline-success" for="mode_manual">Input Manual</label>

                        <input type="radio" class="btn-check" name="mode" id="mode_akun_terdaftar" value="akun_terdaftar" {{ $initialMode === 'akun_terdaftar' ? 'checked' : '' }}>
                        <label class="btn btn-outline-success" for="mode_akun_terdaftar">Akun Terdaftar</label>
                    </div>
                    <input type="hidden" name="user_id" id="selected_user_id" value="{{ $pesanan->user_id ?? '' }}">
                    <input type="hidden" id="selected_user_tier" value="{{ $initialTier }}">
                </div>
            </div>

            {{-- 2. Baris 1: Nama/Cari Akun, Metode Pembayaran, Tanggal Transaksi --}}
            <div class="row g-3 mb-3">
                <div class="col-md-4" id="manualBuyerNameWrap" style="{{ $initialMode === 'manual' ? '' : 'display:none;' }}">
                    <label for="nama_pembeli_manual" class="form-label fw-semibold">Nama Pembeli</label>
                    <input type="text" id="nama_pembeli_manual" name="nama_pembeli_manual" class="form-control" maxlength="255"
                           value="{{ old('nama_pembeli_manual', $pesanan->nama_pembeli_manual) }}">
                </div>

                <div class="col-md-4" id="registeredUserSearchWrap" style="{{ $initialMode === 'akun_terdaftar' ? '' : 'display:none;' }} position:relative;">
                    <label for="cari_akun_input" class="form-label fw-semibold">Cari Akun Terdaftar</label>
                    <input type="text" id="cari_akun_input" class="form-control" placeholder="Ketik nama / email akun pelanggan" autocomplete="off"
                           value="{{ $pesanan->user ? ($pesanan->user->name . ' (' . ($pesanan->user->email ?? format_phone_local($pesanan->user->whatsapp)) . ')') : '' }}">
                    <div id="searchUserResults" class="list-group position-absolute w-100 mt-1 shadow-sm" style="z-index:20;display:none;max-height:220px;overflow:auto;border-radius:10px;border:1px solid #e5e7eb;background:#fff;"></div>
                </div>

                <div class="col-md-4">
                    <label for="metode_pembayaran" class="form-label fw-semibold">Metode Pembayaran</label>
                    <select id="metode_pembayaran" name="metode_pembayaran" class="form-select" required>
                        <option value="cash" {{ old('metode_pembayaran', $pesanan->metode_pembayaran ?? $pesanan->metode) === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="transfer" {{ old('metode_pembayaran', $pesanan->metode_pembayaran ?? $pesanan->metode) === 'transfer' ? 'selected' : '' }}>Transfer Manual</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="tanggal_transaksi" class="form-label fw-semibold">Tanggal Transaksi</label>
                    <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" class="form-control" required
                           value="{{ old('tanggal_transaksi', $pesanan->created_at ? $pesanan->created_at->format('Y-m-d') : date('Y-m-d')) }}">
                </div>
            </div>

            {{-- 3. Bukti Transfer Wrapper --}}
            <div class="mb-3" id="buktiTransferWrapper" style="{{ in_array(old('metode_pembayaran', $pesanan->metode_pembayaran ?? $pesanan->metode), ['transfer']) ? '' : 'display:none;' }}">
                <label for="bukti_transfer_manual" class="form-label fw-semibold">Bukti Transfer (Opsional)</label>
                @if($pesanan->pembayaran && $pesanan->pembayaran->bukti_transfer)
                    <div class="d-flex align-items-center gap-3 p-2 border rounded mb-2" style="background:#F9FAFB;">
                        <img src="{{ asset('storage/' . $pesanan->pembayaran->bukti_transfer) }}" alt="Bukti Transfer"
                             style="width:55px; height:55px; object-fit:cover; border-radius:8px; border:1px solid #E5E7EB; cursor:pointer;"
                             onclick="window.open(this.src, '_blank')">
                        <div>
                            <p class="mb-0 fw-bold" style="font-size:13px;">Bukti transfer tersimpan</p>
                            <small class="text-muted">Pilih file baru di bawah jika ingin mengganti bukti transfer.</small>
                        </div>
                    </div>
                @endif
                <input type="file" id="bukti_transfer_manual" name="bukti_transfer" class="form-control" accept="image/*">
                <small class="text-muted" style="font-size:12px;">Bisa diisi file gambar jika ingin mengganti/memperbarui bukti transfer sebagai arsip.</small>
            </div>

            {{-- 4. Baris 2: Tier Member, Nomor HP, Email --}}
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="member_tier_manual" class="form-label fw-semibold">Tier Member</label>
                    <select id="member_tier_manual" name="member_tier_manual" class="form-select" required>
                        <option value="bronze" {{ old('member_tier_manual', $initialTier) === 'bronze' ? 'selected' : '' }}>Bronze (Pelanggan Biasa)</option>
                        <option value="silver" {{ old('member_tier_manual', $initialTier) === 'silver' ? 'selected' : '' }}>Silver (Mitra)</option>
                        <option value="gold" {{ old('member_tier_manual', $initialTier) === 'gold' ? 'selected' : '' }}>Gold (Karyawan)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="whatsapp_pembeli_manual" class="form-label fw-semibold">Nomor HP (Opsional)</label>
                    @php
                        $nomorHpPembeli = old('whatsapp_pembeli_manual', $pesanan->whatsapp_pembeli_manual ?? ($pesanan->user->whatsapp ?? ''));
                    @endphp
                    <input type="text" id="whatsapp_pembeli_manual" name="whatsapp_pembeli_manual" class="form-control" placeholder="Contoh: 08123456789"
                           value="{{ $nomorHpPembeli !== '' ? format_phone_local($nomorHpPembeli) : '' }}">
                </div>
                <div class="col-md-4">
                    <label for="email_pembeli_manual" class="form-label fw-semibold">Email (Opsional)</label>
                    <input type="email" id="email_pembeli_manual" name="email_pembeli_manual" class="form-control" placeholder="contoh@gmail.com"
                           value="{{ old('email_pembeli_manual', $pesanan->email_pembeli_manual ?? ($pesanan->user->email ?? '')) }}">
                </div>
            </div>

            {{-- 5. Baris 3: Status Pesanan & Alasan Pembatalan --}}
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="status" class="form-label fw-semibold">Status Pesanan</label>
                    <select id="status" name="status" class="form-select" required onchange="toggleAlasanPembatalan(this.value)">
                        <option value="pending"     {{ old('status', $pesanan->status) === 'pending'     ? 'selected' : '' }}>⏳ Pending</option>
                        <option value="diproses"    {{ old('status', $pesanan->status) === 'diproses'    ? 'selected' : '' }}>📦 Diproses</option>
                        <option value="dikirim"     {{ old('status', $pesanan->status) === 'dikirim'     ? 'selected' : '' }}>🚚 Dikirim</option>
                        <option value="tiba"        {{ old('status', $pesanan->status) === 'tiba'        ? 'selected' : '' }}>📍 Tiba di Lokasi</option>
                        <option value="siap_diambil"{{ old('status', $pesanan->status) === 'siap_diambil'? 'selected' : '' }}>🏪 Siap Diambil</option>
                        <option value="selesai"     {{ old('status', $pesanan->status) === 'selesai'     ? 'selected' : '' }}>✅ Selesai</option>
                        <option value="dibatalkan"  {{ old('status', $pesanan->status) === 'dibatalkan'  ? 'selected' : '' }}>❌ Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-8" id="wrapperAlasanPembatalan" style="{{ old('status', $pesanan->status) === 'dibatalkan' ? '' : 'display:none;' }}">
                    <label for="alasan_pembatalan" class="form-label fw-semibold">Alasan Pembatalan</label>
                    <input type="text" id="alasan_pembatalan" name="alasan_pembatalan" class="form-control" placeholder="Contoh: Permintaan pembeli / Stok barang tidak tersedia"
                           value="{{ old('alasan_pembatalan', $pesanan->alasan_pembatalan) }}">
                    <small class="text-muted" style="font-size:11.5px;">*Jika dibatalkan, stok barang akan otomatis dikembalikan ke gudang.</small>
                </div>
            </div>

            {{-- 6. Daftar Produk (Tabel Dinamis Persis Modal Foto 5) --}}
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0 fw-bold">Daftar Produk</h6>
                    <button type="button" class="btn btn-sm" id="tambahBarisProduk" style="background:#2DB523;color:#fff;border-radius:8px;padding:6px 14px;font-weight:600;">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Produk
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0" style="border-radius:12px;overflow:hidden;">
                        <thead style="background:#F8F9FA;">
                            <tr>
                                <th style="width:34%;">Produk</th>
                                <th style="width:14%;">Jumlah</th>
                                <th style="width:22%;">Harga Satuan</th>
                                <th style="width:22%;">Subtotal</th>
                                <th style="width:8%;text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="manualOrderItemsBody">
                            {{-- Baris produk dirender otomatis oleh JavaScript di bawah --}}
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 7. Total Keseluruhan & Tombol Simpan / Batal --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 border-top">
                <div class="mb-2 mb-md-0">
                    <span class="text-muted d-block" style="font-size:13px;">Total Keseluruhan</span>
                    <h4 class="fw-bold mb-0" id="manualOrderTotal" style="color:#111827;">Rp 0</h4>
                </div>
                <div class="d-flex gap-2">
                    <a href="/admin/pesanan" class="btn btn-outline-secondary px-4" style="border-radius:10px;font-weight:600;">
                        Batal
                    </a>
                    <button type="submit" class="btn px-4 fw-bold" id="submitEditPesananBtn" style="background:#2DB523;color:#fff;border-radius:10px;padding:10px 24px;">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    // State produk dan baris pesanan
    const manualOrderState = {
        products: @json($products),
        rows: @json($initialRows),
    };

    if (!manualOrderState.rows || manualOrderState.rows.length === 0) {
        manualOrderState.rows = [{ barang_id: null, jumlah: 1, harga_satuan: 0, subtotal: 0, is_manual_price: false }];
    }

    function formatCurrency(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function parseCurrency(value) {
        const clean = String(value || '').replace(/[^\d]/g, '');
        return Number(clean) || 0;
    }

    function getSelectedTier() {
        const mode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
        if (mode === 'akun_terdaftar') {
            return document.getElementById('selected_user_tier')?.value || 'bronze';
        }
        return document.getElementById('member_tier_manual')?.value || 'bronze';
    }

    function getSelectedProductPrice(productOrOption) {
        if (!productOrOption) return 0;
        const tier = getSelectedTier();

        if (typeof productOrOption.getAttribute === 'function') {
            if (tier === 'silver') {
                return Number(productOrOption.getAttribute('data-harga-silver')) || Number(productOrOption.getAttribute('data-harga')) || 0;
            }
            if (tier === 'gold') {
                return Number(productOrOption.getAttribute('data-harga-gold')) || Number(productOrOption.getAttribute('data-harga')) || 0;
            }
            return Number(productOrOption.getAttribute('data-harga')) || 0;
        }

        if (tier === 'silver') return Number(productOrOption.harga_silver ?? productOrOption.harga) || 0;
        if (tier === 'gold') return Number(productOrOption.harga_gold ?? productOrOption.harga) || 0;
        return Number(productOrOption.harga) || 0;
    }

    function updateManualOrderTotal() {
        const total = manualOrderState.rows.reduce((sum, row) => sum + (Number(row.subtotal) || 0), 0);
        const totalEl = document.getElementById('manualOrderTotal');
        if (totalEl) {
            totalEl.textContent = formatCurrency(total);
        }
    }

    function toggleBuktiTransferWrapper() {
        const metode = document.getElementById('metode_pembayaran')?.value;
        const wrapper = document.getElementById('buktiTransferWrapper');
        if (!wrapper) return;
        wrapper.style.display = (metode === 'transfer') ? 'block' : 'none';
    }

    function refreshProductDropdownLabels() {
        const selects = document.querySelectorAll('#manualOrderItemsBody select[name="barang_id"]');
        if (!selects.length) return;

        selects.forEach((selectEl) => {
            const currentValue = selectEl.value;
            const options = Array.from(selectEl.querySelectorAll('option'));

            options.forEach((option) => {
                if (!option.value) return;
                const product = manualOrderState.products.find((item) => Number(item.id) === Number(option.value));
                if (!product) return;
                option.textContent = `${product.nama} - ${formatCurrency(getSelectedProductPrice(product))} (Stok: ${product.stok})`;
            });

            if (currentValue) selectEl.value = currentValue;
        });
    }

    window.toggleAlasanPembatalan = function(status) {
        const wrapper = document.getElementById('wrapperAlasanPembatalan');
        const input = document.getElementById('alasan_pembatalan');
        if (!wrapper) return;
        if (status === 'dibatalkan') {
            wrapper.style.display = 'block';
            if (input && !input.value) input.value = 'Dibatalkan oleh Admin';
        } else {
            wrapper.style.display = 'none';
        }
    };

    function renderManualOrderRows() {
        const tbody = document.getElementById('manualOrderItemsBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (manualOrderState.rows.length === 0) {
            manualOrderState.rows.push({ barang_id: null, jumlah: 1, harga_satuan: 0, subtotal: 0, is_manual_price: false });
        }

        manualOrderState.rows.forEach((row, index) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select class="form-select form-select-sm" data-row-index="${index}" name="barang_id" style="border-radius:8px;" required>
                        <option value="">Pilih produk</option>
                        ${manualOrderState.products.map((product) => `
                            <option value="${product.id}" data-harga="${product.harga}" data-harga-silver="${product.harga_silver ?? product.harga}" data-harga-gold="${product.harga_gold ?? product.harga}" data-stok="${product.stok}">
                                ${product.nama} - ${formatCurrency(getSelectedProductPrice(product))} (Stok: ${product.stok})
                            </option>
                        `).join('')}
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" data-row-index="${index}" name="jumlah" min="1" value="${row.jumlah}" style="border-radius:8px;" required>
                </td>
                <td>
                    <input type="text" inputmode="numeric" class="form-control form-control-sm" data-row-index="${index}" name="harga_satuan" value="${formatCurrency(row.harga_satuan)}" style="border-radius:8px;" required>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm" value="${formatCurrency(row.subtotal)}" readonly style="border-radius:8px;background:#F8F9FA;">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" style="border-radius:8px;" onclick="removeManualOrderRow(${index})" ${manualOrderState.rows.length === 1 ? 'disabled' : ''}>
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);

            const selectEl = tr.querySelector('select[name="barang_id"]');
            const jumlahEl = tr.querySelector('input[name="jumlah"]');
            const hargaEl = tr.querySelector('input[name="harga_satuan"]');

            if (row.barang_id) {
                selectEl.value = String(row.barang_id);
            }

            selectEl.addEventListener('change', function () {
                const selectedOption = this.selectedOptions[0];
                const rowIndex = Number(this.dataset.rowIndex);
                const nextPrice = getSelectedProductPrice(selectedOption || manualOrderState.products.find(p => Number(p.id) === Number(this.value)));

                manualOrderState.rows[rowIndex].barang_id = selectedOption ? Number(selectedOption.value) : null;
                manualOrderState.rows[rowIndex].is_manual_price = false;
                manualOrderState.rows[rowIndex].jumlah = Math.max(1, Number(manualOrderState.rows[rowIndex].jumlah) || 1);
                manualOrderState.rows[rowIndex].harga_satuan = Number(nextPrice) || 0;
                manualOrderState.rows[rowIndex].subtotal = manualOrderState.rows[rowIndex].harga_satuan * manualOrderState.rows[rowIndex].jumlah;

                jumlahEl.value = manualOrderState.rows[rowIndex].jumlah;
                hargaEl.value = formatCurrency(manualOrderState.rows[rowIndex].harga_satuan);
                tr.querySelector('input[readonly]').value = formatCurrency(manualOrderState.rows[rowIndex].subtotal);
                updateManualOrderTotal();
            });

            jumlahEl.addEventListener('input', function () {
                const rowIndex = Number(this.dataset.rowIndex);
                const jumlah = Math.max(1, Number(this.value) || 1);
                manualOrderState.rows[rowIndex].jumlah = jumlah;
                const selected = document.querySelectorAll('#manualOrderItemsBody select[name="barang_id"]')[rowIndex]?.selectedOptions[0];
                const product = manualOrderState.products.find((p) => Number(p.id) === Number(manualOrderState.rows[rowIndex].barang_id));
                const basePrice = manualOrderState.rows[rowIndex].is_manual_price
                    ? manualOrderState.rows[rowIndex].harga_satuan
                    : getSelectedProductPrice(selected || product);

                manualOrderState.rows[rowIndex].harga_satuan = Number(basePrice) || 0;
                manualOrderState.rows[rowIndex].subtotal = manualOrderState.rows[rowIndex].harga_satuan * manualOrderState.rows[rowIndex].jumlah;

                tr.querySelector('input[readonly]').value = formatCurrency(manualOrderState.rows[rowIndex].subtotal);
                updateManualOrderTotal();
            });

            hargaEl.addEventListener('input', function () {
                const rowIndex = Number(this.dataset.rowIndex);
                manualOrderState.rows[rowIndex].is_manual_price = true;
                manualOrderState.rows[rowIndex].harga_satuan = parseCurrency(this.value);
                manualOrderState.rows[rowIndex].subtotal = manualOrderState.rows[rowIndex].harga_satuan * (Number(manualOrderState.rows[rowIndex].jumlah) || 1);

                this.value = formatCurrency(manualOrderState.rows[rowIndex].harga_satuan);
                tr.querySelector('input[readonly]').value = formatCurrency(manualOrderState.rows[rowIndex].subtotal);
                updateManualOrderTotal();
            });
        });

        updateManualOrderTotal();
    }

    window.removeManualOrderRow = function(index) {
        if (manualOrderState.rows.length <= 1) return;
        manualOrderState.rows.splice(index, 1);
        renderManualOrderRows();
    };

    function addManualOrderRow() {
        manualOrderState.rows.push({ barang_id: null, jumlah: 1, harga_satuan: 0, subtotal: 0, is_manual_price: false });
        renderManualOrderRows();
    }

    // Toggle Mode Pembeli (Input Manual vs Akun Terdaftar)
    function switchMode(mode) {
        const manualNameWrap = document.getElementById('manualBuyerNameWrap');
        const searchWrap = document.getElementById('registeredUserSearchWrap');
        const tierSelect = document.getElementById('member_tier_manual');

        if (mode === 'akun_terdaftar') {
            if (manualNameWrap) manualNameWrap.style.display = 'none';
            if (searchWrap) searchWrap.style.display = 'block';
            if (tierSelect) {
                tierSelect.disabled = true;
                tierSelect.value = document.getElementById('selected_user_tier')?.value || 'bronze';
            }
        } else {
            if (manualNameWrap) manualNameWrap.style.display = 'block';
            if (searchWrap) searchWrap.style.display = 'none';
            if (tierSelect) tierSelect.disabled = false;
        }

        refreshProductDropdownLabels();
        manualOrderState.rows.forEach((row, index) => {
            if (!row.is_manual_price && row.barang_id) {
                const product = manualOrderState.products.find((p) => Number(p.id) === Number(row.barang_id));
                if (product) {
                    row.harga_satuan = getSelectedProductPrice(product);
                    row.subtotal = row.harga_satuan * row.jumlah;
                }
            }
        });
        renderManualOrderRows();
    }

    // Autocomplete pencarian akun terdaftar
    async function fetchRegisteredUsers(query = '') {
        const resultsWrap = document.getElementById('searchUserResults');
        if (!resultsWrap) return;

        try {
            const params = new URLSearchParams();
            if (query) params.set('q', query);
            const response = await fetch(`{{ route('admin.pesanan.search-user') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Gagal memuat akun pengguna.');
            const users = await response.json();

            resultsWrap.innerHTML = '';
            if (!users.length) {
                resultsWrap.innerHTML = '<div class="p-2 text-muted" style="font-size:13px;">Tidak ada akun ditemukan.</div>';
                resultsWrap.style.display = 'block';
                return;
            }

            users.forEach((user) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action text-start';
                btn.style.fontSize = '13px';
                const displayedPhone = user.whatsapp_local || user.whatsapp || '-';
                btn.innerHTML = `<strong>${user.name}</strong> <span class="text-muted">(${user.email || displayedPhone})</span> - <span class="badge bg-secondary">${user.member_tier || 'bronze'}</span>`;
                btn.addEventListener('click', () => {
                    document.getElementById('selected_user_id').value = user.id;
                    document.getElementById('selected_user_tier').value = user.member_tier || 'bronze';
                    document.getElementById('cari_akun_input').value = `${user.name} (${user.email || displayedPhone})`;
                    document.getElementById('whatsapp_pembeli_manual').value = user.whatsapp_local || user.whatsapp || '';
                    document.getElementById('email_pembeli_manual').value = user.email || '';

                    const tierSelect = document.getElementById('member_tier_manual');
                    if (tierSelect) {
                        tierSelect.value = user.member_tier || 'bronze';
                        tierSelect.disabled = true;
                    }
                    resultsWrap.style.display = 'none';
                    switchMode('akun_terdaftar');
                });
                resultsWrap.appendChild(btn);
            });
            resultsWrap.style.display = 'block';
        } catch (e) {
            resultsWrap.style.display = 'none';
        }
    }

    // Event listeners
    document.getElementById('tambahBarisProduk')?.addEventListener('click', addManualOrderRow);

    document.querySelectorAll('input[name="mode"]').forEach((radio) => {
        radio.addEventListener('change', function () {
            switchMode(this.value);
        });
    });

    document.getElementById('member_tier_manual')?.addEventListener('change', function () {
        refreshProductDropdownLabels();
        manualOrderState.rows.forEach((row) => {
            if (!row.is_manual_price && row.barang_id) {
                const product = manualOrderState.products.find((p) => Number(p.id) === Number(row.barang_id));
                if (product) {
                    row.harga_satuan = getSelectedProductPrice(product);
                    row.subtotal = row.harga_satuan * row.jumlah;
                }
            }
        });
        renderManualOrderRows();
    });

    document.getElementById('metode_pembayaran')?.addEventListener('change', toggleBuktiTransferWrapper);

    const cariAkunInput = document.getElementById('cari_akun_input');
    if (cariAkunInput) {
        let debounceTimer;
        cariAkunInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetchRegisteredUsers(this.value.trim());
            }, 300);
        });
        cariAkunInput.addEventListener('focus', function () {
            fetchRegisteredUsers(this.value.trim());
        });
    }

    document.addEventListener('click', function (e) {
        const searchWrap = document.getElementById('registeredUserSearchWrap');
        const resultsWrap = document.getElementById('searchUserResults');
        if (searchWrap && resultsWrap && !searchWrap.contains(e.target)) {
            resultsWrap.style.display = 'none';
        }
    });

    // Form submit serialization
    document.getElementById('editPesananForm')?.addEventListener('submit', function (e) {
        const validRows = manualOrderState.rows.filter(r => r.barang_id !== null && Number(r.jumlah) > 0);
        if (validRows.length === 0) {
            e.preventDefault();
            alert('Pilih minimal satu produk pada daftar produk!');
            return;
        }

        const itemsData = validRows.map(r => ({
            barang_id: Number(r.barang_id),
            jumlah: Number(r.jumlah),
            harga_satuan: Number(r.harga_satuan),
        }));

        document.getElementById('items_json').value = JSON.stringify(itemsData);

        // Jika tier select disabled karena akun_terdaftar, aktifkan sejenak agar nilainya terkirim
        const tierSelect = document.getElementById('member_tier_manual');
        if (tierSelect && tierSelect.disabled) {
            tierSelect.disabled = false;
        }
    });

    // Initial render
    renderManualOrderRows();
    toggleBuktiTransferWrapper();
    switchMode('{{ $initialMode }}');
})();
</script>
@endsection
