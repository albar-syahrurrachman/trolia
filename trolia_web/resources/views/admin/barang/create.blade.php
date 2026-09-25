@extends('admin.layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Tambah Produk</h5>
        </div>
        <div class="card-body">
            <form action="/admin/barang" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="kategori_barang_id" class="form-label">Kategori</label>
                    <select name="kategori_barang_id" id="kategori_barang_id" class="form-select" required>
                        <option value="" selected disabled>Pilih Kategori</option>
                        @foreach($kategoris as $kategori)
                            <option value="{{ $kategori->id }}">{{ $kategori->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Produk</label>
                    <input type="text" name="nama" id="nama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="harga" class="form-label">Harga Member Bronze (Pelanggan Biasa)</label>
                    <input type="number" name="harga" id="harga" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="harga_silver" class="form-label">Harga Member Silver (Mitra)</label>
                    <input type="number" name="harga_silver" id="harga_silver" class="form-control" required>
                    <small class="text-muted">Harga khusus untuk member Silver; harus diisi.</small>
                    @error('harga_silver')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="harga_gold" class="form-label">Harga Member Gold (Karyawan)</label>
                    <input type="number" name="harga_gold" id="harga_gold" class="form-control" step="0.01" min="0" placeholder="Kosongkan jika memakai harga Bronze">
                    <small class="text-muted">Opsional. Jika dikosongkan, sistem otomatis memakai harga Bronze.</small>
                    @error('harga_gold')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="diskon_aktif" id="diskon_aktif" value="1" onchange="document.getElementById('harga_diskon_wrapper').style.display = this.checked ? 'block' : 'none';">
                        <label class="form-check-label" for="diskon_aktif">Aktifkan Diskon / Promo</label>
                    </div>
                    <div id="harga_diskon_wrapper" style="display:none;">
                        <label for="diskon_persen" class="form-label">Diskon (%)</label>
                        <input type="number" name="diskon_persen" id="diskon_persen" class="form-control" placeholder="Contoh: 15" min="1" max="99">
                        <small class="text-muted">Diskon akan otomatis dihitung proporsional untuk harga Pelanggan maupun harga Mitra.</small>
                        @error('diskon_persen')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label for="satuan" class="form-label">Satuan</label>
                    <input type="text" name="satuan" id="satuan" class="form-control" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="merek" class="form-label">Merek</label>
                        <input type="text" name="merek" id="merek" class="form-control" placeholder="Contoh: Pertamina" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="berat" class="form-label">Berat</label>
                        <input type="text" name="berat" id="berat" class="form-control" placeholder="Contoh: 3 Kg" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="foto" class="form-label">Foto Thumbnail <small class="text-muted">(untuk tampilan card di beranda)</small></label>
                    <input type="file" name="foto" id="foto" class="form-control" accept="image/*">
                    <small class="text-muted">Format: JPG, JPEG, PNG (Max 2MB). Hanya 1 foto. Disarankan ukuran persegi 800x800px (rasio 1:1) agar tampil sempurna sebagai card produk di aplikasi mobile tanpa terpotong atau ada ruang kosong.</small>
                    @error('foto')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <div id="fotoPreview" style="display:none;margin-top:12px;">
                        <img id="fotoImg" src="" alt="Preview" style="max-width:150px;border-radius:8px;border:1px solid #ddd;padding:4px;">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="fotos" class="form-label">Foto Galeri <small class="text-muted">(untuk slideshow di halaman detail produk)</small></label>
                    <input type="file" name="fotos[]" id="fotos" class="form-control" accept="image/*" multiple>
                    <small class="text-muted">Format: JPG, JPEG, PNG (Max 2MB per foto). Bisa pilih lebih dari 1. Disarankan ukuran 1080x810px (rasio 4:3) agar tampil sempurna di slideshow halaman detail produk tanpa terpotong atau ada ruang kosong.</small>
                    @error('fotos.*')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <div id="fotosPreview" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;"></div>
                </div>
                <div class="mb-3">
                    <label for="stok" class="form-label">Stok</label>
                    <input type="number" name="stok" id="stok" class="form-control" min="0" value="0" required>
                    @error('stok')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="is_aktif" id="is_aktif" value="1">
                    <label class="form-check-label" for="is_aktif">Status Aktif</label>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" style="background:#2DB523;border:none;padding:8px 20px;border-radius:8px;color:#fff;font-weight:600;display:inline-flex;align-items:center;gap:6px;">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                    <a href="/admin/barang" style="border:1px solid #cbd5e1;background:transparent;padding:8px 20px;border-radius:8px;color:#475569;font-weight:500;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
                        <i class="bi bi-x-lg"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('foto').addEventListener('change', function(e) {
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

        document.getElementById('fotos').addEventListener('change', function(e) {
            const preview = document.getElementById('fotosPreview');
            preview.innerHTML = '';
            Array.from(e.target.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const img = document.createElement('img');
                    img.src = event.target.result;
                    img.style = 'width:100px;height:100px;object-fit:cover;border-radius:8px;border:1px solid #ddd;padding:2px;';
                    preview.appendChild(img);
                }
                reader.readAsDataURL(file);
            });
        });
    </script>
@endsection