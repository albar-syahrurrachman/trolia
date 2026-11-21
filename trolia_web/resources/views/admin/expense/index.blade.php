@extends('admin.layouts.app')

@section('title', 'Pengeluaran')

@section('content')

<style>
    .expenses-table { border-collapse: collapse; width: 100%; }
    .expenses-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .expenses-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .expenses-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .expenses-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .expenses-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .expenses-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .category-badge {
        border-radius: 20px; padding: 4px 12px;
        font-size: 11.5px; font-weight: 600;
        display: inline-block;
    }
    .category-gas { background:#E8F5E9; color:#1B5E20; }
    .category-galon { background:#E3F2FD; color:#0D47A1; }
    .category-operasional { background:#F1F3F5; color:#495057; }
    .category-default { background:#F1F3F5; color:#495057; }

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

    /* Action Buttons (Konsisten dengan Pesanan & Pemasukan) */
    .btn-action {
        width: 32px; height: 32px; border-radius: 50%;
        border: none;
        display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none;
        transition: background 0.15s, transform 0.15s;
        flex-shrink: 0;
        cursor: pointer;
    }
    .btn-action-view { background: #EEF2FF; color: #4e73df; }
    .btn-action-view:hover { background: #4e73df; color: #fff; transform: translateY(-1px); }
    .btn-action-edit { background: #FEF3C7; color: #D97706; }
    .btn-action-edit:hover { background: #D97706; color: #fff; transform: translateY(-1px); }
    .btn-action-delete { background: #FEE2E2; color: #DC2626; }
    .btn-action-delete:hover { background: #DC2626; color: #fff; transform: translateY(-1px); }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Pengeluaran</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Catat biaya isi ulang stok dan operasional harian</p>
    </div>
    <a href="{{ route('admin.expenses.create') }}" class="btn btn-trolia" style="border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;">
        <i class="bi bi-plus-circle"></i> Tambah Pengeluaran
    </a>
</div>

{{-- Stat Cards (Selalu 1 Baris & Rapi) --}}
<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body" style="padding: 1.15rem 1.25rem;">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div style="min-width: 0; flex: 1;">
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Total Pengeluaran</p>
                        <div class="stat-nominal" title="Rp {{ number_format((float) $summary['total'], 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format((float) $summary['total'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-wallet2"></i>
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
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Isi Ulang Gas</p>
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
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Isi Ulang Galon</p>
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
                        <p class="text-muted mb-1 text-truncate" style="font-size:13px; font-weight: 500;">Operasional</p>
                        <div class="stat-nominal" title="Rp {{ number_format((float) $summary['operasional'], 0, ',', '.') }}">
                            <span class="currency">Rp</span>{{ number_format((float) $summary['operasional'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="stat-card-icon">
                        <i class="bi bi-gear-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Card --}}
<div class="card mb-3" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(0,0,0,0.05);">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.expenses.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:13px;">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:13px;">Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:13px;">Tanggal Selesai</label>
                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-trolia" style="border-radius:8px;font-size:13px;font-weight:600;">Filter</button>
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary" style="border-radius:8px;font-size:13px;font-weight:600;">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($expenses->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-receipt" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Belum ada data pengeluaran.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="expenses-table">
                <thead>
                    <tr>
                        <th style="width:50px;text-align:center;">No</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Catatan</th>
                        <th>Diinput oleh</th>
                        <th style="width:115px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenses as $expense)
                        @php
                            $categoryName = $expense->category->nama ?? '-';
                            $categoryClass = match ($categoryName) {
                                'Isi Ulang GAS' => 'category-gas',
                                'Isi Ulang Galon' => 'category-galon',
                                'Operasional' => 'category-operasional',
                                default => 'category-default',
                            };
                            $notes = $expense->catatan ?: '-';
                        @endphp
                        <tr>
                            <td style="color:#888;text-align:center;">{{ method_exists($expenses, 'firstItem') ? ($expenses->firstItem() ?? 0) + $loop->index : $loop->iteration }}</td>
                            <td style="color:#888;">{{ $expense->tanggal ? $expense->tanggal->format('d M Y') : '-' }}</td>
                            <td>
                                <span class="category-badge {{ $categoryClass }}">{{ $categoryName }}</span>
                            </td>
                            <td style="color:#666;">{{ $expense->product->nama ?? '-' }}</td>
                            <td style="color:#666;">{{ $expense->qty ? number_format($expense->qty, 0, ',', '.') : '-' }}</td>
                            <td style="font-weight:600;color:#2DB523;">Rp {{ number_format((float) $expense->total_pengeluaran, 0, ',', '.') }}</td>
                            <td style="color:#666;">
                                <span title="{{ $notes === '-' ? '' : $notes }}" class="d-inline-block text-truncate" style="max-width:220px;">{{ $notes }}</span>
                            </td>
                            <td style="color:#666;">{{ $expense->user->name ?? '-' }}</td>
                            <td style="text-align:center;">
                                <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                                    <a href="{{ route('admin.expenses.show', $expense) }}" class="btn-action btn-action-view" title="Lihat Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.expenses.edit', $expense) }}" class="btn-action btn-action-edit" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.expenses.destroy', $expense) }}" method="POST" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-action-delete" title="Hapus">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($expenses, 'links'))
            <div class="px-4 pb-4">
                {!! $expenses->links() !!}
            </div>
        @endif
    @endif
</div>
@endsection
