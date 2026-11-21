@extends('admin.layouts.app')

@section('title', 'Notifikasi Info')

@section('content')
<style>
    .info-table { border-collapse: collapse; width: 100%; }
    .info-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .info-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .info-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .info-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .info-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .info-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .info-table .col-no {
        text-align: center !important;
    }
    .info-table .col-dibuat {
        text-align: center !important;
        white-space: nowrap !important;
    }
    .info-table .col-isi {
        width: 40%;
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
    .btn-action-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FEF3C7; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #D97706; text-decoration: none;
        transition: background 0.15s, transform 0.15s;
        flex-shrink: 0;
    }
    .btn-action-edit:hover { background: #D97706; color: #fff; transform: translateY(-1px); }

    .btn-action-delete {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FEE2E2; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #DC2626; text-decoration: none;
        transition: background 0.15s, transform 0.15s;
        flex-shrink: 0;
        cursor: pointer;
    }
    .btn-action-delete:hover { background: #DC2626; color: #fff; transform: translateY(-1px); }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Notifikasi Info</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua notifikasi informasi untuk pengguna.</p>
    </div>
    <a href="{{ route('admin.notifikasi-info.create') }}" style="background:#2DB523; border:none; padding:8px 20px; border-radius:8px; color:#fff; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
        <i class="bi bi-plus-lg"></i> Tambah Info
    </a>
</div>

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:1px solid #eee;">
    @if($notifikasiInfos->isEmpty())
        <div class="card-body" style="min-height:200px;display:flex;align-items:center;justify-content:center;">
            <div style="text-align:center;color:#aaa;">
                <i class="bi bi-info-circle" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Belum ada notifikasi info.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="info-table">
                <thead>
                    <tr>
                        <th class="col-no" style="width:50px;">No</th>
                        <th>Judul</th>
                        <th>Isi</th>
                        <th style="width:160px;">Tipe Notifikasi</th>
                        <th class="col-dibuat" style="width:160px;">Dibuat</th>
                        <th style="width:100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="js-info-tbody">
                    @foreach($notifikasiInfos as $index => $info)
                        <tr>
                            <td class="col-no">{{ $index + 1 }}</td>
                            <td style="font-weight:600;color:#1a1a2e;">{{ $info->title }}</td>
                            <td class="col-isi"><div class="col-isi-wrapper"><span class="col-isi-text">{{ \Illuminate\Support\Str::limit($info->message, 80) }}</span></div></td>
                            <td>
                                @if($info->kategori_info === 'update_aplikasi')
                                    <span class="badge" style="background:#EFF6FF;color:#1D4ED8;border-radius:20px;padding:4px 10px;font-size:11.5px;font-weight:600;"><i class="bi bi-rocket-takeoff me-1"></i> Update</span>
                                @elseif($info->kategori_info === 'pemeliharaan')
                                    <span class="badge" style="background:#FEF3C7;color:#B45309;border-radius:20px;padding:4px 10px;font-size:11.5px;font-weight:600;"><i class="bi bi-tools me-1"></i> Maintenance</span>
                                @else
                                    <span class="badge" style="background:#DCFCE7;color:#15803D;border-radius:20px;padding:4px 10px;font-size:11.5px;font-weight:600;"><i class="bi bi-megaphone me-1"></i> Pengumuman</span>
                                @endif
                            </td>
                            <td class="col-dibuat" style="color:#888;font-size:13px;">{{ $info->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.notifikasi-info.edit', 1) }}?batch_id={{ $info->batch_id }}&title={{ urlencode($info->title) }}&created_at={{ $info->created_at->format('Y-m-d') }}" class="btn-action-edit" title="Edit">
                                        <i class="bi bi-pencil" style="font-size:13.5px;"></i>
                                    </a>
                                    <form action="{{ route('admin.notifikasi-info.destroy', 1) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus notifikasi info ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="batch_id" value="{{ $info->batch_id }}">
                                        <input type="hidden" name="title" value="{{ $info->title }}">
                                        <input type="hidden" name="created_at" value="{{ $info->created_at->format('Y-m-d') }}">
                                        <button type="submit" class="btn-action-delete" title="Hapus">
                                            <i class="bi bi-trash3" style="font-size:14px;"></i>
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

    function renderRows(infos) {
        const tbody = document.getElementById('js-info-tbody');
        if (!tbody) return;

        if (infos.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        infos.forEach(function(info, index) {
            let tipeHtml = '<span class="badge" style="background:#DCFCE7;color:#15803D;border-radius:20px;padding:4px 10px;font-size:11.5px;font-weight:600;"><i class="bi bi-megaphone me-1"></i> Pengumuman</span>';
            if (info.kategori_info === 'update_aplikasi') {
                tipeHtml = '<span class="badge" style="background:#EFF6FF;color:#1D4ED8;border-radius:20px;padding:4px 10px;font-size:11.5px;font-weight:600;"><i class="bi bi-rocket-takeoff me-1"></i> Update</span>';
            } else if (info.kategori_info === 'pemeliharaan') {
                tipeHtml = '<span class="badge" style="background:#FEF3C7;color:#B45309;border-radius:20px;padding:4px 10px;font-size:11.5px;font-weight:600;"><i class="bi bi-tools me-1"></i> Maintenance</span>';
            }

            const editUrl = '/admin/notifikasi-info/1/edit?batch_id=' + encodeURIComponent(info.batch_id || '') + '&title=' + encodeURIComponent(info.title || '') + '&created_at=' + encodeURIComponent(info.created_at_raw || '');

            html += `
                <tr>
                    <td class="col-no">${index + 1}</td>
                    <td style="font-weight:600;color:#1a1a2e;">${escapeHtml(info.title)}</td>
                    <td class="col-isi"><div class="col-isi-wrapper"><span class="col-isi-text">${escapeHtml(info.message)}</span></div></td>
                    <td>${tipeHtml}</td>
                    <td class="col-dibuat" style="color:#888;font-size:13px;">${escapeHtml(info.created_at)}</td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="${editUrl}" class="btn-action-edit" title="Edit">
                                <i class="bi bi-pencil" style="font-size:13.5px;"></i>
                            </a>
                            <form action="/admin/notifikasi-info/1" method="POST" onsubmit="return confirm('Yakin ingin menghapus notifikasi info ini?');">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="_method" value="DELETE">
                                <input type="hidden" name="batch_id" value="${escapeHtml(info.batch_id || '')}">
                                <input type="hidden" name="title" value="${escapeHtml(info.title)}">
                                <input type="hidden" name="created_at" value="${escapeHtml(info.created_at_raw || '')}">
                                <button type="submit" class="btn-action-delete" title="Hapus">
                                    <i class="bi bi-trash3" style="font-size:14px;"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    async function refreshInfo() {
        try {
            const response = await fetch('{{ route("admin.notifikasi-info.data") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const infos = await response.json();

            const newDataString = JSON.stringify(infos);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;
                renderRows(infos);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshInfo, 10000);
})();
</script>

@endsection