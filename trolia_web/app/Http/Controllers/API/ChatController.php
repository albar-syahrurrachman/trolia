<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    // GET /chat/messages
    public function getMessages(Request $request)
    {
        $user = $request->user();

        // Update status online user
        Cache::put("user_online_{$user->id}", true, now()->addSeconds(15));

        $chat = Chat::where('user_id', $user->id)
            ->where('status', 'open')
            ->first();

        if (!$chat) {
            return response()->json(['chat_id' => null, 'messages' => []]);
        }

        ChatMessage::where('chat_id', $chat->id)
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = ChatMessage::where('chat_id', $chat->id)
            ->whereNull('deleted_at')
            ->with('sender:id,name', 'replyTo')
            ->orderBy('created_at', 'asc')
            ->get();

        // Cek apakah admin online
        $adminOnline = Cache::get('admin_online', false);

        return response()->json([
            'chat_id'      => $chat->id,
            'messages'     => $messages,
            'admin_online' => $adminOnline,
        ]);
    }

    // POST /chat/send
    public function sendMessage(Request $request)
    {
        $request->validate([
            'pesan'  => 'nullable|string|max:1000',
            'gambar' => 'nullable|image|max:5120',
        ]);

        $user = $request->user();

        // Update status online user
        Cache::put("user_online_{$user->id}", true, now()->addSeconds(15));

        $chat = Chat::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'open'],
            ['last_message_at' => now()]
        );

        $gambarUrl = null;
        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('chat_images', 'public');
            $gambarUrl = config('app.url') . Storage::url($path);
        }

        $message = ChatMessage::create([
            'chat_id'     => $chat->id,
            'sender_id'   => $user->id,
            'sender_role' => 'user',
            'pesan'       => $request->pesan ?? '',
            'gambar'      => $gambarUrl,
            'reply_to_id' => $request->reply_to_id,
        ]);

        $chat->update(['last_message_at' => now()]);

        // Hapus typing indicator
        Cache::forget("typing_user_{$chat->id}");

        return response()->json($message->load('sender:id,name', 'replyTo'), 201);
    }

    // POST /chat/typing — user sedang mengetik
    public function typing(Request $request)
    {
        $user  = $request->user();
        $chat  = Chat::where('user_id', $user->id)->first();
        if (!$chat) return response()->json(['ok' => true]);

        Cache::put("typing_user_{$chat->id}", $user->name, now()->addSeconds(10));
        return response()->json(['ok' => true]);
    }

    // GET /chat/status — cek admin online & typing
    public function status(Request $request)
    {
        $user  = $request->user();
        Cache::put("user_online_{$user->id}", true, now()->addSeconds(15));

        $chat  = Chat::where('user_id', $user->id)->first();
        $adminTyping = $chat
            ? Cache::get("typing_admin_{$chat->id}", false)
            : false;

        return response()->json([
            'admin_online'  => Cache::get('admin_online', false),
            'admin_typing'  => $adminTyping,
        ]);
    }

    // GET /chat/unread-count
    public function unreadCount(Request $request)
    {
        $user = $request->user();
        $chat = Chat::where('user_id', $user->id)->first();
        if (!$chat) return response()->json(['count' => 0]);

        $count = ChatMessage::where('chat_id', $chat->id)
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    // POST /chat/offline — user keluar dari halaman chat
    public function setOffline(Request $request)
    {
        $user = $request->user();
        Cache::forget("user_online_{$user->id}");
        return response()->json(['ok' => true]);
    }

    // DELETE /chat/messages/{id}
    public function deleteMessage(Request $request, $id)
    {
        $user = $request->user();
        $msg  = ChatMessage::where('id', $id)
            ->where('sender_id', $user->id)
            ->firstOrFail();

        $msg->pesan = '';
        $msg->save();
        $msg->delete();
        return response()->json(['deleted' => true]);
    }

    // ── ADMIN endpoints ──────────────────────────────────────────────────────

    public function adminGetAllChats(Request $request)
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

        return response()->json($chats);
    }

    public function adminGetMessages(Request $request, $chatId)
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

        return response()->json([
            'chat'         => $chat,
            'messages'     => $messages,
            'user_online'  => $userOnline,
        ]);
    }

    public function adminSendMessage(Request $request, $chatId)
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
            'sender_id'   => $request->user()->id,
            'sender_role' => 'admin',
            'pesan'       => $request->pesan ?? '',
            'gambar'      => $gambarUrl,
            'reply_to_id' => $request->reply_to_id,
        ]);

        $chat->update(['last_message_at' => now()]);

        Cache::forget("typing_admin_{$chatId}");

        return response()->json($message->load('sender:id,name', 'replyTo'), 201);
    }

    public function adminPoll(Request $request, $chatId)
    {
        Cache::put('admin_online', true, now()->addSeconds(15));

        $lastId = $request->query('last_id', 0);

        $messages = ChatMessage::where('chat_id', $chatId)
            ->where('id', '>', $lastId)
            ->whereNull('deleted_at')
            ->with('sender:id,name', 'replyTo')
            ->orderBy('created_at', 'asc')
            ->get();

        ChatMessage::where('chat_id', $chatId)
            ->where('sender_role', 'user')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $userOnline = Cache::get("user_online_{$chatId}", false);
        $userTyping = Cache::get("typing_user_{$chatId}", false);

        return response()->json([
            'messages'    => $messages,
            'user_online' => $userOnline,
            'user_typing' => $userTyping,
        ]);
    }

    public function adminTyping(Request $request, $chatId)
    {
        Cache::put('admin_online', true, now()->addSeconds(15));
        Cache::put("typing_admin_{$chatId}", true, now()->addSeconds(4));
        return response()->json(['ok' => true]);
    }

    public function adminDeleteMessage(Request $request, $id)
    {
        $msg = ChatMessage::findOrFail($id);
        $msg->update(['deleted_at' => now(), 'pesan' => '']);
        return response()->json(['deleted' => true]);
    }

    public function unreadCount2(Request $request)
    {
        $count = ChatMessage::where('sender_role', 'user')
            ->where('is_read', false)
            ->count();
        return response()->json(['count' => $count]);
    }
}