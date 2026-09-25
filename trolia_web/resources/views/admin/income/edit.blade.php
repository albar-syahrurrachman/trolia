@extends('admin.layouts.app')

@section('title', 'Edit Pemasukan')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Edit Pemasukan</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Perbarui pemasukan manual kategori Lain-lain</p>
    </div>
</div>

<div class="card">
    <div class="card-body p-4">
        <form action="{{ route('admin.incomes.update', $income) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label for="tanggal" class="form-label fw-semibold">Tanggal</label>
                <input type="date" name="tanggal" id="tanggal" class="form-control" value="{{ old('tanggal', $income->tanggal?->format('Y-m-d')) }}" required>
                @error('tanggal')<div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="total_pemasukan" class="form-label fw-semibold">Total Pemasukan <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" name="total_pemasukan" id="total_pemasukan" class="form-control" inputmode="numeric" value="{{ old('total_pemasukan', $income->total_pemasukan) }}" required>
                </div>
                @error('total_pemasukan')<div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label for="catatan" class="form-label fw-semibold">Catatan</label>
                <textarea name="catatan" id="catatan" rows="4" class="form-control" required>{{ old('catatan', $income->catatan) }}</textarea>
                @error('catatan')<div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>@enderror
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-trolia" style="border-radius:8px;padding:8px 20px;font-weight:600;">Simpan</button>
                <a href="{{ route('admin.incomes.index') }}" class="btn btn-secondary" style="border-radius:8px;padding:8px 20px;font-weight:600;">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
