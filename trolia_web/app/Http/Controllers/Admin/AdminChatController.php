<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AdminChatController extends Controller
{
    // Halaman daftar semua chat
    public function index(Request $request)
    {
        Cache::put('admin_online', true, now()->addSeconds(15));

        $chats = Chat::with(['user:id,name,email', 'latestMessage'])
            ->orderBy('last_message_at', 'desc')
            ->get()
            ->map(function ($chat) {
                $chat->unread_count = ChatMessage::where('chat_id', $chat->id)
                    ->where('sender_role', 'user')
                    ->where('is_read', false)
                    ->count();
                $chat->user_online = Cache::get("user_online_{$chat->user_id}", false);
                return $chat;
            });

        $totalUnread = $chats->sum('unread_count');

        if ($request->ajax()) {
            return response()->json([
                'chats' => $chats->map(fn($c) => [
                    'id'                    => $c->id,
                    'user_name'             => $c->user->name ?? 'Pengguna',
                    'unread_count'          => $c->unread_count,
                    'latest_message'        => $c->latestMessage?->pesan ?? 'Belum ada pesan',
                    'last_message_at_human' => $c->last_message_at?->diffForHumans() ?? '',
                ]),
            ]);
        }

        return view('admin.chat.index', compact('chats', 'totalUnread'));
    }

    // Halaman detail chat dengan 1 user
    public function show($chatId)
    {
        Cache::put('admin_online', true, now()->addSeconds(15));

        $chat = Chat::with('user:id,name,email')->findOrFail($chatId);

        ChatMessage::where('chat_id', $chatId)
            ->where('sender_role', 'user')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = ChatMessage::where('chat_id', $chatId)
            ->whereNull('deleted_at')
            ->with('sender:id,name', 'replyTo')
            ->orderBy('created_at', 'asc')
            ->get();

        $userOnline = Cache::get("user_online_{$chat->user_id}", false);

        return view('admin.chat.show', compact('chat', 'messages', 'userOnline'));
    }

    // Admin kirim pesan (AJAX)
    public function send(Request $request, $chatId)
    {
        $request->validate([
            'pesan'  => 'nullable|string|max:1000',
            'gambar' => 'nullable|image|max:5120',
        ]);

        Cache::put('admin_online', true, now()->addSeconds(15));

        $chat = Chat::findOrFail($chatId);

        $gambarUrl = null;
        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('chat_images', 'public');
            $gambarUrl = config('app.url') . Storage::url($path);
        }

        $message = ChatMessage::create([
            'chat_id'     => $chatId,
            'sender_id'   => auth()->id(),
            'sender_role' => 'admin',
            'pesan'       => $request->pesan ?? '',
            'gambar'      => $gambarUrl,
            'reply_to_id' => $request->reply_to_id,
        ]);

        $chat->update(['last_message_at' => now()]);
        Cache::forget("typing_admin_{$chatId}");

        // Load relasi replyTo dengan eager loading
        $message->load('replyTo');

        return response()->json([
            'id'          => $message->id,
            'pesan'       => $message->pesan,
            'gambar'      => $message->gambar,
            'reply_to_id' => $message->reply_to_id,
            'reply_to'    => $message->replyTo,
            'sender_role' => $message->sender_role,
            'is_read'     => $message->is_read,
            'created_at'  => $message->created_at->toISOString(),
            'sender'      => ['name' => auth()->user()->name],
        ]);
    }

    // Polling pesan baru + status user (AJAX)
    public function adminPoll(Request $request, $chatId)
    {
        try {
            Cache::put('admin_online', true, now()->addSeconds(15));

            $lastId = $request->query('last_id', 0);
            $chat   = Chat::findOrFail($chatId);

            $query = ChatMessage::where('chat_id', $chatId)
                ->where('id', '>', $lastId)
                ->orderBy('created_at', 'asc');

            // Coba load dengan replyTo, fallback tanpa jika kolom belum ada
            try {
                $messages = $query->with('sender:id,name', 'replyTo')->get();
            } catch (\Exception $e) {
                $messages = $query->with('sender:id,name')->get();
            }

            // Tandai pesan user sebagai dibaca
            ChatMessage::where('chat_id', $chatId)
                ->where('sender_role', 'user')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            // Cek status user online & typing
            $userOnline = Cache::get("user_online_{$chat->user_id}", false);
            $userTyping = Cache::get("typing_user_{$chatId}", false);

            return response()->json([
                'messages'    => $messages,
                'user_online' => $userOnline,
                'user_typing' => (bool) $userTyping,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'messages'    => [],
                'user_online' => false,
                'user_typing' => false,
                'error'       => $e->getMessage(),
            ], 500);
        }
    }

    // Admin typing indicator
    public function typing(Request $request, $chatId)
    {
        Cache::put('admin_online', true, now()->addSeconds(15));
        Cache::put("typing_admin_{$chatId}", true, now()->addSeconds(4));
        return response()->json(['ok' => true]);
    }

    // Hapus pesan
    public function deleteMessage(Request $request, $id)
    {
        $msg = ChatMessage::findOrFail($id);
        $msg->pesan = '';
        $msg->save();
        $msg->delete();
        return response()->json(['deleted' => true]);
    }

    // POST /admin/chat/offline — admin keluar dari halaman chat
    public function setOffline()
    {
        Cache::forget('admin_online');
        return response()->json(['ok' => true]);
    }

    // Jumlah total unread untuk badge di sidebar
    public function unreadCount()
    {
        $count = ChatMessage::where('sender_role', 'user')
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }
}