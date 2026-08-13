import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import '../utils/constants.dart';

class ChatService {
  static String get _base => Constants.baseUrl;

  // Ambil semua pesan + status admin
  static Future<Map<String, dynamic>> getMessages(String token) async {
    try {
      final response = await http.get(
        Uri.parse('$_base/chat/messages'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        return jsonDecode(response.body) as Map<String, dynamic>;
      }
      return {'chat_id': null, 'messages': [], 'admin_online': false};
    } catch (_) {
      return {'chat_id': null, 'messages': [], 'admin_online': false};
    }
  }

  // Poll status (online + typing + pesan baru)
  static Future<Map<String, dynamic>> getStatus(String token) async {
    try {
      final response = await http.get(
        Uri.parse('$_base/chat/status'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 8));

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body) as Map<String, dynamic>;
        // Juga ambil pesan terbaru
        final msgs = await getMessages(token);
        data['messages'] = msgs['messages'];
        return data;
      }
      return {'admin_online': false, 'admin_typing': false, 'messages': []};
    } catch (_) {
      return {'admin_online': false, 'admin_typing': false, 'messages': []};
    }
  }

  // Kirim pesan (teks + opsional gambar)
  static Future<Map<String, dynamic>?> sendMessage(
    String token, {
    required String pesan,
    File? image,
    int? replyToId,
  }) async {
    try {
      if (image != null) {
        // Multipart untuk gambar
        final request = http.MultipartRequest(
          'POST',
          Uri.parse('$_base/chat/send'),
        );
        request.headers['Authorization'] = 'Bearer $token';
        request.headers['Accept'] = 'application/json';
        if (pesan.isNotEmpty) request.fields['pesan'] = pesan;
        if (replyToId != null) {
          request.fields['reply_to_id'] = replyToId.toString();
        }
        request.files.add(
          await http.MultipartFile.fromPath('gambar', image.path),
        );
        final streamed = await request.send()
            .timeout(const Duration(seconds: 30));
        final response = await http.Response.fromStream(streamed);
        if (response.statusCode == 201) {
          return jsonDecode(response.body) as Map<String, dynamic>;
        }
        return null;
      } else {
        final response = await http.post(
          Uri.parse('$_base/chat/send'),
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
          body: jsonEncode({
            'pesan': pesan,
            if (replyToId != null) 'reply_to_id': replyToId,
          }),
        ).timeout(const Duration(seconds: 10));

        if (response.statusCode == 201) {
          return jsonDecode(response.body) as Map<String, dynamic>;
        }
        return null;
      }
    } catch (_) {
      return null;
    }
  }

  // Kirim indikator mengetik
  static Future<void> sendTyping(String token) async {
    try {
      await http.post(
        Uri.parse('$_base/chat/typing'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 5));
    } catch (_) {}
  }

  // Hapus pesan
  static Future<bool> deleteMessage(String token, int messageId) async {
    try {
      final response = await http.delete(
        Uri.parse('$_base/chat/messages/$messageId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 10));
      
      print('DELETE status: ${response.statusCode}');
      print('DELETE body: ${response.body}');
      
      return response.statusCode == 200;
    } catch (e) {
      print('DELETE error: $e');
      return false;
    }
  }

  // Jumlah pesan belum dibaca
  static Future<int> unreadCount(String token) async {
    try {
      final response = await http.get(
        Uri.parse('$_base/chat/unread-count'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 5));
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['count'] as int? ?? 0;
      }
      return 0;
    } catch (_) {
      return 0;
    }
  }

  // Beritahu server user sudah offline (keluar dari chat screen)
  // Dipanggil saat dispose ChatScreen
  static Future<void> setOffline(String token) async {
    try {
      await http.post(
        Uri.parse('$_base/chat/offline'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 5));
    } catch (_) {}
  }
}