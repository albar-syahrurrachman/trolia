@extends('admin.layouts.app')

@section('title', 'Tambah Banner')

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Tambah Banner</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.banner.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="gambar" class="form-label">Gambar Banner</label>
                    <input type="file" name="gambar" id="gambar" class="form-control" accept="image/*" required>
                    <small class="text-muted">Format: JPG, JPEG, PNG (Max 2MB). Disarankan ukuran 1220x550px agar tampil sempurna di aplikasi mobile tanpa terpotong atau ada ruang kosong.</small>
                    <div id="fotoPreview" style="display:none;margin-top:12px;">
                        <img id="fotoImg" src="" alt="Preview" style="max-width:300px;border-radius:8px;border:1px solid #ddd;padding:4px;">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="urutan" class="form-label">Urutan Tampil</label>
                    <input type="number" name="urutan" id="urutan" class="form-control" value="0" min="0">
                    <small class="text-muted">Angka lebih kecil tampil lebih dulu.</small>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" checked>
                    <label for="is_active" class="form-check-label">Aktifkan banner ini</label>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                    <a href="{{ route('admin.banner.index') }}" style="border:1px solid #cbd5e1; background:transparent; padding:8px 20px; border-radius:8px; color:#475569; font-weight:500; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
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

        @if ($errors->has('gambar'))
            showToast(@json($errors->first('gambar')), 'error');
        @endif
        @if ($errors->has('urutan'))
            showToast(@json($errors->first('urutan')), 'error');
        @endif
    </script>
@endsection
