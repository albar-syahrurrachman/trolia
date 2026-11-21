@extends('admin.layouts.app')

@section('title', 'Pemasukan')

@section('content')
<style>      
    .income-table { border-collapse: collapse; width: 100%; }
    .income-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .income-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .income-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .income-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .income-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .income-table td {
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
        transition: background 0.15s, transform 0.15s;
        flex-shrink: 0;
    }
    .btn-detail:hover { background: #4e73df; color: #fff; transform: translateY(-1px); }

    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FEF3C7; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #D97706; text-decoration: none;
        transition: background 0.15s, color 0.15s, transform 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #D97706; color: #fff; transform: translateY(-1px); }

    .btn-delete {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FEE2E2; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #DC2626; text-decoration: none;
        transition: background 0.15s, color 0.15s, transform 0.15s;
        flex-shrink: 0;
        cursor: pointer;
    }
    .btn-delete:hover { background: #DC2626; color: #fff; transform: translateY(-1px); }

    .status-badge {
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-block;
    }
    .method-badge {
        border-radius: 12px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
        display: inline-block;
    }
    .method-delivery { background: #E3F2FD; color: #0D47A1; }
    .method-pickup { background: #E8F5E9; color: #1B5E20; }

    /* Stat Card Nominal Styling (Selalu 1 Baris & Responsif) */
    .stat-nominal {
        font-size: clamp(16px, 1.25vw, 20px);
        font-weight: 700;
        color: #1a1a2e;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: block;
        line-height: 1.25;
    }
    .stat-nominal .currency {
        font-size: 0.82em;
        font-weight: 600;
        color: #64748B;
        margin-right: 2px;
    }
    .stat-card-icon {
        width: 44px !important;
        height: 44px !important;
        border-radius: 10px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        background: #E8F5E9 !important;
        color: #2DB523 !important;
        font-size: 19px !important;
    }

    .pagination {
        justify-content: flex-end;
        margin-top: 16px;
    }
    .pagination .page-link {
        color: #2DB523;
        border-radius: 999px;
        border: 1px solid #2DB523;
        margin: 0 0.15rem;
        padding: 0.45rem 0.85rem;
    }
    .pagination .page-item.active .page-link {
        background: #2DB523;
        border-color: #2DB523;
        color: #fff;
        box-shadow: none;
    }
    .pagination .page-link:hover {
        background: rgba(45,181,35,0.1);
    }
    .pagination .page-item.disabled .page-link {
        color: #999;
        border-color: #e0e0e0;
        cursor: not-allowed;
    }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Pemasukan</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Penjualan otomatis dan pemasukan lain-lain</p>
    </div>
    <a href="{{ route('admin.incomes.create') }}" class="btn btn-trolia" style="border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;">
        <i class="bi bi-plus-circle"></i> Tambah Pemasukan
    </a>
</div>

{{-- Stat Cards (Selalu 1 Baris & Rapi) --}}
<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pemasukan</p>
                        <div class="stat-nominal" title="Rp {{ number_format((float) $summary['total'], 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format((float) $summary['total'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-credit-card-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Penjualan Gas</p>
                        <div class="stat-nominal" title="Rp {{ number_format((float) $summary['gas'], 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format((float) $summary['gas'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-fire"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Penjualan Galon</p>
                        <div class="stat-nominal" title="Rp {{ number_format((float) $summary['galon'], 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format((float) $summary['galon'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-droplet-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Lain-lain</p>
                        <div class="stat-nominal" title="Rp {{ number_format((float) $summary['lain'], 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format((float) $summary['lain'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Card --}}
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(0,0,0,0.05);">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.incomes.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:13px;">Kategori</label>
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $item)
                        <option value="{{ $item }}" {{ $category === $item ? 'selected' : '' }}>{{ $item }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:13px;">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:13px;">Tanggal Selesai</label>
                <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-trolia" style="border-radius:8px;font-size:13px;font-weight:600;">Filter</button>
                <a href="{{ route('admin.incomes.index') }}" class="btn btn-secondary" style="border-radius:8px;font-size:13px;font-weight:600;">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($pemasukan->isEmpty())
        <div class="card-body text-center" style="padding:40px 0;color:#aaa;">
            <i class="bi bi-cash-stack" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
            <p style="font-size:14px;margin:0;">Belum ada data pemasukan.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="income-table">
                <thead>
                    <tr>
                        <th style="width:50px;text-align:center;">No</th>
                        <th>Tanggal</th>
                        <th>ID Transaksi</th>
                        <th>Nama</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Total Harga</th>
                        <th style="width:115px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pemasukan as $item)
                        @php
                            $statusStyle = match ($item['status']) {
                                'pending' => 'background:#FFB800;color:#333;',
                                'diproses' => 'background:#17A2B8;color:#fff;',
                                'dikirim' => 'background:#007BFF;color:#fff;',
                                'tiba' => 'background:#D0E8FF;color:#0D47A1;',
                                'siap_diambil' => 'background:#FFF8E1;color:#FFA000;',
                                'selesai' => 'background:#28A745;color:#fff;',
                                'dibatalkan' => 'background:#DC3545;color:#fff;',
                                'manual' => 'background:#6c757d;color:#fff;',
                                default => 'background:#999;color:#fff;',
                            };
                            $statusLabelMap = [
                                'pending' => 'Pending',
                                'diproses' => 'Diproses',
                                'dikirim' => 'Dikirim',
                                'tiba' => 'Tiba di Lokasi',
                                'siap_diambil' => 'Siap Diambil',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                                'manual' => 'Manual',
                            ];
                            $statusLabel = $statusLabelMap[$item['status']] ?? ucfirst(str_replace('_', ' ', $item['status']));
                            $isNegative = (float) $item['total'] < 0;
                            $rowType = $item['is_manual'] ? 'income' : 'pesanan';
                            $rowId = $item['is_manual'] ? $item['id'] : $item['pesanan_id'];
                        @endphp
                        <tr data-item-type="{{ $rowType }}" data-item-id="{{ $rowId }}">
                            <td style="color:#888;text-align:center;">{{ ($pemasukan->firstItem() ?? 1) + $loop->index }}</td>
                            <td style="color:#888;font-size:13px;">{{ $item['tanggal']?->format('d M Y, H:i') ?? '-' }}</td>
                            <td style="font-weight:600;color:#1a1a2e;white-space:nowrap;">
                                @if(!$item['is_manual'])
                                    <i class="bi bi-cart-check" style="color:#aaa;font-size:12px;margin-right:4px;"></i>{{ $item['sumber'] }}
                                @else
                                    <i class="bi bi-pencil-square" style="color:#aaa;font-size:12px;margin-right:4px;"></i><span style="color:#64748B;">{{ Str::limit($item['keterangan'] ?? 'Manual', 20) }}</span>
                                @endif
                            </td>
                            <td style="color:#666;">
                                @if(!$item['is_manual'])
                                    {{ $item['nama'] }}
                                @else
                                    <span style="font-size:13px;color:#888;">{{ $item['diinput_oleh'] ? 'Oleh: '.$item['diinput_oleh'] : '-' }}</span>
                                @endif
                            </td>
                            <td>
                                @if(!$item['is_manual'])
                                    <span class="method-badge {{ $item['metode'] === 'Pickup' ? 'method-pickup' : 'method-delivery' }}">
                                        {{ $item['metode'] }}
                                    </span>
                                @else
                                    <span class="method-badge" style="background:#F1F5F9;color:#64748B;">
                                        Manual
                                    </span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="status-badge" style="{{ $statusStyle }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td style="font-weight:600;color:{{ $isNegative ? '#B42318' : '#2DB523' }};">
                                {{ $isNegative ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $item['total']), 0, ',', '.') }}
                            </td>
                            <td style="text-align:center;">
                                <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                    @if(!$item['is_manual'])
                                        {{-- Pesanan (Penjualan Sistem) --}}
                                        <a href="/admin/pesanan/{{ $item['pesanan_id'] }}" class="btn-detail" title="Lihat Detail">
                                            <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 17px;"></i>
                                        </a>
                                        <a href="/admin/pesanan/{{ $item['pesanan_id'] }}/edit" class="btn-edit" title="Edit Pesanan">
                                            <i class="bi bi-pencil" style="font-size: 14px;"></i>
                                        </a>
                                        <button type="button" class="btn-delete" title="Hapus Pesanan" onclick="konfirmasiHapusItem('pesanan', {{ $item['pesanan_id'] }}, '{{ $item['sumber'] }}')">
                                            <i class="bi bi-trash3" style="font-size: 15px;"></i>
                                        </button>
                                    @else
                                        {{-- Pemasukan Manual (Lain-lain) --}}
                                        <a href="{{ route('admin.incomes.show', $item['id']) }}" class="btn-detail" title="Lihat Detail">
                                            <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 17px;"></i>
                                        </a>
                                        <a href="{{ route('admin.incomes.edit', $item['id']) }}" class="btn-edit" title="Edit Pemasukan">
                                            <i class="bi bi-pencil" style="font-size: 14px;"></i>
                                        </a>
                                        <button type="button" class="btn-delete" title="Hapus Pemasukan" onclick="konfirmasiHapusItem('income', {{ $item['id'] }}, '{{ addslashes($item['keterangan'] ?? 'Pemasukan Manual') }}')">
                                            <i class="bi bi-trash3" style="font-size: 15px;"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            {!! $pemasukan->links() !!}
        </div>
    @endif
</div>

{{-- Modal Konfirmasi Hapus Item (Pesanan atau Pemasukan Manual) --}}
<div class="modal fade" id="hapusItemModal" tabindex="-1" aria-labelledby="hapusItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content" style="border-radius: 18px; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.15);">
            <div class="modal-body text-center p-4">
                <div style="width: 58px; height: 58px; border-radius: 50%; background: #FEE2E2; color: #DC2626; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; margin-bottom: 16px;">
                    <i class="bi bi-trash3-fill"></i>
                </div>
                <h5 id="hapusModalTitle" style="font-weight: 700; color: #1a1a2e; margin-bottom: 8px;">Hapus Data?</h5>
                <p id="hapusModalDesc" style="color: #64748B; font-size: 13.5px; line-height: 1.5; margin-bottom: 22px;">
                    Apakah Anda yakin ingin menghapus data ini?
                </p>
                <div style="display: flex; gap: 10px; justify-content: center;">
                    <button type="button" class="btn" data-bs-dismiss="modal" style="background: #F1F5F9; color: #475569; font-weight: 600; padding: 9px 20px; border-radius: 10px; font-size: 13.5px; border: none;">
                        Batal
                    </button>
                    <button type="button" id="btnKonfirmasiHapusItem" onclick="eksekusiHapusItem()" class="btn" style="background: #DC2626; color: #fff; font-weight: 600; padding: 9px 22px; border-radius: 10px; font-size: 13.5px; border: none; display: inline-flex; align-items: center; gap: 6px;">
                        <span id="btnHapusSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        <span id="btnHapusText">Ya, Hapus</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    let deleteItemType = null;
    let deleteItemId = null;

    window.konfirmasiHapusItem = function(type, id, label) {
        deleteItemType = type;
        deleteItemId = id;

        const titleEl = document.getElementById('hapusModalTitle');
        const descEl = document.getElementById('hapusModalDesc');

        if (type === 'pesanan') {
            titleEl.textContent = 'Hapus Pesanan?';
            descEl.innerHTML = 'Apakah Anda yakin ingin menghapus pesanan <strong style="color:#1a1a2e;">' + escapeHtml(label) + '</strong>?<br><span style="font-size:12px;color:#94A3B8;">Stok produk akan otomatis dikembalikan ke inventaris toko.</span>';
        } else {
            titleEl.textContent = 'Hapus Pemasukan?';
            descEl.innerHTML = 'Apakah Anda yakin ingin menghapus catatan pemasukan <strong style="color:#1a1a2e;">' + escapeHtml(label) + '</strong>?<br><span style="font-size:12px;color:#94A3B8;">Data pemasukan manual akan dihapus secara permanen.</span>';
        }

        const modalEl = document.getElementById('hapusItemModal');
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    };

    window.eksekusiHapusItem = function() {
        if (!deleteItemType || !deleteItemId) return;

        const btn = document.getElementById('btnKonfirmasiHapusItem');
        const spinner = document.getElementById('btnHapusSpinner');
        const text = document.getElementById('btnHapusText');

        if (btn) btn.disabled = true;
        if (spinner) spinner.classList.remove('d-none');
        if (text) text.textContent = 'Menghapus...';

        const url = deleteItemType === 'pesanan'
            ? '/admin/pesanan/' + deleteItemId
            : '/admin/incomes/' + deleteItemId;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        fetch(url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(async function(res) {
            const data = await res.json().catch(function() { return {}; });
            if (!res.ok) {
                throw new Error(data.message || ('Error ' + res.status));
            }
            return data;
        })
        .then(function(data) {
            if (btn) btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
            if (text) text.textContent = 'Ya, Hapus';

            const modalEl = document.getElementById('hapusItemModal');
            if (modalEl) {
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            }

            if (data.success) {
                if (typeof showToast === 'function') {
                    showToast(data.message, 'success');
                } else {
                    alert(data.message);
                }

                const row = document.querySelector('tr[data-item-type="' + deleteItemType + '"][data-item-id="' + deleteItemId + '"]');
                if (row) {
                    row.style.transition = 'all 0.35s ease';
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(20px)';
                    setTimeout(function() {
                        row.remove();
                    }, 350);
                }
            } else {
                alert(data.message || 'Gagal menghapus data.');
            }
        })
        .catch(function(err) {
            if (btn) btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
            if (text) text.textContent = 'Ya, Hapus';
            alert('Terjadi kesalahan: ' + err.message);
        });
    };

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
})();
</script>
@endsection
