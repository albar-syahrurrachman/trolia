@extends('admin.layouts.app')
@section('title', 'Edit Kategori')
@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Edit Kategori</h5>
        </div>
        <div class="card-body">
            <form action="/admin/kategori/{{ $kategori->id }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama</label>
                    <input type="text" name="nama" id="nama" class="form-control" value="{{ $kategori->nama }}" required>
                </div>
                <div class="mb-3">
                    <label for="gambar" class="form-label">Gambar Kategori</label>
                    @if($kategori->gambar)
                        <div class="mb-2" id="preview-container">
                            <img id="preview-gambar" src="{{ asset('storage/' . $kategori->gambar) }}" alt="Gambar Kategori" style="width:120px; height:120px; object-fit:cover; border-radius:12px; border:1px solid #e2e8f0;">
                        </div>
                    @else
                        <div class="mb-2" id="preview-container" style="display:none;">
                            <img id="preview-gambar" src="" alt="Preview" style="width:120px; height:120px; object-fit:cover; border-radius:12px; border:1px solid #e2e8f0;">
                        </div>
                    @endif
                    <input type="file" name="gambar" id="gambar" class="form-control" accept="image/*" onchange="previewGambar(event)">
                    <small class="text-muted">Kosongkan jika tidak ingin mengganti gambar.</small>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                    <a href="/admin/kategori" style="border:1px solid #cbd5e1; background:transparent; padding:8px 20px; border-radius:8px; color:#475569; font-weight:500; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-x-lg"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewGambar(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-gambar').src = e.target.result;
                    document.getElementById('preview-container').style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        }
    </script>
@endsection