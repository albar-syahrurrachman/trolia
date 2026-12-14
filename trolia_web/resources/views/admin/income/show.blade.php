@extends('admin.layouts.app')

@section('title', 'Detail Pemasukan')

@section('content')
<div class="d-flex align-items-center gap-3 mb-3">
    <a href="{{ route('admin.incomes.index') }}" class="btn btn-sm btn-outline-secondary admin-detail-back">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Detail Pemasukan</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Pemasukan manual kategori Lain-lain</p>
    </div>
</div>

<div class="card">
    <div class="card-body p-4">
        <dl class="row mb-4">
            <dt class="col-sm-3">Kategori</dt><dd class="col-sm-9">Lain-lain</dd>
            <dt class="col-sm-3">Tanggal</dt><dd class="col-sm-9">{{ $income->tanggal?->format('d M Y') ?? '-' }}</dd>
            <dt class="col-sm-3">Total</dt><dd class="col-sm-9">Rp {{ number_format((float) $income->total_pemasukan, 0, ',', '.') }}</dd>
            <dt class="col-sm-3">Catatan</dt><dd class="col-sm-9">{{ $income->catatan }}</dd>
            <dt class="col-sm-3">Diinput oleh</dt><dd class="col-sm-9">{{ $income->user?->name ?? '-' }}</dd>
        </dl>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.incomes.edit', $income) }}" class="btn btn-trolia" style="border-radius:8px;">Edit</a>
        </div>
    </div>
</div>
@endsection
