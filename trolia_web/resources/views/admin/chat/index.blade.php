@extends('admin.layouts.app')

@section('title', 'Chat Pelanggan - Trolia Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a1a;">
            <i class="bi bi-chat-dots-fill me-2" style="color:#2DB523;"></i>Chat Pelanggan
        </h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola pesan masuk dari pelanggan & mitra</p>
    </div>
    @if($totalUnread > 0)
    <span id="total-unread-badge" class="badge rounded-pill" style="background:#2DB523;font-size:13px;padding:8px 14px;">
        {{ $totalUnread }} pesan belum dibaca
    </span>
    @endif
</div>

@if($chats->isEmpty())
<div class="card" style="border-radius:16px;">
    <div class="card-body text-center py-5">
        <i class="bi bi-chat-square-text" style="font-size:48px;color:#e0e0e0;"></i>
        <p class="mt-3 text-muted">Belum ada chat masuk</p>
    </div>
</div>
@else
<div class="card" style="border-radius:16px;overflow:hidden;">
    <div class="card-body p-0" id="chat-list-container">
        @foreach($chats as $chat)
        <a href="/admin/chat/{{ $chat->id }}"
           class="d-flex align-items-center text-decoration-none px-4 py-3"
           style="border-bottom:1px solid #f5f5f5;transition:background 0.2s;
                  background:{{ $chat->unread_count > 0 ? '#F1F8E9' : '#fff' }};"
           onmouseover="this.style.background='#f8f9fa'"
           onmouseout="this.style.background='{{ $chat->unread_count > 0 ? '#F1F8E9' : '#fff' }}'">

            {{-- Avatar --}}
            <div style="width:44px;height:44px;border-radius:50%;background:#2DB523;
                        display:flex;align-items:center;justify-content:center;
                        font-weight:700;font-size:16px;color:#fff;flex-shrink:0;">
                {{ strtoupper(substr($chat->user->name ?? 'U', 0, 1)) }}
            </div>

            {{-- Info --}}
            <div class="ms-3 flex-grow-1" style="min-width:0;">
                <div class="d-flex justify-content-between align-items-center">
                    <span style="font-weight:{{ $chat->unread_count > 0 ? '700' : '600' }};
                                 font-size:14px;color:#1a1a1a;">
                        {{ $chat->user->name ?? 'Pengguna' }}
                    </span>
                    <span style="font-size:11px;color:#aaa;">
                        {{ $chat->last_message_at ? $chat->last_message_at->diffForHumans() : '' }}
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span style="font-size:12px;color:#888;white-space:nowrap;
                                 overflow:hidden;text-overflow:ellipsis;max-width:220px;">
                        {{ $chat->latestMessage?->pesan ?? 'Belum ada pesan' }}
                    </span>
                    @if($chat->unread_count > 0)
                    <span class="badge rounded-pill ms-2"
                          style="background:#2DB523;font-size:11px;min-width:20px;">
                        {{ $chat->unread_count }}
                    </span>
                    @endif
                </div>
            </div>
        </a>
        @endforeach
    </div>
</div>
@endif

<script>
function refreshChatList() {
    fetch('/admin/chat', {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.chats) return;
        const container = document.getElementById('chat-list-container');
        if (!container) return;

        let html = '';
        data.chats.forEach(chat => {
            const unread = chat.unread_count > 0;
            const bg = unread ? '#F1F8E9' : '#fff';
            const fw = unread ? '700' : '600';
            const initial = (chat.user_name || 'U').charAt(0).toUpperCase();
            const lastMsg = chat.latest_message || 'Belum ada pesan';
            const lastTime = chat.last_message_at_human || '';
            const badgeHtml = unread
                ? `<span class="badge rounded-pill ms-2" style="background:#2DB523;font-size:11px;min-width:20px;">${chat.unread_count}</span>`
                : '';
            html += `
            <a href="/admin/chat/${chat.id}"
               class="d-flex align-items-center text-decoration-none px-4 py-3"
               style="border-bottom:1px solid #f5f5f5;transition:background 0.2s;background:${bg};"
               onmouseover="this.style.background='#f8f9fa'"
               onmouseout="this.style.background='${bg}'">
                <div style="width:44px;height:44px;border-radius:50%;background:#2DB523;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;color:#fff;flex-shrink:0;">
                    ${initial}
                </div>
                <div class="ms-3 flex-grow-1" style="min-width:0;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span style="font-weight:${fw};font-size:14px;color:#1a1a1a;">${chat.user_name || 'Pengguna'}</span>
                        <span style="font-size:11px;color:#aaa;">${lastTime}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span style="font-size:12px;color:#888;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px;">${lastMsg}</span>
                        ${badgeHtml}
                    </div>
                </div>
            </a>`;
        });
        container.innerHTML = html;

        const totalUnread = data.chats.reduce((sum, c) => sum + (c.unread_count || 0), 0);
        const badge = document.getElementById('total-unread-badge');
        if (badge) {
            if (totalUnread > 0) {
                badge.textContent = totalUnread + ' pesan belum dibaca';
                badge.style.display = 'inline';
            } else {
                badge.style.display = 'none';
            }
        }
    })
    .catch(() => {});
}
setInterval(refreshChatList, 5000);
</script>
@endsection
