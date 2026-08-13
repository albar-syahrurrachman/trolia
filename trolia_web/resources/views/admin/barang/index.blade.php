@extends('admin.layouts.app')

@section('title', 'Daftar Produk')

@section('content')
<style>
    .barang-table { border-collapse: collapse; width: 100%; }
    .barang-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .barang-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .barang-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .barang-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .barang-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .barang-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFFBE6; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #f59e0b; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #f59e0b; color: #fff; }
    .btn-hapus {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0F0; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #e53935; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-hapus:hover { background: #e53935; color: #fff; }
    .btn-tambah {
        padding: 9px 20px; border-radius: 8px;
        background: #2DB523; color: #fff;
        font-size: 13px; font-weight: 600;
        text-decoration: none; border: none;
        display: inline-flex; align-items: center; gap: 6px;
        transition: background 0.15s;
    }
    .btn-tambah:hover { background: #259b1e; color: #fff; }
</style>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Daftar Produk</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua produk yang tersedia di Trolia.</p>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div style="background:#E8F5E9;padding:8px 14px;border-radius:8px;font-size:13px;color:#2DB523;font-weight:600;">
            <i class="bi bi-box"></i> Total: {{ $barangs->count() }} produk
        </div>
        <a href="/admin/barang/create" class="btn-tambah">
            <i class="bi bi-plus-lg"></i> Tambah Produk
        </a>
    </div>
</div>

<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($barangs->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-box" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Belum ada produk terdaftar.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="barang-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th style="width:60px;">Foto</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th>Stok</th>
                        <th>Harga Pelanggan</th>
                        <th>Harga Mitra</th>
                        <th>Status</th>
                        <th style="width:90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="js-barang-tbody">
                    @foreach($barangs as $index => $barang)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td style="text-align:center;">
                                @if($barang->foto)
                                    <img src="{{ asset('storage/' . $barang->foto) }}" alt="Foto {{ $barang->nama }}" style="width:50px;height:50px;object-fit:cover;border-radius:6px;">
                                @else
                                    <div style="width:50px;height:50px;background:#f0f0f0;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#999;">
                                        <i class="bi bi-image" style="font-size:1.2rem;"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span style="font-weight:600;color:#1a1a2e;">{{ $barang->nama }}</span>
                            </td>
                            <td style="color:#666;">
                                <span style="background:#f0f0f0;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:500;">
                                    {{ $barang->kategori->nama ?? '-' }}
                                </span>
                            </td>
                            <td style="color:#888;">{{ $barang->satuan }}</td>
                            <td style="font-weight:600;color:#2DB523;">
                                {{ $barang->stokBarang->jumlah ?? 0 }} pcs
                            </td>
                            <td style="font-weight:600;color:#2DB523;">
                                Rp {{ number_format($barang->harga, 0, ',', '.') }}
                            </td>
                            <td style="font-weight:600;color:#0f766e;">
                                @if($barang->harga_mitra !== null)
                                    Rp {{ number_format($barang->harga_mitra, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($barang->is_aktif)
                                    <span style="background:#E8F5E9;color:#2DB523;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;display:inline-block;">
                                        <i class="bi bi-check-circle-fill" style="font-size:10px;"></i> Aktif
                                    </span>
                                @else
                                    <span style="background:#f0f0f0;color:#888;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;display:inline-block;">
                                        <i class="bi bi-x-circle-fill" style="font-size:10px;"></i> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <a href="/admin/barang/{{ $barang->id }}/edit" class="btn-edit" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="/admin/barang/{{ $barang->id }}" method="POST" style="display:inline;margin:0;padding:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-hapus" title="Hapus"
                                            onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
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

<script>
(function() {
    let lastDataString = null;

    function formatRupiah(value) {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderRows(barangs) {
        const tbody = document.getElementById('js-barang-tbody');
        if (!tbody) return;

        if (barangs.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        barangs.forEach(function(barang, index) {
            const fotoHtml = barang.foto
                ? `<img src="${barang.foto}" alt="Foto ${escapeHtml(barang.nama)}" style="width:50px;height:50px;object-fit:cover;border-radius:6px;">`
                : `<div style="width:50px;height:50px;background:#f0f0f0;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#999;"><i class="bi bi-image" style="font-size:1.2rem;"></i></div>`;

            const statusHtml = barang.is_aktif
                ? `<span style="background:#E8F5E9;color:#2DB523;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;display:inline-block;"><i class="bi bi-check-circle-fill" style="font-size:10px;"></i> Aktif</span>`
                : `<span style="background:#f0f0f0;color:#888;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;display:inline-block;"><i class="bi bi-x-circle-fill" style="font-size:10px;"></i> Nonaktif</span>`;

            html += `
                <tr>
                    <td>${index + 1}</td>
                    <td style="text-align:center;">${fotoHtml}</td>
                    <td><span style="font-weight:600;color:#1a1a2e;">${escapeHtml(barang.nama)}</span></td>
                    <td style="color:#666;"><span style="background:#f0f0f0;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:500;">${escapeHtml(barang.kategori_nama)}</span></td>
                    <td style="color:#888;">${escapeHtml(barang.satuan)}</td>
                    <td style="font-weight:600;color:#2DB523;">${barang.stok} pcs</td>
                    <td style="font-weight:600;color:#2DB523;">${formatRupiah(barang.harga)}</td>
                    <td style="font-weight:600;color:#0f766e;">${barang.harga_mitra !== null ? formatRupiah(barang.harga_mitra) : '-'}</td>
                    <td>${statusHtml}</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <a href="/admin/barang/${barang.id}/edit" class="btn-edit" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="/admin/barang/${barang.id}" method="POST" style="display:inline;margin:0;padding:0;">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn-hapus" title="Hapus" onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    async function refreshBarang() {
        try {
            const response = await fetch('{{ route("admin.barang.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const barangs = await response.json();

            const newDataString = JSON.stringify(barangs);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(barangs);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshBarang, 10000);
})();
</script>

@endsection