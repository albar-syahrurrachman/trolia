import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import '../utils/constants.dart';

class PesananService {
  /// Get all pesanan for current user
  /// Returns a list with the API response
  static Future<List> getPesanans(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/pesanan'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        return [];
      }
    } catch (e) {
      return [];
    }
  }

  static Future<Map<String, dynamic>> cekVoucher(
    String token, {
    required String kode,
    required String metodePengiriman,
    required double subtotalProduk,
    required double ongkir,
    required List items,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/cek-voucher'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'kode': kode,
          'metode_pengiriman': metodePengiriman,
          'subtotal_produk': subtotalProduk,
          'ongkir': ongkir,
          'items': items,
        }),
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body) as Map<String, dynamic>;
      }

      final body = jsonDecode(response.body);
      return {
        'success': false,
        'message': body['message']?.toString() ?? 'Gagal memeriksa voucher',
      };
    } catch (e) {
      return {'success': false, 'message': 'Error: $e'};
    }
  }

  /// Create a new pesanan
  /// Returns a Map with the API response
  static Future<Map> createPesanan(
    String token,
    String alamat,
    String catatan,
    List items, {
    double ongkir = 0,
    double? latitude,
    double? longitude,
    String metodePengiriman = 'delivery',
    String? kodeVoucher,
    String? metodePembayaran,
  }) async {
    try {
      final normalizedMetodePembayaran = metodePembayaran?.trim().toLowerCase();
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/pesanan'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
        body: jsonEncode(
          {
            'alamat_pengiriman': alamat,
            'catatan': catatan,
            'ongkir': ongkir,
            'metode_pengiriman': metodePengiriman,
            'metode': normalizedMetodePembayaran == 'cash' ? 'cash' : null,
            'metode_pembayaran': normalizedMetodePembayaran == 'cash'
                ? 'cash'
                : null,
            'latitude': latitude,
            'longitude': longitude,
            'items': items,
            if (kodeVoucher != null && kodeVoucher.isNotEmpty)
              'kode_voucher': kodeVoucher,
          }..removeWhere((key, value) => value == null),
        ),
      );

      if (response.statusCode == 201 || response.statusCode == 200) {
        final responseData = jsonDecode(response.body);
        if (responseData is Map) {
          return Map<String, dynamic>.from(responseData);
        }

        return {
          'success': false,
          'message': 'Respons pembuatan pesanan dari server tidak valid.',
          'statusCode': response.statusCode,
        };
      }

      final responseData = jsonDecode(response.body);
      if (responseData is Map) {
        final errorData = Map<String, dynamic>.from(responseData);
        final serverMessage = errorData['message']?.toString().trim();

        return {
          ...errorData,
          'success': false,
          'message': serverMessage != null && serverMessage.isNotEmpty
              ? serverMessage
              : 'Gagal membuat pesanan (kode ${response.statusCode}).',
          'statusCode': response.statusCode,
        };
      }

      return {
        'success': false,
        'message': 'Gagal membuat pesanan (kode ${response.statusCode}).',
        'statusCode': response.statusCode,
      };
    } catch (e) {
      return {'success': false, 'message': 'Error: $e'};
    }
  }

  /// Get detail pesanan by id
  /// Returns a Map with the API response
  static Future<Map<String, dynamic>> getPesananDetail(
    String token,
    int pesananId,
  ) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/pesanan/$pesananId'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );

    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      throw Exception('Gagal mengambil detail pesanan: ${response.statusCode}');
    }
  }

  static Future<Map<String, dynamic>> cancelPesanan(
    String token,
    int pesananId,
    String alasan,
  ) async {
    final response = await http.put(
      Uri.parse('${Constants.baseUrl}/pesanan/$pesananId/batalkan'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: json.encode({'alasan': alasan}),
    );

    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      final body = json.decode(response.body);
      throw Exception(
        body['message'] ?? 'Gagal membatalkan pesanan: ${response.statusCode}',
      );
    }
  }

  static Future<List<dynamic>> getKurirPengiriman(String token) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/kurir-pengiriman'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as List<dynamic>;
    } else {
      throw Exception(
        'Gagal mengambil data pengiriman: ${response.statusCode}',
      );
    }
  }

  static Future<Map<String, dynamic>> getPengirimanDetail(
    String token,
    int pengirimanId,
  ) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/kurir-pengiriman/$pengirimanId'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      throw Exception(
        'Gagal mengambil detail pengiriman: ${response.statusCode}',
      );
    }
  }

  static Future<Map<String, dynamic>> getPengirimanByPesananId(
    String token,
    int pesananId,
  ) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/kurir-pengiriman/pesanan/$pesananId'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      throw Exception('Gagal mengambil pengiriman: ${response.statusCode}');
    }
  }

  static Future<Map<String, dynamic>> updateStatusPengiriman(
    String token,
    int pengirimanId,
    String status, {
    String? catatan,
    File? fotoBukti,
  }) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${Constants.baseUrl}/kurir-pengiriman/$pengirimanId'),
    );

    request.headers.addAll({
      'Authorization': 'Bearer $token',
      'Accept': 'application/json',
    });

    request.fields['_method'] = 'PUT';
    request.fields['status'] = status;
    if (catatan != null) {
      request.fields['catatan'] = catatan;
    }

    if (fotoBukti != null) {
      request.files.add(
        await http.MultipartFile.fromPath('foto_bukti', fotoBukti.path),
      );
    }

    final streamedResponse = await request.send();
    final response = await http.Response.fromStream(streamedResponse);

    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      throw Exception('Gagal update status: ${response.statusCode}');
    }
  }

  static Future<Map<String, dynamic>> respondPengiriman(
    String token,
    int pengirimanId,
    String status,
  ) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/kurir-pengiriman/$pengirimanId/respond'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: json.encode({'status': status}),
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      final body = json.decode(response.body);
      throw Exception(
        body['message'] ?? 'Gagal merespon tugas: ${response.statusCode}',
      );
    }
  }

  static Future<Map<String, dynamic>> getTracking(
    String token,
    int pesananId,
  ) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/pesanan/$pesananId/tracking'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      throw Exception('Gagal mengambil tracking: ${response.statusCode}');
    }
  }

  /// Ambil daftar rekening tujuan aktif (untuk metode Transfer Manual)
  static Future<List<dynamic>> getRekeningTujuan(String token) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/rekening-tujuan'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as List<dynamic>;
    } else {
      throw Exception(
        'Gagal mengambil rekening tujuan: ${response.statusCode}',
      );
    }
  }

  /// Submit pembayaran COD (tanpa bukti transfer)
  static Future<Map<String, dynamic>> submitPembayaranCod(
    String token,
    int pesananId,
    double jumlah,
  ) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/pembayaran'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: json.encode({
        'pesanan_id': pesananId,
        'metode': 'cod',
        'jumlah': jumlah,
      }),
    );
    if (response.statusCode == 200 || response.statusCode == 201) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      final body = json.decode(response.body);
      throw Exception(
        body['message'] ?? 'Gagal konfirmasi COD: ${response.statusCode}',
      );
    }
  }

  /// Submit pembayaran Cash Tunai Langsung (dengan upload bukti nota)
  static Future<Map<String, dynamic>> submitPembayaranCash(
    String token,
    int pesananId,
    double jumlah,
    File buktiPembayaran,
  ) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${Constants.baseUrl}/pembayaran'),
    );

    request.headers.addAll({
      'Authorization': 'Bearer $token',
      'Accept': 'application/json',
    });

    request.fields['pesanan_id'] = pesananId.toString();
    request.fields['metode'] = 'cash';
    request.fields['metode_pembayaran'] = 'cash';
    request.fields['jumlah'] = jumlah.toString();

    request.files.add(
      await http.MultipartFile.fromPath('bukti_transfer', buktiPembayaran.path),
    );

    final streamedResponse = await request.send();
    final response = await http.Response.fromStream(streamedResponse);

    if (response.statusCode == 200 || response.statusCode == 201) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      final body = json.decode(response.body);
      throw Exception(
        body['message'] ??
            'Gagal upload bukti pembayaran cash: ${response.statusCode}',
      );
    }
  }

  /// Submit pembayaran Transfer Manual (dengan upload bukti transfer)
  static Future<Map<String, dynamic>> submitPembayaranTransfer(
    String token,
    int pesananId,
    double jumlah,
    File buktiTransfer,
  ) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${Constants.baseUrl}/pembayaran'),
    );

    request.headers.addAll({
      'Authorization': 'Bearer $token',
      'Accept': 'application/json',
    });

    request.fields['pesanan_id'] = pesananId.toString();
    request.fields['metode'] = 'transfer';
    request.fields['jumlah'] = jumlah.toString();

    request.files.add(
      await http.MultipartFile.fromPath('bukti_transfer', buktiTransfer.path),
    );

    final streamedResponse = await request.send();
    final response = await http.Response.fromStream(streamedResponse);

    if (response.statusCode == 200 || response.statusCode == 201) {
      return json.decode(response.body) as Map<String, dynamic>;
    } else {
      final body = json.decode(response.body);
      throw Exception(
        body['message'] ??
            'Gagal upload bukti transfer: ${response.statusCode}',
      );
    }
  }
}
