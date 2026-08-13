@extends('admin.layouts.app')

@section('title', 'Edit Notifikasi Info')

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Edit Notifikasi Info</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.notifikasi-info.update', 1) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="batch_id" value="{{ $batchId }}">
                <input type="hidden" name="orig_title" value="{{ $origTitle }}">
                <input type="hidden" name="orig_created_at" value="{{ $origCreatedAt }}">

                <div class="mb-3">
                    <label for="judul" class="form-label">Judul</label>
                    <input type="text" name="judul" id="judul" class="form-control" required value="{{ old('judul', $notif->title) }}">
                    @error('judul')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="tipe" class="form-label">Tipe Notifikasi</label>
                    <select name="tipe" id="tipe" class="form-select" required>
                        <option value="info_umum" {{ old('tipe', $notif->kategori_info === 'update_aplikasi' ? 'update_aplikasi' : 'info_umum') === 'info_umum' ? 'selected' : '' }}>Info Umum</option>
                        <option value="update_aplikasi" {{ old('tipe', $notif->kategori_info === 'update_aplikasi' ? 'update_aplikasi' : 'info_umum') === 'update_aplikasi' ? 'selected' : '' }}>Update Aplikasi</option>
                    </select>
                    @error('tipe')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3" id="field-versi-aplikasi" style="display: none;">
                    <label for="versi_aplikasi" class="form-label">Versi Aplikasi</label>
                    <input type="text" name="versi_aplikasi" id="versi_aplikasi" class="form-control" placeholder="1.3.0" value="{{ old('versi_aplikasi', $notif->versi_aplikasi) }}">
                    @error('versi_aplikasi')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3" id="field-link-download" style="display: none;">
                    <label for="link_download" class="form-label">Link Download</label>
                    <input type="url" name="link_download" id="link_download" class="form-control" placeholder="https://..." value="{{ old('link_download', $notif->link_download) }}">
                    @error('link_download')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="isi" class="form-label">Isi / Deskripsi</label>
                    <textarea name="isi" id="isi" class="form-control" rows="4" required>{{ old('isi', $notif->message) }}</textarea>
                    @error('isi')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-check-lg"></i> Simpan Perubahan
                    </button>
                    <a href="{{ route('admin.notifikasi-info.index') }}" style="border:1px solid #cbd5e1; background:transparent; padding:8px 20px; border-radius:8px; color:#475569; font-weight:500; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                        <i class="bi bi-x-lg"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function() {
            const tipeSelect = document.getElementById('tipe');
            const versiField = document.getElementById('field-versi-aplikasi');
            const linkField = document.getElementById('field-link-download');
            const versiInput = document.getElementById('versi_aplikasi');
            const linkInput = document.getElementById('link_download');

            function updateFields() {
                const value = tipeSelect.value;
                const showUpdate = value === 'update_aplikasi';

                versiField.style.display = showUpdate ? 'block' : 'none';
                linkField.style.display = showUpdate ? 'block' : 'none';
                versiInput.required = showUpdate;
                linkInput.required = showUpdate;
            }

            tipeSelect.addEventListener('change', updateFields);
            updateFields();
        })();
    </script>
@endsection
