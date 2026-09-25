@extends('admin.layouts.app')

@section('title', 'Detail Pengeluaran')

@section('content')

<style>
    .category-badge {
        border-radius: 20px; padding: 4px 12px;
        font-size: 11.5px; font-weight: 600;
        display: inline-block;
    }
    .category-gas { background:#E8F5E9; color:#1B5E20; }
    .category-galon { background:#E3F2FD; color:#0D47A1; }
    .category-operasional { background:#F1F3F5; color:#495057; }
    .category-default { background:#F1F3F5; color:#495057; }
    .detail-row { padding: 14px 0; border-bottom: 1px solid #f0f0f0; }
    .detail-row:last-child { border-bottom: none; }
    .detail-label { font-size: 12.5px; color: #888; margin-bottom: 4px; }
    .detail-value { font-size: 14.5px; color: #1a1a2e; font-weight: 500; }
</style>

@php
    $categoryName = $expense->category->nama ?? '-';
    $categoryClass = match ($categoryName) {
        'Isi Ulang GAS' => 'category-gas',
        'Isi Ulang Galon' => 'category-galon',
        'Operasional' => 'category-operasional',
        default => 'category-default',
    };
@endphp

<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Detail Pengeluaran</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Rincian data pengeluaran yang tercatat</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary" style="border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-4">
        <div class="row">
            <div class="col-md-6">
                <div class="detail-row">
                    <div class="detail-label">Tanggal</div>
                    <div class="detail-value">{{ $expense->tanggal ? $expense->tanggal->format('d M Y') : '-' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Kategori</div>
                    <div class="detail-value"><span class="category-badge {{ $categoryClass }}">{{ $categoryName }}</span></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Produk</div>
                    <div class="detail-value">{{ $expense->product->nama ?? '-' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Qty</div>
                    <div class="detail-value">{{ $expense->qty === null ? '-' : number_format($expense->qty, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-row">
                    <div class="detail-label">Harga Satuan</div>
                    <div class="detail-value">{{ $expense->harga_satuan === null ? '-' : 'Rp ' . number_format((float) $expense->harga_satuan, 0, ',', '.') }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Total Pengeluaran</div>
                    <div class="detail-value" style="color:#2DB523;font-weight:700;">Rp {{ number_format((float) $expense->total_pengeluaran, 0, ',', '.') }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Diinput oleh</div>
                    <div class="detail-value">{{ $expense->user->name ?? '-' }}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Dicatat pada</div>
                    <div class="detail-value">{{ $expense->created_at ? $expense->created_at->format('d M Y, H:i') . ' WIB' : '-' }}</div>
                </div>
            </div>
        </div>

        <div class="detail-row">
            <div class="detail-label">Catatan</div>
            <div class="detail-value" style="font-weight:400;">{{ $expense->catatan ?: '-' }}</div>
        </div>

        @if($expense->bukti_foto)
            <div class="detail-row">
                <div class="detail-label mb-2">Bukti Foto / Struk</div>
                <a href="{{ asset('storage/' . $expense->bukti_foto) }}" target="_blank">
                    <img src="{{ asset('storage/' . $expense->bukti_foto) }}" alt="Bukti" style="max-width:280px;border-radius:14px;border:1px solid #e2e8f0;">
                </a>
            </div>
        @endif
    </div>
</div>
@endsection