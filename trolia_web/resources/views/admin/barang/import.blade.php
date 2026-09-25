@extends('admin.layouts.app')

@section('title', 'Import Produk Excel')

@section('content')
<style>
    .import-actions { display:flex; gap:8px; flex-wrap:wrap; }
    .import-btn { border:0; border-radius:8px; padding:9px 18px; font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
    .import-btn-primary { background:#2DB523; color:#fff; }
    .import-btn-secondary { background:#f1f5f9; color:#475569; }
    .import-btn-template { background:#198754; color:#fff; }
    .failure-table th { background:#dc3545; color:#fff; font-size:13px; }
    .failure-table td, .failure-table th { padding:10px 12px; vertical-align:top; }
</style>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Import Produk Excel</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Tambahkan banyak produk dari file .xlsx.</p>
    </div>
    <div class="import-actions">
        <a href="{{ route('admin.barang.import.template') }}" class="import-btn import-btn-template"><i class="bi bi-download"></i> Download Template</a>
        <a href="{{ route('admin.barang.index') }}" class="import-btn import-btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
</div>

@if(session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@if(count($failures) > 0)
    <div class="card border-danger mb-4">
        <div class="card-header bg-danger text-white fw-semibold">Baris gagal diimport</div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0 failure-table">
                <thead><tr><th>Baris</th><th>Nama Produk</th><th>Keterangan Error</th></tr></thead>
                <tbody>
                @foreach($failures as $failure)
                    <tr>
                        <td>{{ $failure->row() }}</td>
                        <td>{{ $failure->values()['nama_produk'] ?? $failure->values()['nama'] ?? '-' }}</td>
                        <td>{{ implode('; ', $failure->errors()) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card" style="border-radius:12px;border:0;box-shadow:0 2px 12px rgba(0,0,0,.07);">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Upload File Excel</h5>
                <form action="{{ route('admin.barang.import.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="file" class="form-label">File produk (.xlsx)</label>
                    <input type="file" class="form-control" id="file" name="file" accept=".xlsx" required>
                    <div class="form-text mb-4">Maksimal ukuran file 10 MB.</div>
                    <button type="submit" class="import-btn import-btn-primary"><i class="bi bi-upload"></i> Import Excel</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card" style="border-radius:12px;border:0;box-shadow:0 2px 12px rgba(0,0,0,.07);">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Panduan Pengisian</h5>
                <ul class="mb-0 ps-3" style="font-size:13px;line-height:1.8;">
                    <li>Gunakan heading dari template tanpa mengubah namanya.</li>
                    <li>Isi <strong>kategori</strong> dengan nama kategori yang sudah terdaftar.</li>
                    <li><strong>is_aktif</strong>: 1, aktif, atau ya untuk aktif; selain itu dianggap nonaktif.</li>
                    <li>Foto thumbnail dan galeri tidak diisi melalui import ini.</li>
                    <li>Stok akan dibuat atau diperbarui pada data stok produk.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection