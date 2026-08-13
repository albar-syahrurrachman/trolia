import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class MitraService {
  // ─── BARANG ───────────────────────────────────────────────

  /// Ambil semua barang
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
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// Tambah barang baru
  static Future<Map<String, dynamic>> tambahBarang(
    String token, {
    required int kategoriBarangId,
    required String nama,
    String? deskripsi,
    required double harga,
    required String satuan,
    String? foto,
    bool isAktif = true,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/barang'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'kategori_barang_id': kategoriBarangId,
          'nama': nama,
          'deskripsi': deskripsi,
          'harga': harga,
          'satuan': satuan,
          'foto': foto,
          'is_aktif': isAktif,
        }),
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  /// Update barang
  static Future<Map<String, dynamic>> updateBarang(
    String token,
    int id, {
    required int kategoriBarangId,
    required String nama,
    String? deskripsi,
    required double harga,
    required String satuan,
    String? foto,
    bool isAktif = true,
  }) async {
    try {
      final response = await http.put(
        Uri.parse('${Constants.baseUrl}/barang/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'kategori_barang_id': kategoriBarangId,
          'nama': nama,
          'deskripsi': deskripsi,
          'harga': harga,
          'satuan': satuan,
          'foto': foto,
          'is_aktif': isAktif,
        }),
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  /// Hapus barang
  static Future<bool> hapusBarang(String token, int id) async {
    try {
      final response = await http.delete(
        Uri.parse('${Constants.baseUrl}/barang/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );
      return response.statusCode == 200;
    } catch (e) {
      return false;
    }
  }

  // ─── STOK ─────────────────────────────────────────────────

  /// Ambil semua stok
  static Future<List> getStokBarangs(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/stok-barang'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body) as List;
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// Tambah / update stok
  static Future<Map<String, dynamic>> tambahStok(
    String token, {
    required int barangId,
    required int jumlah,
    String? keterangan,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/stok-barang'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'barang_id': barangId,
          'jumlah': jumlah,
          'keterangan': keterangan,
        }),
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  // ─── PESANAN ──────────────────────────────────────────────

  /// Ambil semua pesanan (semua user — mitra lihat semua)
  static Future<List> getPesanans(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/pesanan'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
      );
      print('getPesanans status: ${response.statusCode}');
      print('getPesanans body: ${response.body}');
      if (response.statusCode == 200) {
        return jsonDecode(response.body) as List;
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// Update status pesanan
  static Future<Map<String, dynamic>> updateStatusPesanan(
    String token,
    int pesananId,
    String status, {
    String? alasan,
  }) async {
    try {
      final body = {'status': status};
      if (alasan != null) {
        body['alasan'] = alasan;
      }

      final response = await http.put(
        Uri.parse('${Constants.baseUrl}/pesanan/$pesananId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
        },
        body: jsonEncode(body),
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  // ─── KATEGORI ─────────────────────────────────────────────

  /// Ambil semua kategori barang
  static Future<List> getKategoriBarangs(String token) async {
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
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  /// Ambil list kurir
  static Future<List<dynamic>> getKurirs(String token) async {
    final response = await http.get(
      Uri.parse('${Constants.baseUrl}/users/kurir'),
      headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
    );
    if (response.statusCode == 200) {
      return json.decode(response.body) as List<dynamic>;
    }
    return [];
  }

  /// Assign kurir ke pesanan
  static Future<Map<String, dynamic>> assignKurir(
    String token,
    int pesananId,
    int kurirId,
  ) async {
    final response = await http.post(
      Uri.parse('${Constants.baseUrl}/kurir-pengiriman'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: json.encode({'pesanan_id': pesananId, 'kurir_id': kurirId}),
    );
    if (response.statusCode == 201) {
      return json.decode(response.body) as Map<String, dynamic>;
    }
    return {};
  }
}
