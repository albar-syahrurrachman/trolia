@extends('admin.layouts.app')

@section('title', 'Edit Notifikasi Promo')

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Edit Notifikasi Promo</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.notifikasi-promo.update', $notifikasiPromo->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="judul" class="form-label">Judul</label>
                    <input type="text" name="judul" id="judul" class="form-control" required value="{{ $notifikasiPromo->judul }}">
                    @error('judul')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="isi" class="form-label">Isi / Deskripsi</label>
                    <textarea name="isi" id="isi" class="form-control" rows="4" required>{{ $notifikasiPromo->isi }}</textarea>
                    @error('isi')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="gambar" class="form-label">Gambar Banner</label>
                    @if($notifikasiPromo->gambar)
                        <div style="margin-bottom:12px;">
                            <p style="font-size:13px;color:#666;margin-bottom:8px;font-weight:500;">Gambar Saat Ini:</p>
                            <img src="{{ asset('storage/' . $notifikasiPromo->gambar) }}" alt="{{ $notifikasiPromo->judul }}" style="max-width:200px;border-radius:8px;border:1px solid #ddd;padding:4px;">
                        </div>
                    @else
                        <div style="margin-bottom:12px;padding:12px;background:#f5f5f5;border-radius:8px;text-align:center;color:#999;">
                            <i class="bi bi-image" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                            <p style="margin:0;font-size:13px;">Belum ada gambar</p>
                        </div>
                    @endif
                    <p style="font-size:12px;color:#999;margin:8px 0 4px 0;">Upload gambar baru (opsional):</p>
                    <input type="file" name="gambar" id="gambar" class="form-control" accept="image/*">
                    <small class="text-muted">Format: JPG, JPEG, PNG (Max 2MB). Disarankan ukuran 600x450px (rasio 4:3) agar tampil sempurna di halaman Notifikasi tanpa terpotong atau ada ruang kosong.</small>
                    @error('gambar')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <div id="fotoPreview" style="display:none;margin-top:12px;">
                        <p style="font-size:13px;color:#666;margin-bottom:8px;font-weight:500;">Preview Baru:</p>
                        <img id="fotoImg" src="" alt="Preview" style="max-width:200px;border-radius:8px;border:1px solid #ddd;padding:4px;">
                    </div>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" {{ $notifikasiPromo->is_active ? 'checked' : '' }}>
                    <label for="is_active" class="form-check-label">Aktifkan promo ini</label>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                    <a href="{{ route('admin.notifikasi-promo.index') }}" style="border:1px solid #cbd5e1; background:transparent; padding:8px 20px; border-radius:8px; color:#475569; font-weight:500; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-x-lg"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('gambar').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('fotoImg').src = event.target.result;
                    document.getElementById('fotoPreview').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
@endsection
