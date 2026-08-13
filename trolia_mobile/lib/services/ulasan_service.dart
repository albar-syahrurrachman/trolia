import 'dart:convert';
import 'package:http/http.dart' as http;
import '../utils/constants.dart';

class UlasanService {
  /// Ambil daftar barang dalam sebuah pesanan yang bisa diulas,
  /// beserta status apakah masing-masing sudah diulas atau belum.
  static Future<Map<String, dynamic>> getItemsForReview(
      String token, int pesananId) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/pesanan/$pesananId/items-for-review'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 15));

      final decoded = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'items': decoded['items'] as List<dynamic>? ?? [],
        };
      }

      return {
        'success': false,
        'message': decoded['message']?.toString() ?? 'Gagal memuat data ulasan',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Terjadi kesalahan: $e',
      };
    }
  }

  /// Kirim ulasan (rating + komentar) untuk sebuah barang dalam pesanan tertentu.
  static Future<Map<String, dynamic>> submitUlasan(
    String token, {
    required int pesananId,
    required int barangId,
    required int rating,
    String? komentar,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/ulasan'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'pesanan_id': pesananId,
          'barang_id': barangId,
          'rating': rating,
          'komentar': komentar,
        }),
      ).timeout(const Duration(seconds: 15));

      final decoded = jsonDecode(response.body);

      if (response.statusCode == 201) {
        return {'success': true, 'message': decoded['message']?.toString() ?? 'Ulasan berhasil dikirim'};
      }

      return {
        'success': false,
        'message': decoded['message']?.toString() ?? 'Gagal mengirim ulasan',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Terjadi kesalahan: $e',
      };
    }
  }
}
