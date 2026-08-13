import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class BarangService {
  /// Get all barang from API
  static Future<List> getBarangs(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/barang'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body) as List;
      } else {
        return [];
      }
    } catch (e) {
      return [];
    }
  }

  /// Get detail barang by id (dengan token, return data lengkap)
  static Future<Map> getBarangDetail(String token, int id) async {
    try {
      final url = '${Constants.baseUrl}/barang/$id';
      print('DEBUG getBarangDetail URL: $url');
      print('DEBUG token: $token');
      
      final response = await http.get(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );

      print('DEBUG statusCode: ${response.statusCode}');
      print('DEBUG body: ${response.body}');

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        return {
          'success': false,
          'message': 'Failed to load barang detail',
          'statusCode': response.statusCode,
        };
      }
    } catch (e) {
      print('DEBUG error: $e');
      return {
        'success': false,
        'message': 'Error: $e',
      };
    }
  }

  /// Get detail barang by id (tanpa token, untuk deep link)
  static Future<Map?> getBarangDetailPublic(int id) async {
    try {
      final response = await http.get(
        Uri.parse('https://trolia.coglinetech.com/api/produk/$id'),
        headers: {'Content-Type': 'application/json'},
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  /// Ambil daftar barang yang sedang diskon/promo
  static Future<List<dynamic>> getBarangPromo(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/barang-promo'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return json.decode(response.body) as List<dynamic>;
      } else {
        throw Exception('Gagal mengambil barang promo: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Gagal mengambil barang promo: $e');
    }
  }
}