@extends('admin.layouts.app')

@section('title', 'Edit Kategori Pengeluaran')

@section('content')
<div class="card" style="border:none;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.07);">
    <div class="card-body">
        <h5 class="fw-bold mb-3" style="color:#1a1a2e;">Edit Kategori Pengeluaran</h5>
        <form action="{{ route('admin.expense-categories.update', $expenseCategory) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label for="nama" class="form-label">Nama Kategori</label>
                <input type="text" name="nama" id="nama" class="form-control" value="{{ old('nama', $expenseCategory->nama) }}" required>
                @error('nama')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn-green">Update</button>
                <a href="{{ route('admin.expense-categories.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
