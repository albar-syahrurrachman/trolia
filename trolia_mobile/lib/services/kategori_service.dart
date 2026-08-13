import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class KategoriService {
  /// Get all kategori barang from API
  /// Returns a list with the API response
  static Future<List> getKategoris(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/kategori-barang'),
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

  /// Get detail kategori by id
  /// Returns a Map with the API response
  static Future<Map> getKategoriDetail(String token, int id) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/kategori-barang/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        return {
          'success': false,
          'message': 'Failed to load kategori detail',
          'statusCode': response.statusCode,
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Error: $e',
      };
    }
  }
}