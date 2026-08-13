@extends('admin.layouts.app')

@section('title', 'Banner')

@section('content')
    <style>
        .banner-table { border-collapse: collapse; width: 100%; }
        .banner-table thead tr th {
            background: #2DB523 !important;
            color: #fff !important;
            font-weight: 600 !important;
            font-size: 13px !important;
            padding: 14px 16px !important;
            border: none !important;
            white-space: nowrap;
        }
        .banner-table tbody tr { border-bottom: 1px solid #f0f0f0; }
        .banner-table tbody tr:nth-child(even) td { background: #fafafa !important; }
        .banner-table tbody tr:nth-child(odd) td { background: #fff !important; }
        .banner-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
        .banner-table td {
            padding: 13px 16px !important;
            vertical-align: middle !important;
            font-size: 13.5px !important;
            border: none !important;
        }
        .banner-table .col-no {
            text-align: center !important;
            width: 50px;
        }
        .banner-table .col-judul {
            font-weight: 600;
            color: #1a1a2e;
            max-width: 220px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .banner-table .col-dibuat {
            text-align: center !important;
            white-space: nowrap !important;
            width: 160px;
            color: #888;
            font-size: 13px;
        }
        .banner-card {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            border: 1px solid #eee;
        }
        .banner-card .empty-state {
            padding: 40px;
            text-align: center;
            color: #999;
        }
        .banner-card .img-thumb {
            width: 100px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
        }
        .banner-card .img-placeholder {
            width: 100px;
            height: 55px;
            background: #f5f5f5;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #bbb;
        }
        /* Icon-only circular action buttons (match Kategori pattern) */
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

    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h5 class="fw-bold mb-1" style="color:#1a1a2e;">Banner</h5>
            <p class="text-muted mb-0" style="font-size:13px;">Kelola semua banner untuk tampilan aplikasi.</p>
        </div>
        <a href="{{ route('admin.banner.create') }}" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            <i class="bi bi-plus-lg"></i> Tambah Banner
        </a>
    </div>

    <div class="card banner-card">
        @if($banners->isEmpty())
            <div class="empty-state">
                <i class="bi bi-image" style="font-size:2.5rem; display:block; margin-bottom:12px;"></i>
                <p style="margin:0;">Belum ada banner.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="banner-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th>Preview</th>
                            <th>Status</th>
                            <th>Urutan</th>
                            <th class="col-dibuat">Diupload</th>
                            <th style="width:90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="js-banner-tbody">
                        @foreach($banners as $index => $banner)
                            <tr>
                                <td class="col-no">{{ $index + 1 }}</td>
                                <td>
                                    @if($banner->gambar)
                                        <img src="{{ asset('storage/' . $banner->gambar) }}" alt="Banner" class="img-thumb">
                                    @else
                                        <div class="img-placeholder">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($banner->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td>{{ $banner->urutan }}</td>
                                <td class="col-dibuat">{{ $banner->created_at->format('d M Y, H:i') }}</td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('admin.banner.edit', $banner->id) }}" class="btn-edit" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('admin.banner.destroy', $banner->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus banner ini?');">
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

    function renderRows(banners) {
        const tbody = document.getElementById('js-banner-tbody');
        if (!tbody) return;

        if (banners.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        banners.forEach(function(banner, index) {
            const statusHtml = banner.is_active
                ? `<span class="badge bg-success">Aktif</span>`
                : `<span class="badge bg-secondary">Nonaktif</span>`;

            const gambarHtml = banner.gambar
                ? `<img src="${banner.gambar}" alt="Banner" class="img-thumb">`
                : `<div class="img-placeholder"><i class="bi bi-image"></i></div>`;

            html += `
                <tr>
                    <td class="col-no">${index + 1}</td>
                    <td>${gambarHtml}</td>
                    <td>${statusHtml}</td>
                    <td>${banner.urutan}</td>
                    <td class="col-dibuat">${escapeHtml(banner.created_at)}</td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="/admin/banner/${banner.id}/edit" class="btn-edit" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="/admin/banner/${banner.id}" method="POST" onsubmit="return confirm('Yakin ingin menghapus banner ini?');">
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

    async function refreshBanner() {
        try {
            const response = await fetch('{{ route("admin.banner.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const banners = await response.json();

            const newDataString = JSON.stringify(banners);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(banners);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshBanner, 10000);
})();
</script>

@endsection