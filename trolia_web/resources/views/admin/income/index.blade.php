@extends('admin.layouts.app')

@section('title', 'Pemasukan')

@section('content')
<style>      
    .income-table { border-collapse: collapse; width: 100%; }
    .income-table thead tr th { background:#2DB523 !important; color:#fff !important; font-weight:600 !important; font-size:13px !important; padding:14px 16px !important; border:none !important; white-space:nowrap; }
    .income-table tbody tr { border-bottom:1px solid #f0f0f0; }
    .income-table tbody tr:nth-child(even) td { background:#fafafa !important; }
    .income-table tbody tr:nth-child(odd) td { background:#fff !important; }
    .income-table tbody tr:hover td { background:#E8F5E9 !important; }
    .income-table td { padding:13px 16px !important; vertical-align:middle !important; font-size:13.5px !important; border:none !important; }
    .income-category-badge { border-radius:20px; padding:4px 12px; font-size:11.5px; font-weight:600; display:inline-block; white-space:nowrap; }
    .income-category-gas { background:#E8F5E9; color:#1B5E20; }
    .income-category-galon { background:#E3F2FD; color:#0D47A1; }
    .income-category-other { background:#F1F3F5; color:#495057; }
    .status-badge { border-radius:20px; padding:4px 12px; font-size:11.5px; font-weight:600; display:inline-block; }
    .method-badge { border-radius:12px; padding:4px 10px; font-size:11px; font-weight:700; display:inline-block; }
    .method-delivery { background:#E3F2FD; color:#0D47A1; }
    .method-pickup { background:#E8F5E9; color:#1B5E20; }
    .income-action { width:32px; height:32px; border-radius:50%; border:none; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; flex-shrink:0; }
    .income-action-view { background:#E8F5E9; color:#1B5E20; }
    .income-action-edit { background:#FFF3E0; color:#E65100; }
    .income-action-delete { background:#FFEBEE; color:#C62828; }
</style>

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Pemasukan</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Penjualan otomatis dan pemasukan lain-lain</p>
    </div>
    <a href="{{ route('admin.incomes.create') }}" class="btn btn-trolia" style="border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;">
        <i class="bi bi-plus-circle"></i> Tambah Pemasukan
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; width: 100%;">
    <div style="flex: 1; min-width: 0;">
        <div class="card card-modern h-100">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <p class="text-muted mb-2" style="font-size:13px;">Total Pemasukan</p>
                    <h3 class="mb-0 text-lg sm:text-xl font-bold truncate max-w-full" style="color:#1a1a2e;">Rp {{ number_format((float) $summary['total'], 0, ',', '.') }}</h3>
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
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <p class="text-muted mb-2" style="font-size:13px;">Penjualan Gas</p>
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
                    <p class="text-muted mb-2" style="font-size:13px;">Penjualan Galon</p>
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
                    <p class="text-muted mb-2" style="font-size:13px;">Lain-lain</p>
                    <h3 class="mb-0 text-lg sm:text-xl font-bold truncate max-w-full" style="color:#1a1a2e;">Rp {{ number_format((float) $summary['lain'], 0, ',', '.') }}</h3>
                </div>
                <div class="stat-card-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>

<div class="card mb-3">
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

<div class="card">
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
                        <th style="width:50px;">No</th>
                        <th>Tanggal</th>
                        <th>ID Transaksi</th>
                        <th>Nama</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Total Harga</th>
                        <th style="width:50px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pemasukan as $item)
                        @php
                            $statusStyle = match ($item['status']) {
                                'selesai' => 'background:#28A745;color:#fff;',
                                'manual' => 'background:#6c757d;color:#fff;',
                                default => 'background:#999;color:#fff;',
                            };
                            $isNegative = (float) $item['total'] < 0;
                        @endphp
                        <tr>
                            <td style="color:#888;">{{ ($pemasukan->firstItem() ?? 1) + $loop->index }}</td>
                            <td style="color:#888;font-size:13px;">{{ $item['tanggal']?->format('d M Y, H:i') ?? '-' }}</td>
                            <td style="font-weight:600;color:#1a1a2e;white-space:nowrap;">{{ $item['sumber'] }}</td>
                            <td style="color:#666;">{{ $item['nama'] }}</td>
                            <td>
                                <span class="method-badge {{ $item['metode'] === 'Pickup' ? 'method-pickup' : 'method-delivery' }}">
                                    {{ $item['metode'] }}
                                </span>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="status-badge" style="{{ $statusStyle }}">
                                    {{ $item['status'] === 'manual' ? 'Manual' : ucfirst(str_replace('_', ' ', $item['status'])) }}
                                </span>
                            </td>
                            <td style="font-weight:600;color:{{ $isNegative ? '#B42318' : '#2DB523' }};">
                                {{ $isNegative ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $item['total']), 0, ',', '.') }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if($item['is_manual'])
                                        <a href="{{ route('admin.incomes.show', $item['id']) }}" class="income-action income-action-view" title="Lihat"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('admin.incomes.edit', $item['id']) }}" class="income-action income-action-edit" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form action="{{ route('admin.incomes.destroy', $item['id']) }}" method="POST" onsubmit="return confirm('Hapus pemasukan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="income-action income-action-delete" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.pesanan.show', $item['pesanan_id']) }}" class="income-action income-action-view" title="Lihat Pesanan"><i class="bi bi-eye"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $pemasukan->links() }}</div>
    @endif
</div>
@endsection
