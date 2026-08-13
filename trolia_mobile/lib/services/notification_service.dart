import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class NotificationService {
  static Future<List<dynamic>> getNotifications(String token) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/notifications'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as List<dynamic>;
    } else {
      throw Exception('Gagal mengambil notifikasi: ${response.statusCode}');
    }
  }

  static Future<void> markAsRead(String token, int notificationId) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/notifications/$notificationId/read'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );
    if (response.statusCode != 200) {
      throw Exception('Gagal menandai notifikasi: ${response.statusCode}');
    }
  }

  static Future<void> markAllAsRead(String token) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/notifications/read-all'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );
    if (response.statusCode != 200) {
      throw Exception('Gagal menandai semua notifikasi: ${response.statusCode}');
    }
  }
}
