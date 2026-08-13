import 'dart:convert';
import 'package:http/http.dart' as http;
import '../utils/constants.dart';

class FavoritService {
  // Cek apakah barang sudah difavoritkan
  static Future<bool> checkFavorit(String token, int barangId) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/favorit/check/$barangId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['is_favorit'] == true;
      }
      return false;
    } catch (_) {
      return false;
    }
  }

  // Toggle favorit (tambah / hapus)
  static Future<Map<String, dynamic>> toggleFavorit(
      String token, int barangId) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/favorit/toggle/$barangId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ).timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        return jsonDecode(response.body) as Map<String, dynamic>;
      }
      return {
        'is_favorit': false,
        'message': 'Gagal (${response.statusCode})',
      };
    } catch (e) {
      return {'is_favorit': false, 'message': 'Error: $e'};
    }
  }

  // Ambil semua favorit milik user
  static Future<List<dynamic>> getFavorit(String token) async {
    try {
      print('DEBUG FAVORIT - Token: $token');
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/favorit'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 10));
      print('DEBUG FAVORIT - Status Code: ${response.statusCode}');
      print('DEBUG FAVORIT - Response Body: ${response.body}');

      if (response.statusCode == 200) {
        return jsonDecode(response.body) as List<dynamic>;
      }
      return [];
    } catch (e) {
      print('DEBUG FAVORIT - Error: $e');
      return [];
    }
  }
}