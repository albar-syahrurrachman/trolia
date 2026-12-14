@extends('admin.layouts.app')

@section('title', 'Manajemen Stok')

@section('content')
@php
    $barangTerpilih = $barangs->firstWhere('id', old('barang_id'));
@endphp

<style>
    .stock-photo {
        width: 50px;
        height: 50px;
        flex: 0 0 50px;
        object-fit: cover;
        border-radius: 6px;
    }

    .stock-photo-placeholder {
        display: inline-flex;
        flex: 0 0 50px;
        width: 50px;
        height: 50px;
        align-items: center;
        justify-content: center;
        color: #999;
        background: #f0f0f0;
        border-radius: 6px;
        font-size: 1.2rem;
    }

    .stock-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }

    .stock-table thead tr th {
        padding: 14px 16px;
        color: #fff;
        background: #2DB523;
        border: 0;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }

    .stock-table thead th:first-child {
        border-radius: 6px 0 0 6px;
    }

    .stock-table thead th:last-child {
        border-radius: 0 6px 6px 0;
    }

    .stock-table tbody tr {
        border-bottom: 1px solid #f0f0f0;
    }

    .stock-table tbody tr:nth-child(even) td {
        background: #fafafa;
    }

    .stock-table tbody tr:hover td {
        background: #E8F5E9;
    }

    .stock-table td {
        padding: 13px 16px;
        border: 0;
        font-size: 13.5px;
        vertical-align: middle;
    }

    .stock-filters .form-control,
    .stock-filters .form-select,
    .history-filters .form-control,
    .history-filters .form-select {
        min-height: 40px;
        border-radius: 8px;
        font-size: 13px;
    }

    .stock-calendar {
        position: fixed;
        z-index: 1080;
        width: min(280px, calc(100vw - 16px));
        max-height: calc(100vh - 24px);
        padding: 12px;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16);
        overflow-y: auto;
    }

    .stock-calendar-header,
    .stock-calendar-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .stock-calendar-header {
        margin-bottom: 10px;
    }

    .stock-calendar-title {
        color: #1f2937;
        font-size: 13px;
        font-weight: 700;
        text-transform: capitalize;
    }

    .stock-calendar-nav {
        display: inline-flex;
        width: 32px;
        height: 32px;
        align-items: center;
        justify-content: center;
        color: #475569;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .stock-calendar-nav:hover {
        color: #218c1c;
        background: #f0f9ef;
    }

    .stock-calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 3px;
        text-align: center;
    }

    .stock-calendar-weekday {
        padding: 5px 0;
        color: #64748b;
        font-size: 10px;
        font-weight: 700;
    }

    .stock-calendar-day {
        width: 32px;
        height: 32px;
        justify-self: center;
        color: #334155;
        background: transparent;
        border: 0;
        border-radius: 50%;
        font-size: 12px;
    }

    .stock-calendar-day:hover {
        color: #218c1c;
        background: #e8f5e9;
    }

    .stock-calendar-day.is-today {
        color: #218c1c;
        box-shadow: inset 0 0 0 1px #b7e5b3;
    }

    .stock-calendar-day.is-selected {
        color: #fff;
        background: #2DB523;
    }

    .stock-calendar-footer {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #eef0f2;
    }

    .stock-calendar-footer button {
        padding: 4px 6px;
        color: #218c1c;
        background: transparent;
        border: 0;
        font-size: 12px;
        font-weight: 600;
    }

    .stock-calendar-footer button:hover {
        text-decoration: underline;
    }

    .stock-calendar-trigger {
        min-width: 42px;
        color: #52616b;
        background: #fff;
        border-color: #dee2e6;
    }

    .stock-calendar-trigger i {
        font-size: 16px;
    }

    .stock-calendar-trigger:hover,
    .stock-calendar-trigger[aria-expanded="true"] {
        color: #218c1c;
        background: #f0f9ef;
        border-color: #a7dca3;
    }

    .history-filters .input-group > .form-control {
        border-radius: 8px 0 0 8px;
    }

    .history-filters .input-group > .btn {
        border-radius: 0 8px 8px 0;
    }

    .stock-search-icon {
        position: absolute;
        z-index: 3;
        top: 50%;
        left: 13px;
        color: #7b8790;
        transform: translateY(-50%);
    }

    .stock-tabs .nav-link {
        color: #657079;
        font-weight: 600;
        border: 0;
        border-bottom: 2px solid transparent;
        border-radius: 0;
    }

    .stock-tabs .nav-link.active {
        color: #20a928;
        background: transparent;
        border-bottom-color: #20a928;
    }
</style>

<div class="mb-4">
    <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Manajemen Stok</h4>
    <p class="text-muted mb-0" style="font-size:13px;">Catat penambahan atau pengurangan stok produk.</p>
</div>

<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-1">Catat Perubahan Stok</h5>
        <p class="text-muted small mb-3">Stok masuk menambah jumlah. Stok keluar mengurangi jumlah.</p>
        <form action="{{ route('admin.stok.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="tipe" class="form-label fw-semibold">Perubahan</label>
                    <select class="form-select" id="tipe" name="tipe" required>
                        <option value="masuk" {{ old('tipe', 'masuk') === 'masuk' ? 'selected' : '' }}>Stok masuk</option>
                        <option value="keluar" {{ old('tipe') === 'keluar' ? 'selected' : '' }}>Stok keluar</option>
                    </select>
                    @error('tipe') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="barang_id" class="form-label fw-semibold">Produk</label>
                    <select class="form-select" id="barang_id" name="barang_id" required>
                        <option value="">Pilih produk</option>
                        @foreach($barangs as $barang)
                            <option
                                value="{{ $barang->id }}"
                                data-name="{{ $barang->nama }}"
                                data-photo="{{ $barang->foto ? asset('storage/' . $barang->foto) : '' }}"
                                data-stock="{{ number_format($barang->stokBarang->jumlah ?? 0, 0, ',', '.') }} {{ $barang->satuan }}"
                                {{ (string) old('barang_id') === (string) $barang->id ? 'selected' : '' }}>
                                {{ $barang->nama }}
                            </option>
                        @endforeach
                    </select>
                    <div id="selected-product" class="d-flex align-items-center gap-2 mt-2 {{ $barangTerpilih ? '' : 'd-none' }}">
                        <img
                            id="selected-product-photo"
                            class="stock-photo {{ $barangTerpilih && $barangTerpilih->foto ? '' : 'd-none' }}"
                            @if($barangTerpilih && $barangTerpilih->foto) src="{{ asset('storage/' . $barangTerpilih->foto) }}" @endif
                            alt="Foto {{ $barangTerpilih->nama ?? 'produk' }}">
                        <span id="selected-product-placeholder" class="stock-photo-placeholder {{ $barangTerpilih && $barangTerpilih->foto ? 'd-none' : '' }}" role="img" aria-label="Foto produk tidak tersedia">
                            <i class="bi bi-image" aria-hidden="true"></i>
                        </span>
                        <div class="small">
                            <div id="selected-product-name" class="fw-semibold">{{ $barangTerpilih->nama ?? '' }}</div>
                            <div class="text-muted">Stok tersedia: <span id="selected-product-stock">{{ $barangTerpilih ? number_format($barangTerpilih->stokBarang->jumlah ?? 0, 0, ',', '.') . ' ' . $barangTerpilih->satuan : '' }}</span></div>
                        </div>
                    </div>
                    @error('barang_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label for="jumlah" class="form-label fw-semibold">Jumlah perubahan</label>
                    <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" step="1" value="{{ old('jumlah') }}" required>
                    @error('jumlah') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="keterangan" class="form-label fw-semibold">Alasan perubahan</label>
                    <input type="text" class="form-control" id="keterangan" name="keterangan" maxlength="500" value="{{ old('keterangan') }}" placeholder="Contoh: Pembelian dari pemasok atau barang rusak" required>
                    @error('keterangan') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-trolia px-4" style="border-radius:8px;font-weight:600;">
                        <i class="bi bi-check-lg me-1"></i> Simpan perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius:14px;">
    <div class="card-body p-0">
        <ul class="nav stock-tabs px-3 pt-2" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'stok' ? 'active' : '' }}" href="{{ route('admin.stok.index', ['tab' => 'stok']) }}">Stok produk</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'riwayat' ? 'active' : '' }}" href="{{ route('admin.stok.index', ['tab' => 'riwayat']) }}">Riwayat</a>
            </li>
        </ul>

        @if($tab === 'stok')
        <div class="p-4">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Daftar stok</h5>
                    <p class="text-muted small mb-0">Jumlah tersedia: <span id="stock-result-count">{{ $barangs->count() }}</span> produk</p>
                </div>
            </div>
            <div class="row g-2 stock-filters mb-3">
                <div class="col-12 col-lg-4">
                    <div class="position-relative">
                        <i class="bi bi-search stock-search-icon" aria-hidden="true"></i>
                        <input id="stock-search" type="search" class="form-control ps-5" placeholder="Cari nama produk atau kategori" aria-label="Cari nama produk atau kategori">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <select id="stock-category-filter" class="form-select" aria-label="Filter kategori">
                        <option value="">Semua kategori</option>
                        @foreach($kategoriBarangs as $kategori)
                            <option value="{{ $kategori->id }}">{{ $kategori->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-3 col-lg-2">
                    <select id="stock-availability-filter" class="form-select" aria-label="Filter ketersediaan stok">
                        <option value="">Semua stok</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="habis">Habis</option>
                    </select>
                </div>
                <div class="col-6 col-sm-3 col-lg-3">
                    <select id="stock-sort" class="form-select" aria-label="Urutkan produk">
                        <option value="nama">Nama: A-Z</option>
                        <option value="stok_terendah">Stok: paling sedikit</option>
                        <option value="stok_tertinggi">Stok: paling banyak</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="stock-table mb-0" id="stock-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-end">Stok tersedia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($barangs as $barang)
                            <tr
                                data-stock-row
                                data-name="{{ strtolower($barang->nama) }}"
                                data-category="{{ $barang->kategori_barang_id ?? '' }}"
                                data-quantity="{{ $barang->stokBarang->jumlah ?? 0 }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($barang->foto)
                                            <img src="{{ asset('storage/' . $barang->foto) }}" alt="Foto {{ $barang->nama }}" class="stock-photo">
                                        @else
                                            <span class="stock-photo-placeholder" role="img" aria-label="Foto produk tidak tersedia"><i class="bi bi-image" aria-hidden="true"></i></span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-semibold">{{ $barang->nama }}</div>
                                            <div class="small text-muted">{{ $barang->kategori->nama ?? 'Tanpa kategori' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end fw-semibold text-nowrap">{{ number_format($barang->stokBarang->jumlah ?? 0, 0, ',', '.') }} {{ $barang->satuan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-4">Belum ada produk.</td></tr>
                        @endforelse
                        <tr id="stock-empty-search" class="d-none"><td colspan="2" class="text-center text-muted py-4">Tidak ada produk yang sesuai dengan filter.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div class="p-4">
            <div class="mb-3">
                <h5 class="fw-bold mb-1">Riwayat perubahan</h5>
                <p class="text-muted small mb-0">Catatan stok masuk dan keluar.</p>
            </div>
            <form action="{{ route('admin.stok.index') }}" method="GET" class="row g-2 align-items-end history-filters mb-3">
                <input type="hidden" name="tab" value="riwayat">
                <div class="col-12 col-md-4">
                    <label for="history-product-filter" class="form-label small fw-semibold mb-1">Produk</label>
                    <select id="history-product-filter" name="barang_id" class="form-select">
                        <option value="">Semua produk</option>
                        @foreach($barangs as $barang)
                            <option value="{{ $barang->id }}" {{ (string) ($filters['barang_id'] ?? '') === (string) $barang->id ? 'selected' : '' }}>{{ $barang->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="history-type-filter" class="form-label small fw-semibold mb-1">Jenis</label>
                    <select id="history-type-filter" name="tipe" class="form-select">
                        <option value="">Semua</option>
                        <option value="masuk" {{ $tipe === 'masuk' ? 'selected' : '' }}>Stok masuk</option>
                        <option value="keluar" {{ $tipe === 'keluar' ? 'selected' : '' }}>Stok keluar</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="history-date-from" class="form-label small fw-semibold mb-1">Dari tanggal</label>
                    <div class="input-group position-relative history-date-field">
                        <input id="history-date-from" type="text" class="form-control" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" data-date-hidden="history-date-from-value" data-date-picker="history-date-from-picker" value="{{ !empty($filters['tanggal_dari']) ? \Carbon\Carbon::createFromFormat('Y-m-d', $filters['tanggal_dari'])->format('d/m/Y') : '' }}" aria-label="Dari tanggal, format hari/bulan/tahun">
                        <button type="button" class="btn stock-calendar-trigger" data-date-picker-trigger="history-date-from-picker" aria-controls="history-date-from-picker" aria-expanded="false" aria-label="Pilih tanggal awal" title="Pilih tanggal">
                            <i class="bi bi-calendar3" aria-hidden="true"></i>
                        </button>
                        <div id="history-date-from-picker" class="stock-calendar d-none" role="dialog" aria-label="Pilih tanggal awal"></div>
                        <input id="history-date-from-value" type="hidden" name="tanggal_dari" value="{{ $filters['tanggal_dari'] ?? '' }}">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label for="history-date-to" class="form-label small fw-semibold mb-1">Sampai tanggal</label>
                    <div class="input-group position-relative history-date-field">
                        <input id="history-date-to" type="text" class="form-control" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" data-date-hidden="history-date-to-value" data-date-picker="history-date-to-picker" value="{{ !empty($filters['tanggal_sampai']) ? \Carbon\Carbon::createFromFormat('Y-m-d', $filters['tanggal_sampai'])->format('d/m/Y') : '' }}" aria-label="Sampai tanggal, format hari/bulan/tahun">
                        <button type="button" class="btn stock-calendar-trigger" data-date-picker-trigger="history-date-to-picker" aria-controls="history-date-to-picker" aria-expanded="false" aria-label="Pilih tanggal akhir" title="Pilih tanggal">
                            <i class="bi bi-calendar3" aria-hidden="true"></i>
                        </button>
                        <div id="history-date-to-picker" class="stock-calendar d-none" role="dialog" aria-label="Pilih tanggal akhir"></div>
                        <input id="history-date-to-value" type="hidden" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] ?? '' }}">
                    </div>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-trolia flex-grow-1" style="border-radius:8px;font-size:13px;">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.stok.index', ['tab' => 'riwayat']) }}" class="btn btn-outline-secondary" style="border-radius:8px;" aria-label="Hapus filter" title="Hapus filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
                @if($errors->has('barang_id') || $errors->has('tanggal_dari') || $errors->has('tanggal_sampai'))
                    <div class="col-12 text-danger small">
                        Periksa kembali filter produk dan rentang tanggal.
                    </div>
                @endif
            </form>
            <div class="table-responsive">
                <table class="stock-table mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Produk</th>
                            <th>Perubahan</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayats as $riwayat)
                            <tr>
                                <td class="text-nowrap">{{ $riwayat->created_at->format('d M Y, H:i') }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($riwayat->barang && $riwayat->barang->foto)
                                            <img src="{{ asset('storage/' . $riwayat->barang->foto) }}" alt="Foto {{ $riwayat->barang->nama }}" class="stock-photo">
                                        @else
                                            <span class="stock-photo-placeholder" role="img" aria-label="Foto produk tidak tersedia"><i class="bi bi-image" aria-hidden="true"></i></span>
                                        @endif
                                        <div>
                                            <div class="fw-semibold">{{ $riwayat->barang->nama ?? 'Produk dihapus' }}</div>
                                            @if($riwayat->barang)
                                                <div class="small text-muted">{{ $riwayat->barang->kategori->nama ?? 'Tanpa kategori' }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    @if($riwayat->tipe === 'masuk')
                                        <span class="badge text-bg-success">+{{ number_format($riwayat->jumlah, 0, ',', '.') }} {{ $riwayat->barang->satuan ?? '' }}</span>
                                    @else
                                        <span class="badge text-bg-danger">-{{ number_format($riwayat->jumlah, 0, ',', '.') }} {{ $riwayat->barang->satuan ?? '' }}</span>
                                    @endif
                                </td>
                                <td>{{ $riwayat->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $riwayats->links() }}</div>
        </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const productSelect = document.getElementById('barang_id');
        const productPreview = document.getElementById('selected-product');
        const productPhoto = document.getElementById('selected-product-photo');
        const productPlaceholder = document.getElementById('selected-product-placeholder');
        const productName = document.getElementById('selected-product-name');
        const productStock = document.getElementById('selected-product-stock');

        if (productSelect) {
            const updateProductPreview = function () {
                const option = productSelect.options[productSelect.selectedIndex];
                if (!option || !option.value) {
                    productPreview.classList.add('d-none');
                    return;
                }

                const photo = option.dataset.photo || '';
                productName.textContent = option.dataset.name || option.textContent.trim();
                productStock.textContent = option.dataset.stock || '0';
                productPhoto.alt = option.dataset.name || option.textContent.trim();
                if (photo) {
                    productPhoto.src = photo;
                    productPhoto.classList.remove('d-none');
                    productPlaceholder.classList.add('d-none');
                } else {
                    productPhoto.removeAttribute('src');
                    productPhoto.classList.add('d-none');
                    productPlaceholder.classList.remove('d-none');
                }
                productPreview.classList.remove('d-none');
            };

            productPhoto.addEventListener('error', function () {
                productPhoto.classList.add('d-none');
                productPlaceholder.classList.remove('d-none');
            });

            productPhoto.addEventListener('load', function () {
                productPhoto.classList.remove('d-none');
                productPlaceholder.classList.add('d-none');
            });

            productSelect.addEventListener('change', updateProductPreview);
        }

        const searchInput = document.getElementById('stock-search');
        if (searchInput) {
            const rows = Array.from(document.querySelectorAll('[data-stock-row]'));
            const emptyMessage = document.getElementById('stock-empty-search');
            const categoryFilter = document.getElementById('stock-category-filter');
            const availabilityFilter = document.getElementById('stock-availability-filter');
            const sortSelect = document.getElementById('stock-sort');
            const resultCount = document.getElementById('stock-result-count');
            const tableBody = document.querySelector('#stock-table tbody');

            const applyStockFilters = function () {
                const query = searchInput.value.trim().toLocaleLowerCase();
                const category = categoryFilter.value;
                const availability = availabilityFilter.value;
                let visibleRows = 0;

                rows.forEach(function (row) {
                    const quantity = Number(row.dataset.quantity || 0);
                    const matchesSearch = row.textContent.toLocaleLowerCase().includes(query);
                    const matchesCategory = !category || row.dataset.category === category;
                    const matchesAvailability = !availability
                        || (availability === 'habis' && quantity === 0)
                        || (availability === 'tersedia' && quantity > 0);
                    const isVisible = matchesSearch && matchesCategory && matchesAvailability;

                    row.classList.toggle('d-none', !isVisible);
                    if (isVisible) visibleRows++;
                });

                rows.sort(function (a, b) {
                    const quantityA = Number(a.dataset.quantity || 0);
                    const quantityB = Number(b.dataset.quantity || 0);

                    if (sortSelect.value === 'stok_terendah') return quantityA - quantityB;
                    if (sortSelect.value === 'stok_tertinggi') return quantityB - quantityA;
                    return a.dataset.name.localeCompare(b.dataset.name, 'id');
                }).forEach(function (row) {
                    tableBody.appendChild(row);
                });

                resultCount.textContent = visibleRows;
                emptyMessage.classList.toggle('d-none', visibleRows > 0 || rows.length === 0);
            };

            [searchInput, categoryFilter, availabilityFilter, sortSelect].forEach(function (filter) {
                filter.addEventListener('input', applyStockFilters);
                filter.addEventListener('change', applyStockFilters);
            });
        }

        const parseIndonesianDate = function (value) {
            const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value.trim());
            if (!match) return '';

            const day = Number(match[1]);
            const month = Number(match[2]);
            const year = Number(match[3]);
            const date = new Date(year, month - 1, day);

            if (
                date.getFullYear() !== year
                || date.getMonth() !== month - 1
                || date.getDate() !== day
            ) {
                return '';
            }

            return `${match[3]}-${match[2]}-${match[1]}`;
        };

        const formatIndonesianDate = function (isoDate) {
            if (!isoDate) return '';
            const [year, month, day] = isoDate.split('-');
            return `${day}/${month}/${year}`;
        };

        const monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const weekdayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

        const toIsoDate = function (date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        const closeCalendars = function () {
            document.querySelectorAll('.stock-calendar').forEach(function (calendar) {
                calendar.classList.add('d-none');
            });
            document.querySelectorAll('[data-date-picker-trigger]').forEach(function (button) {
                button.setAttribute('aria-expanded', 'false');
            });
        };

        document.querySelectorAll('[data-date-hidden]').forEach(function (dateInput) {
            const hiddenInput = document.getElementById(dateInput.dataset.dateHidden);
            const calendar = document.getElementById(dateInput.dataset.datePicker);
            const button = document.querySelector(
                '[data-date-picker-trigger="' + calendar.id + '"]'
            );
            let visibleMonth = new Date();
            document.body.appendChild(calendar);

            const setDate = function (isoDate) {
                hiddenInput.value = isoDate;
                dateInput.value = formatIndonesianDate(isoDate);
                dateInput.setCustomValidity('');
                closeCalendars();
            };

            const renderCalendar = function () {
                const year = visibleMonth.getFullYear();
                const month = visibleMonth.getMonth();
                const firstDayOffset = (new Date(year, month, 1).getDay() + 6) % 7;
                const daysInMonth = new Date(year, month + 1, 0).getDate();
                const today = toIsoDate(new Date());
                const selectedDate = hiddenInput.value;
                const cells = [];

                for (let blank = 0; blank < firstDayOffset; blank++) {
                    cells.push('<span aria-hidden="true"></span>');
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    const isoDate = year + '-'
                        + String(month + 1).padStart(2, '0') + '-'
                        + String(day).padStart(2, '0');
                    const classes = ['stock-calendar-day'];
                    if (isoDate === today) classes.push('is-today');
                    if (isoDate === selectedDate) classes.push('is-selected');

                    cells.push(
                        '<button type="button" class="' + classes.join(' ') + '"'
                        + ' data-calendar-action="select" data-date="' + isoDate + '"'
                        + ' aria-label="' + day + ' ' + monthNames[month] + ' ' + year + '"'
                        + (isoDate === selectedDate ? ' aria-pressed="true"' : '')
                        + '>' + day + '</button>'
                    );
                }

                const trailingCells = (7 - (cells.length % 7)) % 7;
                for (let blank = 0; blank < trailingCells; blank++) {
                    cells.push('<span aria-hidden="true"></span>');
                }

                calendar.innerHTML = ''
                    + '<div class="stock-calendar-header">'
                    + '<button type="button" class="stock-calendar-nav" data-calendar-action="previous" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>'
                    + '<strong class="stock-calendar-title">' + monthNames[month] + ' ' + year + '</strong>'
                    + '<button type="button" class="stock-calendar-nav" data-calendar-action="next" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>'
                    + '</div>'
                    + '<div class="stock-calendar-grid" role="grid">'
                    + weekdayNames.map(function (weekday) {
                        return '<span class="stock-calendar-weekday" role="columnheader">' + weekday + '</span>';
                    }).join('')
                    + cells.join('')
                    + '</div>'
                    + '<div class="stock-calendar-footer">'
                    + '<button type="button" data-calendar-action="clear">Hapus</button>'
                    + '<button type="button" data-calendar-action="today">Hari ini</button>'
                    + '</div>';
            };

            const positionCalendar = function () {
                const triggerRect = button.getBoundingClientRect();
                const calendarRect = calendar.getBoundingClientRect();
                const calendarHeight = calendarRect.height;
                const spaceBelow = window.innerHeight - triggerRect.bottom;
                const spaceAbove = triggerRect.top;
                const openAbove = spaceBelow < calendarHeight + 8
                    && spaceAbove > calendarHeight + 8;
                const top = openAbove
                    ? triggerRect.top - calendarHeight - 6
                    : triggerRect.bottom + 6;
                const left = Math.max(
                    8,
                    Math.min(triggerRect.left, window.innerWidth - calendarRect.width - 8)
                );

                calendar.style.top = Math.max(
                    8,
                    Math.min(top, window.innerHeight - calendarHeight - 8)
                ) + 'px';
                calendar.style.left = left + 'px';
            };

            dateInput.addEventListener('input', function () {
                hiddenInput.value = parseIndonesianDate(dateInput.value);
                dateInput.setCustomValidity(
                    dateInput.value.trim() && !hiddenInput.value
                        ? 'Masukkan tanggal dengan format dd/mm/yyyy.'
                        : ''
                );
            });

            button.addEventListener('click', function (event) {
                event.stopPropagation();
                const shouldOpen = calendar.classList.contains('d-none');
                closeCalendars();
                if (!shouldOpen) return;

                const selectedDate = parseIndonesianDate(dateInput.value);
                const initialDate = selectedDate
                    ? new Date(selectedDate + 'T00:00:00')
                    : new Date();
                visibleMonth = new Date(initialDate.getFullYear(), initialDate.getMonth(), 1);
                renderCalendar();
                calendar.classList.remove('d-none');
                button.setAttribute('aria-expanded', 'true');
                positionCalendar();
            });

            calendar.addEventListener('click', function (event) {
                const actionButton = event.target.closest('[data-calendar-action]');
                if (!actionButton) return;

                const action = actionButton.dataset.calendarAction;
                if (action === 'previous') {
                    visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1);
                    renderCalendar();
                    positionCalendar();
                } else if (action === 'next') {
                    visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1);
                    renderCalendar();
                    positionCalendar();
                } else if (action === 'select') {
                    setDate(actionButton.dataset.date);
                } else if (action === 'today') {
                    setDate(toIsoDate(new Date()));
                } else if (action === 'clear') {
                    setDate('');
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('.history-date-field, .stock-calendar')) {
                closeCalendars();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeCalendars();
        });

        const historyFilterForm = document.querySelector('.history-filters');
        if (historyFilterForm) {
            historyFilterForm.addEventListener('submit', function (event) {
                if (!historyFilterForm.reportValidity()) {
                    event.preventDefault();
                }
            });
        }
    });
</script>
@endsection
