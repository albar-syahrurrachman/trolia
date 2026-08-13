import 'dart:convert';
import 'package:http/http.dart' as http;
import '../utils/constants.dart';

class KeranjangService {
  static const String _base = '${Constants.baseUrl}/keranjang';

  /// Ambil semua item keranjang dari server
  static Future<List<dynamic>> getKeranjang(String token) async {
    try {
      final response = await http.get(
        Uri.parse(_base),
        headers: _headers(token),
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body) as List<dynamic>;
      }
      return [];
    } catch (_) {
      return [];
    }
  }

  /// Tambah/update item — kalau barang_id sudah ada, qty di-overwrite
  static Future<bool> tambah(String token, int barangId, int qty) async {
    try {
      final response = await http.post(
        Uri.parse(_base),
        headers: _headers(token),
        body: jsonEncode({'barang_id': barangId, 'qty': qty}),
      );
      return response.statusCode == 201 || response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  /// Update qty item tertentu berdasarkan keranjang id
  static Future<bool> updateQty(String token, int keranjangId, int qty) async {
    try {
      final response = await http.put(
        Uri.parse('$_base/$keranjangId'),
        headers: _headers(token),
        body: jsonEncode({'qty': qty}),
      );
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  /// Hapus 1 item dari keranjang
  static Future<bool> hapus(String token, int keranjangId) async {
    try {
      final response = await http.delete(
        Uri.parse('$_base/$keranjangId'),
        headers: _headers(token),
      );
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  /// Kosongkan seluruh keranjang user
  static Future<bool> kosongkan(String token) async {
    try {
      final response = await http.delete(
        Uri.parse('$_base/clear'),
        headers: _headers(token),
      );
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  static Map<String, String> _headers(String token) => {
        'Content-Type': 'application/json',
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      };
}