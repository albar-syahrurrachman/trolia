import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';
import '../models/alamat_model.dart';

class AlamatService {
  /// Get list of addresses for the user
  Future<Map> getAlamatList(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/alamat'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );
      
      final decoded = jsonDecode(response.body);
      if (decoded is Map) {
        decoded['statusCode'] = response.statusCode;
        return decoded;
      }
      return {'statusCode': response.statusCode, 'body': decoded};
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  /// Add new address
  Future<Map> tambahAlamat(
    String token, {
    required String label,
    required String namaPenerima,
    required String nomorWhatsapp,
    required String alamatLengkap,
    required bool isUtama,
    double? latitude,
    double? longitude,
  }) async {
    try {
      final body = {
        'label': label,
        'nama_penerima': namaPenerima,
        'nomor_whatsapp': nomorWhatsapp,
        'alamat_lengkap': alamatLengkap,
        'is_utama': isUtama ? 1 : 0,
        if (latitude != null) 'latitude': latitude,
        if (longitude != null) 'longitude': longitude,
      };

      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/alamat'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode(body),
      );
      final decoded = jsonDecode(response.body);
      if (decoded is Map) {
        decoded['statusCode'] = response.statusCode;
        return decoded;
      }
      return {'statusCode': response.statusCode, 'body': decoded};
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  /// Update existing address
  Future<Map> updateAlamat(
    String token,
    int id, {
    required String label,
    required String namaPenerima,
    required String nomorWhatsapp,
    required String alamatLengkap,
    required bool isUtama,
    double? latitude,
    double? longitude,
  }) async {
    try {
      final body = {
        'label': label,
        'nama_penerima': namaPenerima,
        'nomor_whatsapp': nomorWhatsapp,
        'alamat_lengkap': alamatLengkap,
        'is_utama': isUtama ? 1 : 0,
        if (latitude != null) 'latitude': latitude,
        if (longitude != null) 'longitude': longitude,
      };

      final response = await http.put(
        Uri.parse('${Constants.baseUrl}/alamat/$id'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode(body),
      );
      final decoded = jsonDecode(response.body);
      if (decoded is Map) {
        decoded['statusCode'] = response.statusCode;
        return decoded;
      }
      return {'statusCode': response.statusCode, 'body': decoded};
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  /// Delete address
  Future<Map> hapusAlamat(String token, int id) async {
    try {
      final response = await http.delete(
        Uri.parse('${Constants.baseUrl}/alamat/$id'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );
      final decoded = jsonDecode(response.body);
      if (decoded is Map) {
        decoded['statusCode'] = response.statusCode;
        return decoded;
      }
      return {'statusCode': response.statusCode, 'body': decoded};
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  /// Set address as main/primary
  Future<Map> setAlamatUtama(String token, int id) async {
    try {
      final response = await http.patch(
        Uri.parse('${Constants.baseUrl}/alamat/$id/set-utama'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );
      final decoded = jsonDecode(response.body);
      if (decoded is Map) {
        decoded['statusCode'] = response.statusCode;
        return decoded;
      }
      return {'statusCode': response.statusCode, 'body': decoded};
    } catch (e) {
      return {'error': e.toString()};
    }
  }
}
