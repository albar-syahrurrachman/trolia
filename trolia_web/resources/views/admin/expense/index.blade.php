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
    .btn-action {
        width: 32px; height: 32px; border-radius: 50%;
        border: none;
        display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-action-view { background:#E8F5E9; color:#1B5E20; }
    .btn-action-view:hover { background:#1B5E20; color:#fff; }
    .btn-action-edit { background:#FFF3E0; color:#E65100; }
    .btn-action-edit:hover { background:#E65100; color:#fff; }
    .btn-action-delete { background:#FFEBEE; color:#C62828; }
    .btn-action-delete:hover { background:#C62828; color:#fff; }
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

<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-muted mb-2" style="font-size:13px;">Total Pengeluaran</p>
                        <h3 class="mb-0 text-lg sm:text-xl font-bold truncate max-w-full" style="color:#1a1a2e;">Rp {{ number_format((float) $summary['total'], 0, ',', '.') }}</h3>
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
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-muted mb-2" style="font-size:13px;">Isi Ulang Gas</p>
                        <h3 class="mb-0 text-lg sm:text-xl font-bold truncate max-w-full" style="color:#1a1a2e;">Rp {{ number_format((float) $summary['gas'], 0, ',', '.') }}</h3>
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
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-muted mb-2" style="font-size:13px;">Isi Ulang Galon</p>
                        <h3 class="mb-0 text-lg sm:text-xl font-bold truncate max-w-full" style="color:#1a1a2e;">Rp {{ number_format((float) $summary['galon'], 0, ',', '.') }}</h3>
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
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-muted mb-2" style="font-size:13px;">Operasional</p>
                        <h3 class="mb-0 text-lg sm:text-xl font-bold truncate max-w-full" style="color:#1a1a2e;">Rp {{ number_format((float) $summary['operasional'], 0, ',', '.') }}</h3>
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
<div class="card mb-3">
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
<div class="card">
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
                        <th style="width:50px;">No</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Catatan</th>
                        <th>Diinput oleh</th>
                        <th style="width:80px;">Aksi</th>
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
                            <td style="color:#888;">{{ method_exists($expenses, 'firstItem') ? ($expenses->firstItem() ?? 0) + $loop->index : $loop->iteration }}</td>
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
                            <td>
                                <div class="d-flex align-items-center gap-2">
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
@endsection