@extends('admin.layouts.app')

@section('title', 'Notifikasi Promo')

@section('content')
<style>
    .promo-table { border-collapse: collapse; width: 100%; }
    .promo-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .promo-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .promo-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .promo-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .promo-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .promo-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .promo-table .col-no {
        text-align: center !important;
        width: 50px;
    }
    .promo-table .col-judul {
        font-weight: 600;
        color: #1a1a2e;
        max-width: 220px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .promo-table .col-dibuat {
        text-align: center !important;
        white-space: nowrap !important;
        width: 160px;
        color: #888;
        font-size: 13px;
    }
    .promo-table .col-isi {
        width: 48%;
    }
    .col-isi-wrapper {
        display: flex;
        align-items: center;
        min-height: 100%;
    }
    .col-isi-text {
        word-break: break-word;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    .promo-card {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(0,0,0,0.07);
        border: 1px solid #eee;
    }
    .promo-card .empty-state {
        padding: 40px;
        text-align: center;
        color: #999;
    }
    /* Icon-only circular action buttons (match Kategori pattern) */
    .promo-card .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0D4; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #FFB800; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .promo-card .btn-edit:hover { background: #FFB800; color: #fff; }
    .promo-card .btn-hapus {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0F0; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #e53935; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .promo-card .btn-hapus:hover { background: #e53935; color: #fff; }
    /* badge-target removed: Target column deprecated */
    .img-thumb {
        width: 56px;
        height: 56px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #d1fae5;
    }
    .img-placeholder {
        width: 56px;
        height: 56px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #22c55e33, #16a34a33);
        border-radius: 8px;
        border: 1px solid #d1fae5;
    }
    .img-placeholder i {
        font-size: 20px;
        color: #16a34a;
    }
</style>

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h5 class="fw-bold mb-1" style="color:#1a1a2e;">Notifikasi Promo</h5>
            <p class="text-muted mb-0" style="font-size:13px;">Kelola semua notifikasi promo untuk pengguna.</p>
        </div>
        <a href="{{ route('admin.notifikasi-promo.create') }}" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            <i class="bi bi-plus-lg"></i> Tambah Promo
        </a>
    </div>

    <div class="card promo-card">
        @if($notifikasiPromos->isEmpty())
            <div class="empty-state">
                <i class="bi bi-megaphone" style="font-size:2.5rem; display:block; margin-bottom:12px;"></i>
                <p style="margin:0;">Belum ada notifikasi promo.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="promo-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th style="width:80px;">Gambar</th>
                            <th>Judul</th>
                            <th>Isi</th>
                            <th style="width:90px;">Status</th>
                            <th class="col-dibuat">Dibuat</th>
                            <th style="width:90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="js-promo-tbody">
                        @foreach($notifikasiPromos as $index => $promo)
                            <tr>
                                <td class="col-no">{{ $index + 1 }}</td>
                                <td>
                                    @if($promo->gambar)
                                        <img src="{{ asset('storage/' . $promo->gambar) }}" alt="{{ $promo->judul }}" class="img-thumb">
                                    @else
                                        <div class="img-placeholder">
                                            <i class="bi bi-tag-fill"></i>
                                        </div>
                                    @endif
                                </td>
                                <td class="col-judul">{{ $promo->judul }}</td>
                                <td class="col-isi"><div class="col-isi-wrapper"><span class="col-isi-text">{{ \Illuminate\Support\Str::limit($promo->isi, 80) }}</span></div></td>
                                <td>
                                    @if($promo->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="col-dibuat">{{ $promo->created_at->format('d M Y, H:i') }}</td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('admin.notifikasi-promo.edit', $promo->id) }}" class="btn-edit" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('admin.notifikasi-promo.destroy', $promo->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus notifikasi promo ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-hapus" title="Hapus">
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

    function renderRows(promos) {
        const tbody = document.getElementById('js-promo-tbody');
        if (!tbody) return;

        if (promos.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        promos.forEach(function(promo, index) {
            const gambarHtml = promo.gambar
                ? `<img src="${promo.gambar}" alt="${escapeHtml(promo.judul)}" class="img-thumb">`
                : `<div class="img-placeholder"><i class="bi bi-tag-fill"></i></div>`;

            html += `
                <tr>
                    <td class="col-no">${index + 1}</td>
                    <td>${gambarHtml}</td>
                    <td class="col-judul">${escapeHtml(promo.judul)}</td>
                    <td class="col-isi"><div class="col-isi-wrapper"><span class="col-isi-text">${escapeHtml(promo.isi)}</span></div></td>
                    <td class="col-dibuat">${escapeHtml(promo.created_at)}</td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="/admin/notifikasi-promo/${promo.id}/edit" class="btn-edit" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="/admin/notifikasi-promo/${promo.id}" method="POST" onsubmit="return confirm('Yakin ingin menghapus notifikasi promo ini?');">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn-hapus" title="Hapus">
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

    async function refreshPromo() {
        try {
            const response = await fetch('{{ route("admin.notifikasi-promo.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const promos = await response.json();

            const newDataString = JSON.stringify(promos);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(promos);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshPromo, 10000);
})();
</script>

@endsection
