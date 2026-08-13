import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class NotifikasiPromoService {
  static Future<List<dynamic>> getNotifikasiPromo(String token) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/notifikasi-promo'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as List<dynamic>;
    } else {
      throw Exception('Gagal mengambil notifikasi promo: ${response.statusCode}');
    }
  }

  static Future<void> markAsRead(String token, int id) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/notifikasi-promo/$id/read'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );
    if (response.statusCode != 200) {
      throw Exception('Gagal menandai promo sebagai dibaca: ${response.statusCode}');
    }
  }

  static Future<void> markAllAsRead(String token) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/notifikasi-promo/read-all'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );
    if (response.statusCode != 200) {
      throw Exception('Gagal menandai semua promo: ${response.statusCode}');
    }
  }
}