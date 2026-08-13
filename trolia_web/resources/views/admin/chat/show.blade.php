@extends('admin.layouts.app')

@section('title', 'Chat Pelanggan - Trolia Admin')

@section('content')
<div class="d-flex align-items-center mb-3 gap-3">
    <a href="/admin/chat" class="btn btn-secondary btn-sm" style="border-radius:8px;">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <div class="d-flex align-items-center gap-2">
        <div style="position:relative;">
            <div style="width:40px;height:40px;border-radius:50%;background:#2DB523;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;color:#fff;">
                {{ strtoupper(substr($chat->user->name ?? 'U', 0, 1)) }}
            </div>
            <div id="user-status-dot" style="width:11px;height:11px;border-radius:50%;background:#aaa;border:2px solid #fff;position:absolute;bottom:1px;right:1px;"></div>
        </div>
        <div>
            <div style="font-weight:700;font-size:15px;color:#1a1a1a;">{{ $chat->user->name ?? 'Pengguna' }}</div>
            <div id="user-status-text" style="font-size:12px;color:#aaa;">Offline</div>
        </div>
    </div>
</div>

<div class="card" style="border-radius:16px;overflow:hidden;display:flex;flex-direction:column;height:calc(100vh - 210px);">

    {{-- Area pesan --}}
    <div id="chat-messages" style="flex:1;overflow-y:auto;padding:16px 20px;background:#ECE5DD;display:flex;flex-direction:column;gap:2px;">
        @php
            $lastDay = null;
            $months  = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        @endphp

        @foreach($messages as $msg)
        @php
            $msgDay  = \Carbon\Carbon::parse($msg->created_at)->setTimezone('Asia/Jakarta')->format('Y-m-d');
            $isAdmin = $msg->sender_role === 'admin';
            $time    = \Carbon\Carbon::parse($msg->created_at)->setTimezone('Asia/Jakarta')->format('H:i');
            if ($msgDay !== $lastDay) {
                $lastDay = $msgDay;
                $dt      = \Carbon\Carbon::parse($msg->created_at)->setTimezone('Asia/Jakarta');
                $today   = \Carbon\Carbon::today('Asia/Jakarta');
                $diff    = $today->diffInDays($dt->copy()->startOfDay(), false);
                if ($diff === 0)       $dateLabel = 'Hari ini';
                elseif ($diff === -1)  $dateLabel = 'Kemarin';
                else                   $dateLabel = $dt->day.' '.$months[$dt->month].' '.$dt->year;
            } else { $dateLabel = null; }
        @endphp

        @if($dateLabel)
        <div class="d-flex align-items-center gap-2 my-2">
            <div style="flex:1;height:1px;background:rgba(0,0,0,0.12);"></div>
            <span style="font-size:11px;color:#666;background:rgba(255,255,255,0.7);padding:3px 12px;border-radius:12px;white-space:nowrap;">{{ $dateLabel }}</span>
            <div style="flex:1;height:1px;background:rgba(0,0,0,0.12);"></div>
        </div>
        @endif

        <div class="d-flex {{ $isAdmin ? 'justify-content-end' : 'justify-content-start' }} mb-1" data-id="{{ $msg->id }}">
            @if(!$isAdmin)
            <div style="width:26px;height:26px;border-radius:50%;background:#ccc;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#555;flex-shrink:0;align-self:flex-end;margin-right:5px;">
                {{ strtoupper(substr($chat->user->name ?? 'U', 0, 1)) }}
            </div>
            @endif
            <div style="max-width:65%;">
                {{-- Reply preview --}}
                @if($msg->replyTo)
                <div onclick="scrollToMsg({{ $msg->replyTo->id }})" style="background:rgba(0,0,0,0.08);border-left:3px solid #2DB523;border-radius:8px;padding:6px 10px;margin-bottom:4px;cursor:pointer;font-size:11px;color:#555;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ $msg->replyTo->pesan ?: 'Gambar' }}
                </div>
                @endif
                <div style="background:{{ $isAdmin ? '#DCF8C6' : '#fff' }};padding:8px 12px;border-radius:{{ $isAdmin ? '14px 14px 3px 14px' : '14px 14px 14px 3px' }};box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                    {{-- Gambar --}}
                    @if($msg->gambar)
                    <img src="{{ $msg->gambar }}" style="max-width:220px;border-radius:8px;display:block;margin-bottom:4px;" onclick="window.open('{{ $msg->gambar }}','_blank')">
                    @endif
                    {{-- Teks --}}
                    @if($msg->pesan !== null && $msg->pesan !== '')
                    <span style="font-size:13px;color:#1a1a1a;line-height:1.5;display:block;">{{ $msg->pesan }}</span>
                    @endif
                    <div style="display:flex;align-items:center;gap:4px;justify-content:flex-end;margin-top:3px;">
                        <span style="font-size:10px;color:#999;">{{ $time }}</span>
                        @if($isAdmin)
                            @if($msg->is_read)
                            <i class="bi bi-check2-all" style="color:#4FC3F7;font-size:12px;"></i>
                            @else
                            <i class="bi bi-check2" style="color:#aaa;font-size:12px;"></i>
                            @endif
                        @endif
                    </div>
                </div>
                {{-- Tombol reply & delete --}}
                <div class="msg-actions d-flex gap-1 mt-1" style="opacity:0;transition:opacity 0.2s;justify-content:{{ $isAdmin ? 'flex-end' : 'flex-start' }}">
                    <button onclick="setReply({{ $msg->id }}, '{{ addslashes($msg->pesan) }}')"
                            style="background:rgba(0,0,0,0.08);border:none;border-radius:6px;padding:3px 8px;font-size:11px;cursor:pointer;color:#555;">
                        <i class="bi bi-reply"></i> Balas
                    </button>
                    @if($isAdmin)
                    <button onclick="deleteMsg({{ $msg->id }}, this)"
                            style="background:rgba(220,53,69,0.1);border:none;border-radius:6px;padding:3px 8px;font-size:11px;cursor:pointer;color:#dc3545;">
                        <i class="bi bi-trash3"></i> Hapus
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @endforeach

        {{-- Typing indicator (awalnya hidden) --}}
        <div id="typing-indicator" style="display:none;align-items:flex-end;gap:8px;margin-bottom:4px;">
            <div style="width:26px;height:26px;border-radius:50%;background:#ccc;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#555;">
                {{ strtoupper(substr($chat->user->name ?? 'U', 0, 1)) }}
            </div>
            <div style="background:#fff;padding:10px 14px;border-radius:14px 14px 14px 3px;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                <div style="display:flex;gap:4px;align-items:center;">
                    <span class="typing-dot"></span>
                    <span class="typing-dot" style="animation-delay:0.2s;"></span>
                    <span class="typing-dot" style="animation-delay:0.4s;"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Reply preview bar --}}
    <div id="reply-bar" style="display:none;background:#f0f0f0;padding:8px 16px;border-top:1px solid #e0e0e0;">
        <div style="background:#fff;border-left:3px solid #2DB523;border-radius:8px;padding:6px 10px;display:flex;justify-content:space-between;align-items:center;">
            <span id="reply-text" style="font-size:12px;color:#555;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:90%;"></span>
            <button onclick="cancelReply()" style="background:none;border:none;color:#aaa;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>
    </div>

    {{-- Input area --}}
    <div style="padding:12px 16px;background:#fff;border-top:1px solid #f0f0f0;">
        <div class="d-flex gap-2 align-items-end">
            {{-- Tombol gambar --}}
            <label for="img-input" style="width:40px;height:40px;border-radius:50%;background:#f5f5f5;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;">
                <i class="bi bi-image" style="color:#888;font-size:17px;"></i>
            </label>
            <input type="file" id="img-input" accept="image/*" style="display:none;" onchange="sendImage(this)">

            <textarea id="msg-input" placeholder="Tulis balasan..." rows="1"
                      style="flex:1;border-radius:20px;border:1px solid #e0e0e0;padding:10px 16px;font-size:13px;resize:none;outline:none;font-family:inherit;line-height:1.5;background:#f5f5f5;"
                      onkeydown="handleKey(event)" oninput="onTyping()"></textarea>

            <button onclick="sendMessage()" id="send-btn"
                    style="width:42px;height:42px;border-radius:50%;background:#2DB523;border:none;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;cursor:pointer;">
                <i class="bi bi-send-fill" style="font-size:15px;"></i>
            </button>
        </div>
    </div>
</div>

<style>
.msg-bubble-wrapper:hover .msg-actions { opacity: 1 !important; }
[data-id]:hover + .msg-actions, [data-id]:hover .msg-actions { opacity: 1 !important; }
.typing-dot {
    width: 7px; height: 7px; border-radius: 50%; background: #aaa;
    display: inline-block;
    animation: typingBounce 0.9s infinite ease-in-out;
}
@keyframes typingBounce {
    0%, 60%, 100% { transform: translateY(0); }
    30% { transform: translateY(-5px); }
}
</style>

<script>
const chatId    = {{ $chat->id }};
const csrfToken = document.querySelector('meta[name=csrf-token]').content;
const MONTHS    = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
let lastId      = {{ $messages->last()?->id ?? 0 }};
let lastDay     = '{{ $messages->last() ? \Carbon\Carbon::parse($messages->last()->created_at)->setTimezone("Asia/Jakarta")->format("Y-m-d") : "" }}';
let userIsOnline = {{ $userOnline ? 'true' : 'false' }};
let replyToId   = null;
let typingTimeout;

function scrollToBottom() {
    const el = document.getElementById('chat-messages');
    el.scrollTop = el.scrollHeight;
}
function scrollToMsg(id) {
    const el = document.querySelector(`[data-id="${id}"]`);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function handleKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
}
function onTyping() {
    clearTimeout(typingTimeout);
    // Kirim typing indicator ke server
    fetch(`/admin/chat/${chatId}/typing`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    }).catch(() => {});
    typingTimeout = setTimeout(() => {}, 2000);
}

function formatTime(dateStr) {
    const wib = new Date(new Date(dateStr).getTime() + 7 * 3600000);
    return wib.toISOString().slice(11, 16);
}
function dayKey(dateStr) {
    return new Date(new Date(dateStr).getTime() + 7 * 3600000).toISOString().slice(0, 10);
}
function getDateLabel(dateStr) {
    const day = dayKey(dateStr);
    const todayWib = new Date(Date.now() + 7 * 3600000).toISOString().slice(0, 10);
    const yestWib  = new Date(Date.now() + 7 * 3600000 - 86400000).toISOString().slice(0, 10);
    if (day === todayWib) return 'Hari ini';
    if (day === yestWib)  return 'Kemarin';
    const d = new Date(new Date(dateStr).getTime() + 7 * 3600000);
    return `${d.getDate()} ${MONTHS[d.getMonth()+1]} ${d.getFullYear()}`;
}

function buildDateDivider(label) {
    return `<div class="d-flex align-items-center gap-2 my-2">
        <div style="flex:1;height:1px;background:rgba(0,0,0,0.12);"></div>
        <span style="font-size:11px;color:#666;background:rgba(255,255,255,0.7);padding:3px 12px;border-radius:12px;white-space:nowrap;">${label}</span>
        <div style="flex:1;height:1px;background:rgba(0,0,0,0.12);"></div>
    </div>`;
}

function appendMessage(msg) {
    const isAdmin = msg.sender_role === 'admin';
    const time    = formatTime(msg.created_at);
    const day     = dayKey(msg.created_at);
    const el      = document.getElementById('chat-messages');
    const typingEl = document.getElementById('typing-indicator');
    const userInit = '{{ strtoupper(substr($chat->user->name ?? "U", 0, 1)) }}';

    // Sembunyikan typing indicator dulu saat pesan baru masuk
    typingEl.style.display = 'none';

    if (day !== lastDay) {
        lastDay = day;
        typingEl.insertAdjacentHTML('beforebegin', buildDateDivider(getDateLabel(msg.created_at)));
    }

    const replyHtml = msg.reply_to
        ? `<div onclick="scrollToMsg(${msg.reply_to.id})" style="background:rgba(0,0,0,0.08);border-left:3px solid #2DB523;border-radius:8px;padding:6px 10px;margin-bottom:4px;cursor:pointer;font-size:11px;color:#555;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${msg.reply_to.pesan || 'Gambar'}</div>`
        : '';
    const imgHtml = msg.gambar
        ? `<img src="${msg.gambar}" style="max-width:220px;border-radius:8px;display:block;margin-bottom:4px;" onclick="window.open('${msg.gambar}','_blank')">`
        : '';
    const textHtml = (msg.pesan !== null && msg.pesan !== '')
        ? `<span style="font-size:13px;color:#1a1a1a;line-height:1.5;display:block;">${msg.pesan}</span>`
        : '';
    const checkIcon = isAdmin
        ? `<i class="bi bi-check2" style="color:#aaa;font-size:12px;"></i>`
        : '';
    const actionsHtml = `
        <div class="msg-actions d-flex gap-1 mt-1" style="opacity:0;transition:opacity 0.2s;justify-content:${isAdmin ? 'flex-end' : 'flex-start'}">
            <button onclick="setReply(${msg.id}, '${(msg.pesan||'').replace(/'/g,"&#39;")}')"
                    style="background:rgba(0,0,0,0.08);border:none;border-radius:6px;padding:3px 8px;font-size:11px;cursor:pointer;color:#555;">
                <i class="bi bi-reply"></i> Balas
            </button>
            ${isAdmin ? `<button onclick="deleteMsg(${msg.id}, this)" style="background:rgba(220,53,69,0.1);border:none;border-radius:6px;padding:3px 8px;font-size:11px;cursor:pointer;color:#dc3545;"><i class="bi bi-trash3"></i> Hapus</button>` : ''}
        </div>`;

    const html = `
    <div class="d-flex ${isAdmin ? 'justify-content-end' : 'justify-content-start'} mb-1" data-id="${msg.id}"
         onmouseenter="this.querySelector('.msg-actions').style.opacity='1'"
         onmouseleave="this.querySelector('.msg-actions').style.opacity='0'">
        ${!isAdmin ? `<div style="width:26px;height:26px;border-radius:50%;background:#ccc;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#555;flex-shrink:0;align-self:flex-end;margin-right:5px;">${userInit}</div>` : ''}
        <div style="max-width:65%;">
            ${replyHtml}
            <div style="background:${isAdmin ? '#DCF8C6' : '#fff'};padding:8px 12px;border-radius:${isAdmin ? '14px 14px 3px 14px' : '14px 14px 14px 3px'};box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                ${imgHtml}${textHtml}
                <div style="display:flex;align-items:center;gap:4px;justify-content:flex-end;margin-top:3px;">
                    <span style="font-size:10px;color:#999;">${time}</span>${checkIcon}
                </div>
            </div>
            ${actionsHtml}
        </div>
    </div>`;

    typingEl.insertAdjacentHTML('beforebegin', html);
    scrollToBottom();
    lastId = msg.id;
}

async function sendMessage() {
    const input = document.getElementById('msg-input');
    const pesan = input.value.trim();
    if (!pesan) return;
    input.value = '';
    document.getElementById('send-btn').disabled = true;
    try {
        const body = { pesan };
        if (replyToId) body.reply_to_id = replyToId;
        cancelReply();
        await fetch(`/admin/chat/${chatId}/send`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify(body),
        });
        // Langsung poll untuk ambil pesan terbaru dengan reply_to lengkap
        await poll();
    } catch(e) { console.error(e); }
    finally {
        document.getElementById('send-btn').disabled = false;
        input.focus();
    }
}

async function sendImage(input) {
    if (!input.files[0]) return;
    const fd = new FormData();
    fd.append('gambar', input.files[0]);
    if (replyToId) fd.append('reply_to_id', replyToId);
    cancelReply();
    input.value = '';
    try {
        await fetch(`/admin/chat/${chatId}/send`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: fd,
        });
        await poll();
    } catch(e) { console.error(e); }
}

async function deleteMsg(id, btn) {
    if (!confirm('Hapus pesan ini?')) return;
    await fetch(`/admin/chat/messages/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    });
    btn.closest('[data-id]').remove();
}

function setReply(id, text) {
    replyToId = id;
    document.getElementById('reply-bar').style.display = 'block';
    document.getElementById('reply-text').textContent = text || 'Gambar';
    document.getElementById('msg-input').focus();
}
function cancelReply() {
    replyToId = null;
    document.getElementById('reply-bar').style.display = 'none';
}

// Polling pesan baru + status user
async function poll() {
    try {
        const res  = await fetch(`/admin/chat/${chatId}/poll?last_id=${lastId}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        console.log('Poll response:', data);
        console.log('lastId saat ini:', lastId);

        const newUserMessages = data.messages.filter(msg => msg.sender_role === 'user');
        if (newUserMessages.length > 0) {
            playPesananNotificationSound();
        }

        data.messages.forEach(msg => appendMessage(msg));

        // Update centang jadi double biru untuk pesan admin yang sudah dibaca
        if (data.messages.length > 0) {
            document.querySelectorAll('[data-id] .bi-check2').forEach(el => {
                el.className = 'bi bi-check2-all';
                el.style.color = '#4FC3F7';
            });
        }

        // Status user online
        const dot  = document.getElementById('user-status-dot');
        const text = document.getElementById('user-status-text');
        if (data.user_online) {
            dot.style.background  = '#4CAF50';
            text.textContent      = 'Online';
            text.style.color      = '#4CAF50';
        } else {
            dot.style.background  = '#aaa';
            text.textContent      = 'Offline';
            text.style.color      = '#aaa';
        }

        // Typing indicator
        const typingEl = document.getElementById('typing-indicator');
        typingEl.style.display = data.user_typing ? 'flex' : 'none';
        if (data.user_typing) scrollToBottom();

    } catch(e) {}
}

document.addEventListener('DOMContentLoaded', () => {
    // Pastikan typing indicator tersembunyi saat pertama load
    const ti = document.getElementById('typing-indicator');
    ti.style.display = 'none';
    ti.style.removeProperty('display');
    ti.style.display = 'none';

    // Set lastDay dari pesan terakhir yang ada
    const lastBubble = document.querySelector('[data-id]');
    if (!lastBubble) lastDay = '';

    // Inisialisasi status online dari server
    const dot  = document.getElementById('user-status-dot');
    const text = document.getElementById('user-status-text');
    if (userIsOnline) {
        dot.style.background  = '#4CAF50';
        text.textContent      = 'Online';
        text.style.color      = '#4CAF50';
    }

    scrollToBottom();
    setInterval(poll, 2000);

    // Set admin offline saat keluar dari halaman
    function setAdminOffline() {
        const fd = new FormData();
        fd.append('_token', csrfToken);
        navigator.sendBeacon('/admin/chat/offline', fd);
    }
    window.addEventListener('beforeunload', setAdminOffline);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') setAdminOffline();
        if (document.visibilityState === 'visible') {
            poll(); // refresh segera saat tab aktif kembali
        }
    });
    // Hover show actions
    document.addEventListener('mouseover', e => {
        const bubble = e.target.closest('[data-id]');
        if (bubble) {
            const actions = bubble.querySelector('.msg-actions');
            if (actions) actions.style.opacity = '1';
        }
    });
    document.addEventListener('mouseout', e => {
        const bubble = e.target.closest('[data-id]');
        if (bubble && !bubble.contains(e.relatedTarget)) {
            const actions = bubble.querySelector('.msg-actions');
            if (actions) actions.style.opacity = '0';
        }
    });
});
</script>
@endsection