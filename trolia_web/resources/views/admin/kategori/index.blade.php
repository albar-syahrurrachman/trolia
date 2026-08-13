@extends('admin.layouts.app')
@section('title', 'Kategori Produk')
@section('content')

<style>
    .kategori-table { border-collapse: collapse; width: 100%; }
    .kategori-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .kategori-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .kategori-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .kategori-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .kategori-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .kategori-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .kategori-thumb {
        width: 36px;
        height: 36px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f2f2f2;
        flex-shrink: 0;
    }
    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0D4; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #FFB800; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #FFB800; color: #fff; }
    .btn-hapus {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0F0; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #e53935; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-hapus:hover { background: #e53935; color: #fff; }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Kategori Produk</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua kategori produk</p>
    </div>
    <a href="/admin/kategori/create" style="background:#2DB523; color:#fff; border:none; padding:8px 16px; border-radius:8px; font-weight:600; font-size:13px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
        <i class="bi bi-plus-lg"></i> Tambah Kategori
    </a>
</div>

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($kategoris->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-tag" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Belum ada kategori terdaftar.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="kategori-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Nama Kategori</th>
                        <th>Tanggal Dibuat</th>
                        <th style="width:90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="js-kategori-tbody">
                    @foreach($kategoris as $index => $kategori)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td style="font-weight:600;color:#1a1a2e;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    @if($kategori->gambar)
                                    <img src="{{ asset('storage/' . $kategori->gambar) }}" alt="{{ $kategori->nama }}" class="kategori-thumb">
                                @else
                                    <div style="width:32px;height:32px;border-radius:8px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        <i class="bi bi-tag-fill" style="color:#2DB523;font-size:14px;"></i>
                                    </div>
                                @endif
                                {{ $kategori->nama }}
                                </div>
                            </td>
                            <td style="color:#888;font-size:13px;">{{ $kategori->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <a href="/admin/kategori/{{ $kategori->id }}/edit" class="btn-edit" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="/admin/kategori/{{ $kategori->id }}" method="POST" style="display:inline;margin:0;padding:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-hapus" title="Hapus"
                                            onclick="return confirm('Yakin ingin menghapus kategori ini?')">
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

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderRows(kategoris) {
        const tbody = document.getElementById('js-kategori-tbody');
        if (!tbody) return;

        if (kategoris.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        kategoris.forEach(function(kategori, index) {
            html += `
                <tr>
                    <td>${index + 1}</td>
                    <td style="font-weight:600;color:#1a1a2e;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            ${kategori.gambar_url ? `
                                <img src="${escapeHtml(kategori.gambar_url)}" alt="${escapeHtml(kategori.nama)}" class="kategori-thumb" onerror="this.style.display='none'" />
                            ` : `
                                <div style="width:32px;height:32px;border-radius:8px;background:#E8F5E9;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <i class="bi bi-tag-fill" style="color:#2DB523;font-size:14px;"></i>
                                </div>
                            `}
                            ${escapeHtml(kategori.nama)}
                        </div>
                    </td>
                    <td style="color:#888;font-size:13px;">${escapeHtml(kategori.created_at)}</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <a href="/admin/kategori/${kategori.id}/edit" class="btn-edit" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="/admin/kategori/${kategori.id}" method="POST" style="display:inline;margin:0;padding:0;">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn-hapus" title="Hapus" onclick="return confirm('Yakin ingin menghapus kategori ini?')">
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

    async function refreshKategori() {
        try {
            const response = await fetch('{{ route("admin.kategori.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const kategoris = await response.json();

            const newDataString = JSON.stringify(kategoris);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(kategoris);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshKategori, 10000);
})();
</script>

@endsection