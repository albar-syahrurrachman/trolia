@extends('admin.layouts.app')
@section('title', 'Notifikasi - Trolia Admin')
@section('content')
<style>
.notif-item[data-related-type="pesanan"]:hover {
    background: #E8F5E9 !important;
}
</style>
<div class="container-fluid">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="color:#2DB523;font-weight:800;margin:0;">Notifikasi</h4>
            <small class="text-muted">Pantau semua aktivitas terbaru</small>
        </div>
        <button onclick="markAllReadAdmin()" style="background:#2DB523;color:#fff;border:none;padding:8px 18px;border-radius:8px;font-weight:600;font-size:13px;cursor:pointer;">
            <i class="bi bi-check2-all me-1"></i> Tandai Semua Dibaca
        </button>
    </div>

    {{-- Stats Row --}}
    <div class="row mb-4 g-3">
        <div class="col-md-4">
            <div class="card text-center p-3" style="border-radius:12px;border:none;box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                <div style="font-size:28px;font-weight:800;color:#2DB523;" id="js-total-notif">{{ $totalCount ?? $notifications->total() }}</div>
                <div style="font-size:13px;color:#888;">Total Notifikasi</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center p-3" style="border-radius:12px;border:none;box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                <div style="font-size:28px;font-weight:800;color:#dc3545;" id="js-unread-notif">{{ $unreadCount ?? 0 }}</div>
                <div style="font-size:13px;color:#888;">Belum Dibaca</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center p-3" style="border-radius:12px;border:none;box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                <div style="font-size:28px;font-weight:800;color:#2DB523;" id="js-read-notif">{{ $readCount ?? 0 }}</div>
                <div style="font-size:13px;color:#888;">Sudah Dibaca</div>
            </div>
        </div>
    </div>

    {{-- Notifications List --}}
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 12px rgba(0,0,0,0.07);" id="js-notif-card">
        @if($notifications->count() > 0)
            @foreach($notifications as $notification)
            @php
                $icons = [
                    'pesanan_baru' => ['icon'=>'bi-bag-plus-fill','color'=>'#2DB523','bg'=>'#E8F5E9'],
                    'pembayaran_transfer' => ['icon'=>'bi-credit-card-fill','color'=>'#FFB800','bg'=>'#FFF8E1'],
                    'pengiriman_selesai' => ['icon'=>'bi-truck','color'=>'#2DB523','bg'=>'#E8F5E9'],
                ];
                $style = $icons[$notification->type] ?? ['icon'=>'bi-bell-fill','color'=>'#2DB523','bg'=>'#E8F5E9'];
            @endphp
            <div class="d-flex align-items-start p-3 border-bottom notif-item"
                 data-related-type="{{ $notification->related_type }}"
                 data-related-id="{{ $notification->related_id }}"
                 data-notif-id="{{ $notification->id }}"
                 data-is-read="{{ $notification->is_read ? '1' : '0' }}"
                 style="background:{{ $notification->is_read ? '#fff' : '#F1F8E9' }};transition:background 0.2s;{{ $notification->related_type === 'pesanan' ? 'cursor:pointer;' : '' }}">
                {{-- Icon --}}
                <div style="width:42px;height:42px;border-radius:50%;background:{{ $style['bg'] }};display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-right:14px;">
                    <i class="bi {{ $style['icon'] }}" style="font-size:18px;color:{{ $style['color'] }};"></i>
                </div>
                {{-- Content --}}
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span style="font-size:14px;font-weight:700;color:#1a1a1a;">{{ $notification->title }}</span>
                            @if(!$notification->is_read)
                                <span style="background:#2DB523;color:#fff;font-size:10px;font-weight:700;padding:1px 7px;border-radius:20px;margin-left:6px;">Baru</span>
                            @endif
                        </div>
                        <small style="color:#bbb;font-size:11px;white-space:nowrap;margin-left:10px;">{{ $notification->created_at->diffForHumans() }}</small>
                    </div>
                    <p style="font-size:13px;color:#666;margin:4px 0 6px;">{{ $notification->message }}</p>
                    <small style="color:#bbb;font-size:11px;">{{ $notification->created_at->format('d M Y, H:i') }}</small>
                </div>
                {{-- Action --}}
                <div style="margin-left:12px;flex-shrink:0;">
                    @if(!$notification->is_read)
                        <button onclick="markReadAdmin({{ $notification->id }}, this)" style="background:transparent;border:1.5px solid #2DB523;color:#2DB523;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;">
                            <i class="bi bi-check2"></i> Baca
                        </button>
                    @else
                        <span style="background:#E8F5E9;color:#2DB523;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:600;">
                            <i class="bi bi-check2-all"></i> Dibaca
                        </span>
                    @endif
                </div>
            </div>
            @endforeach
            <div class="d-flex justify-content-center p-3">
                {{ $notifications->links() }}
            </div>
        @else
            <div class="text-center p-5">
                <div style="width:72px;height:72px;border-radius:50%;background:#E8F5E9;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <i class="bi bi-bell-slash" style="font-size:32px;color:#2DB523;"></i>
                </div>
                <h6 style="color:#1a1a1a;font-weight:700;">Tidak ada notifikasi</h6>
                <p style="color:#aaa;font-size:13px;">Semua aktivitas akan muncul di sini</p>
            </div>
        @endif
    </div>
</div>

<script>
function markReadAdmin(id, btn) {
    fetch('/admin/notifications/' + id + '/read', {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}
    }).then(() => location.reload());
}
function markAllReadAdmin() {
    fetch('/admin/notifications/read-all', {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}
    }).then(() => location.reload());
}

(function() {
    let lastDataString = null;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderNotifications(data) {
        const card = document.getElementById('js-notif-card');
        if (!card) return;

        if (data.notifications.length === 0) {
            card.innerHTML = `
                <div class="text-center p-5">
                    <div style="width:72px;height:72px;border-radius:50%;background:#E8F5E9;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <i class="bi bi-bell-slash" style="font-size:32px;color:#2DB523;"></i>
                    </div>
                    <h6 style="color:#1a1a1a;font-weight:700;">Tidak ada notifikasi</h6>
                    <p style="color:#aaa;font-size:13px;">Semua aktivitas akan muncul di sini</p>
                </div>
            `;
            return;
        }

        let html = '';
        data.notifications.forEach(function(n) {
            const bgRow = n.is_read ? '#fff' : '#F1F8E9';
            const badgeBaru = !n.is_read
                ? `<span style="background:#2DB523;color:#fff;font-size:10px;font-weight:700;padding:1px 7px;border-radius:20px;margin-left:6px;">Baru</span>`
                : '';
            const actionHtml = !n.is_read
                ? `<button onclick="markReadAdmin(${n.id}, this)" style="background:transparent;border:1.5px solid #2DB523;color:#2DB523;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;"><i class="bi bi-check2"></i> Baca</button>`
                : `<span style="background:#E8F5E9;color:#2DB523;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:600;"><i class="bi bi-check2-all"></i> Dibaca</span>`;

            html += `
                <div class="d-flex align-items-start p-3 border-bottom notif-item"
                     data-related-type="${n.related_type || ''}"
                     data-related-id="${n.related_id || ''}"
                     data-notif-id="${n.id}"
                     data-is-read="${n.is_read ? '1' : '0'}"
                     style="background:${bgRow};transition:background 0.2s;${n.related_type === 'pesanan' ? 'cursor:pointer;' : ''}">
                    <div style="width:42px;height:42px;border-radius:50%;background:${n.bg};display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-right:14px;">
                        <i class="bi ${n.icon}" style="font-size:18px;color:${n.color};"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span style="font-size:14px;font-weight:700;color:#1a1a1a;">${escapeHtml(n.title)}</span>
                                ${badgeBaru}
                            </div>
                            <small style="color:#bbb;font-size:11px;white-space:nowrap;margin-left:10px;">${escapeHtml(n.time_human)}</small>
                        </div>
                        <p style="font-size:13px;color:#666;margin:4px 0 6px;">${escapeHtml(n.message)}</p>
                        <small style="color:#bbb;font-size:11px;">${escapeHtml(n.time_full)}</small>
                    </div>
                    <div style="margin-left:12px;flex-shrink:0;">
                        ${actionHtml}
                    </div>
                </div>
            `;
        });
        card.innerHTML = html;
    }

    async function refreshNotifications() {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const page = urlParams.get('page') || 1;

            const response = await fetch(`{{ route('admin.notifications.data') }}?page=${page}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();

            const newDataString = JSON.stringify(data);

            if (lastDataString === null) {
                lastDataString = newDataString;
            } else if (newDataString !== lastDataString) {
                lastDataString = newDataString;

                const elTotal = document.getElementById('js-total-notif');
                if (elTotal) elTotal.textContent = data.total_count;

                const elUnread = document.getElementById('js-unread-notif');
                if (elUnread) elUnread.textContent = data.unread_count;

                const elRead = document.getElementById('js-read-notif');
                if (elRead) elRead.textContent = data.read_count;

                renderNotifications(data);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    document.addEventListener('click', function(e) {
        const item = e.target.closest('.notif-item');
        if (!item) return;

        if (e.target.closest('button')) {
            return;
        }

        const relatedType = item.dataset.relatedType;
        const relatedId = item.dataset.relatedId;
        const notifId = item.dataset.notifId;
        const isRead = item.dataset.isRead === '1';

        if (relatedType === 'pesanan' && relatedId) {
            if (!isRead) {
                fetch(`/admin/notifications/${notifId}/read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                }).finally(() => {
                    window.location.href = `/admin/pesanan/${relatedId}`;
                });
            } else {
                window.location.href = `/admin/pesanan/${relatedId}`;
            }
        }
    });

    setInterval(refreshNotifications, 10000);
})();
</script>
@endsection