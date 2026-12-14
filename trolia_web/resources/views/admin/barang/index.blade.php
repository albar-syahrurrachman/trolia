@extends('admin.layouts.app')

@section('title', 'Daftar Produk')

@section('content')
<style>
    .barang-table { border-collapse: collapse; width: 100%; }
    .barang-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .barang-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .barang-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .barang-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .barang-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .barang-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .barang-table .barang-name-cell {
        width: 220px;
        max-width: 220px;
        white-space: normal;
        overflow-wrap: anywhere;
    }
    .barang-name-text {
        display: block;
        line-height: 1.4;
        white-space: normal;
        overflow-wrap: anywhere;
    }
    .barang-table .barang-category-cell {
        width: 130px;
        max-width: 130px;
        white-space: normal;
    }
    .barang-category-badge {
        display: inline-block;
        box-sizing: border-box;
        max-width: 100%;
        line-height: 1.35;
        white-space: normal;
        overflow-wrap: anywhere;
    }
    .barang-status-cell { text-align: center; }
    .barang-status-icon {
        display: inline-flex;
        width: 30px;
        height: 30px;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 15px;
    }
    .barang-status-active { background: #E8F5E9; color: #2DB523; }
    .barang-status-inactive { background: #f0f0f0; color: #6b7280; }
    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFFBE6; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #f59e0b; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #f59e0b; color: #fff; }
    .btn-hapus {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0F0; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #e53935; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-hapus:hover { background: #e53935; color: #fff; }
    .btn-tambah {
        padding: 9px 20px; border-radius: 8px;
        background: #2DB523; color: #fff;
        font-size: 13px; font-weight: 600;
        text-decoration: none; border: none;
        display: inline-flex; align-items: center; gap: 6px;
        transition: background 0.15s;
    }
    .btn-tambah:hover { background: #259b1e; color: #fff; }
</style>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Daftar Produk</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua produk yang tersedia di Trolia.</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <form id="bulk-delete-form" action="{{ route('admin.barang.bulk-destroy') }}" method="POST" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger" id="bulk-delete-button" disabled>
                <i class="bi bi-trash me-1"></i> Hapus Terpilih
                <span class="ms-1">(<span id="selected-product-count">0</span>)</span>
            </button>
        </form>
        <div style="background:#E8F5E9;padding:8px 14px;border-radius:8px;font-size:13px;color:#2DB523;font-weight:600;">
            <i class="bi bi-box"></i> Total: {{ $barangs->count() }} produk
        </div>
        <a href="/admin/barang/create" class="btn-tambah">
            <i class="bi bi-plus-lg"></i> Tambah Produk
        </a>
        <a href="{{ route('admin.barang.import') }}" class="btn-tambah" style="background:#198754;">
            <i class="bi bi-file-earmark-spreadsheet"></i> Import Excel
        </a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($barangs->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-box" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Belum ada produk terdaftar.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="barang-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:48px;">
                            <input type="checkbox" class="form-check-input" id="select-all-products" aria-label="Pilih semua produk">
                        </th>
                        <th style="width:50px;">No</th>
                        <th style="width:60px;">Foto</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th>Stok</th>
                        <th>Harga Bronze</th>
                        <th>Status</th>
                        <th style="width:90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="js-barang-tbody">
                    @foreach($barangs as $index => $barang)
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input product-select" name="ids[]" value="{{ $barang->id }}" form="bulk-delete-form" aria-label="Pilih {{ $barang->nama }}">
                            </td>
                            <td>{{ $index + 1 }}</td>
                            <td style="text-align:center;">
                                @if($barang->foto)
                                    <img src="{{ asset('storage/' . $barang->foto) }}" alt="Foto {{ $barang->nama }}" style="width:50px;height:50px;object-fit:cover;border-radius:6px;">
                                @else
                                    <div style="width:50px;height:50px;background:#f0f0f0;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#999;">
                                        <i class="bi bi-image" style="font-size:1.2rem;"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="barang-name-cell">
                                <span class="barang-name-text" style="font-weight:600;color:#1a1a2e;">{{ $barang->nama }}</span>
                            </td>
                            <td class="barang-category-cell" style="color:#666;">
                                <span class="barang-category-badge" style="background:#f0f0f0;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:500;">
                                    {{ $barang->kategori->nama ?? '-' }}
                                </span>
                            </td>
                            <td style="color:#888;">{{ $barang->satuan }}</td>
                            <td style="font-weight:600;color:#2DB523;">
                                {{ $barang->stokBarang->jumlah ?? 0 }} pcs
                            </td>
                            <td style="font-weight:600;color:#2DB523;">
                                Rp {{ number_format($barang->harga, 0, ',', '.') }}
                            </td>
                            <td class="barang-status-cell">
                                @if($barang->is_aktif)
                                    <span class="barang-status-icon barang-status-active" role="img" aria-label="Status produk: Aktif" title="Aktif">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                    </span>
                                @else
                                    <span class="barang-status-icon barang-status-inactive" role="img" aria-label="Status produk: Nonaktif" title="Nonaktif">
                                        <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <a href="/admin/barang/{{ $barang->id }}/edit" class="btn-edit" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="/admin/barang/{{ $barang->id }}" method="POST" style="display:inline;margin:0;padding:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-hapus" title="Hapus"
                                            onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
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
    const selectedProductIds = new Set();
    const tbody = document.getElementById('js-barang-tbody');
    const selectAll = document.getElementById('select-all-products');
    const bulkDeleteForm = document.getElementById('bulk-delete-form');
    const bulkDeleteButton = document.getElementById('bulk-delete-button');
    const selectedProductCount = document.getElementById('selected-product-count');

    function updateSelectionUi() {
        if (!tbody || !bulkDeleteButton || !selectedProductCount) return;

        const checkboxes = Array.from(tbody.querySelectorAll('.product-select'));
        const selectedVisibleCount = checkboxes.filter(function(checkbox) {
            return checkbox.checked;
        }).length;

        bulkDeleteButton.disabled = selectedProductIds.size === 0;
        selectedProductCount.textContent = String(selectedProductIds.size);

        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && selectedVisibleCount === checkboxes.length;
            selectAll.indeterminate = selectedVisibleCount > 0 && selectedVisibleCount < checkboxes.length;
        }
    }

    if (tbody) {
        tbody.addEventListener('change', function(event) {
            const checkbox = event.target.closest('.product-select');
            if (!checkbox) return;

            if (checkbox.checked) {
                selectedProductIds.add(String(checkbox.value));
            } else {
                selectedProductIds.delete(String(checkbox.value));
            }
            updateSelectionUi();
        });
    }

    if (selectAll && tbody) {
        selectAll.addEventListener('change', function() {
            tbody.querySelectorAll('.product-select').forEach(function(checkbox) {
                checkbox.checked = selectAll.checked;
                if (checkbox.checked) {
                    selectedProductIds.add(String(checkbox.value));
                } else {
                    selectedProductIds.delete(String(checkbox.value));
                }
            });
            updateSelectionUi();
        });
    }

    if (bulkDeleteForm) {
        bulkDeleteForm.addEventListener('submit', function(event) {
            const selectedCount = selectedProductIds.size;
            if (selectedCount === 0 || !window.confirm(
                'Yakin ingin menghapus ' + selectedCount + ' produk terpilih? Data terkait seperti stok, ulasan, dan detail pesanan juga dapat terhapus. Tindakan ini tidak dapat dibatalkan.'
            )) {
                event.preventDefault();
            }
        });
    }

    updateSelectionUi();

    function formatRupiah(value) {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderRows(barangs) {
        if (!tbody) return;

        if (barangs.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        barangs.forEach(function(barang, index) {
            const fotoHtml = barang.foto
                ? `<img src="${barang.foto}" alt="Foto ${escapeHtml(barang.nama)}" style="width:50px;height:50px;object-fit:cover;border-radius:6px;">`
                : `<div style="width:50px;height:50px;background:#f0f0f0;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#999;"><i class="bi bi-image" style="font-size:1.2rem;"></i></div>`;

            const statusHtml = barang.is_aktif
                ? `<span class="barang-status-icon barang-status-active" role="img" aria-label="Status produk: Aktif" title="Aktif"><i class="bi bi-check-circle-fill" aria-hidden="true"></i></span>`
                : `<span class="barang-status-icon barang-status-inactive" role="img" aria-label="Status produk: Nonaktif" title="Nonaktif"><i class="bi bi-x-circle-fill" aria-hidden="true"></i></span>`;
            const isSelected = selectedProductIds.has(String(barang.id));

            html += `
                <tr>
                    <td class="text-center"><input type="checkbox" class="form-check-input product-select" name="ids[]" value="${escapeHtml(String(barang.id))}" form="bulk-delete-form" aria-label="Pilih ${escapeHtml(barang.nama)}" ${isSelected ? 'checked' : ''}></td>
                    <td>${index + 1}</td>
                    <td style="text-align:center;">${fotoHtml}</td>
                    <td class="barang-name-cell"><span class="barang-name-text" style="font-weight:600;color:#1a1a2e;">${escapeHtml(barang.nama)}</span></td>
                    <td class="barang-category-cell" style="color:#666;"><span class="barang-category-badge" style="background:#f0f0f0;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:500;">${escapeHtml(barang.kategori_nama)}</span></td>
                    <td style="color:#888;">${escapeHtml(barang.satuan)}</td>
                    <td style="font-weight:600;color:#2DB523;">${barang.stok} pcs</td>
                    <td style="font-weight:600;color:#2DB523;">${formatRupiah(barang.harga)}</td>
                    <td class="barang-status-cell">${statusHtml}</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <a href="/admin/barang/${barang.id}/edit" class="btn-edit" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="/admin/barang/${barang.id}" method="POST" style="display:inline;margin:0;padding:0;">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn-hapus" title="Hapus" onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
        updateSelectionUi();
    }

    async function refreshBarang() {
        try {
            const response = await fetch('{{ route("admin.barang.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const barangs = await response.json();
            const currentProductIds = new Set(barangs.map(function(barang) {
                return String(barang.id);
            }));
            Array.from(selectedProductIds).forEach(function(id) {
                if (!currentProductIds.has(id)) selectedProductIds.delete(id);
            });

            const newDataString = JSON.stringify(barangs);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(barangs);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshBarang, 10000);
})();
</script>

@endsection