@extends('admin.layouts.app')

@section('title', 'Kategori Pengeluaran')

@section('content')
<style>
    .table-green thead th { background:#2DB523; color:#fff; font-size:13px; }
    .table-green tbody tr:nth-child(even) td { background:#fafafa; }
    .table-green tbody tr:hover td { background:#E8F5E9; }
    .btn-green { background:#2DB523; color:#fff; border:none; padding:8px 16px; border-radius:8px; }
    .btn-icon { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; text-decoration:none; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Kategori Pengeluaran</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola kategori biaya operasional dan restock</p>
    </div>
    <a href="{{ route('admin.expense-categories.create') }}" class="btn-green text-decoration-none">+ Tambah Kategori</a>
</div>

<div class="card" style="border:none;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.07);overflow:hidden;">
    @if($categories->isEmpty())
        <div class="card-body text-center text-muted py-5">Belum ada kategori pengeluaran.</div>
    @else
        <div class="table-responsive">
            <table class="table table-green mb-0">
                <thead>
                    <tr>
                        <th style="width:70px;">No</th>
                        <th>Nama Kategori</th>
                        <th style="width:130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $index => $category)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $category->nama }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.expense-categories.edit', $category) }}" class="btn-icon bg-warning-subtle text-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.expense-categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon bg-danger-subtle text-danger border-0" title="Hapus"><i class="bi bi-trash"></i></button>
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
