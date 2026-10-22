import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'dart:io';
import '../utils/constants.dart';

class ProfileService {
  Future<Map<String, dynamic>> deleteAccount(
    String token, {
    required String password,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/delete-account'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'password': password}),
      );

      final decoded = jsonDecode(response.body);
      final data = decoded is Map ? decoded : <String, dynamic>{};
      return {
        'statusCode': response.statusCode,
        'success': response.statusCode == 200,
        'message': data['message'] ?? 'Terjadi kesalahan.',
      };
    } catch (e) {
      return {
        'statusCode': 500,
        'success': false,
        'message': 'Gagal terhubung ke server.',
      };
    }
  }

  // ── GET /api/profile
  Future<Map> getProfile(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/profile'),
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

  // ── PUT /api/profile
  Future<Map> updateProfile(
    String token, {
    String? name,
    String? whatsapp,
    String? tanggalLahir,
    String? jenisKelamin,
    String? statusPernikahan,
    String? namaToko,
    String? lokasiMitra,
    File? fotoKtp,
    File? fotoToko,
  }) async {
    try {
      // If there are files to upload, use multipart form with _method=PUT
      if (fotoKtp != null || fotoToko != null) {
        final request = http.MultipartRequest(
          'POST',
          Uri.parse('${Constants.baseUrl}/profile'),
        );
        request.headers.addAll({'Authorization': 'Bearer $token'});
        request.fields['_method'] = 'PUT';
        if (name != null) request.fields['name'] = name;
        if (whatsapp != null) request.fields['whatsapp'] = whatsapp;
        if (tanggalLahir != null)
          request.fields['tanggal_lahir'] = tanggalLahir;
        if (jenisKelamin != null)
          request.fields['jenis_kelamin'] = jenisKelamin;
        if (statusPernikahan != null)
          request.fields['status_pernikahan'] = statusPernikahan;
        if (namaToko != null) request.fields['nama_toko'] = namaToko;
        if (lokasiMitra != null) request.fields['lokasi_mitra'] = lokasiMitra;
        if (fotoKtp != null) {
          request.files.add(
            await http.MultipartFile.fromPath('foto_ktp', fotoKtp.path),
          );
        }
        if (fotoToko != null) {
          request.files.add(
            await http.MultipartFile.fromPath('foto_toko', fotoToko.path),
          );
        }

        final streamedResponse = await request.send();
        final response = await http.Response.fromStream(streamedResponse);
        final decoded = jsonDecode(response.body);
        if (decoded is Map) {
          decoded['statusCode'] = response.statusCode;
          return decoded;
        }
        return {'statusCode': response.statusCode, 'body': decoded};
      }

      final body = <String, dynamic>{};
      if (name != null) body['name'] = name;
      if (whatsapp != null) body['whatsapp'] = whatsapp;
      if (tanggalLahir != null) body['tanggal_lahir'] = tanggalLahir;
      if (jenisKelamin != null) body['jenis_kelamin'] = jenisKelamin;
      if (statusPernikahan != null)
        body['status_pernikahan'] = statusPernikahan;
      if (namaToko != null) body['nama_toko'] = namaToko;
      if (lokasiMitra != null) body['lokasi_mitra'] = lokasiMitra;

      final response = await http.put(
        Uri.parse('${Constants.baseUrl}/profile'),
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

  Future<Map> requestPhoneChange(
    String token,
    String currentPassword,
    String newPhone,
  ) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/phone/request'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'password': currentPassword, 'new_phone': newPhone}),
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

  Future<Map> confirmPhoneChange(
    String token,
    String newPhone,
    String otp,
  ) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/phone/confirm'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'new_phone': newPhone, 'otp': otp}),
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

  // ── POST /api/profile/email/request
  Future<Map> requestEmailChange(
    String token,
    String email,
    String password,
  ) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/email/request'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'email': email, 'password': password}),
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

  // ── POST /api/profile/email/confirm
  Future<Map> confirmEmailChange(String token, String email, String otp) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/email/confirm'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'email': email, 'otp': otp}),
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

  // ── POST /api/email/verification-notification
  Future<Map> sendEmailVerificationNotification(String token) async {
    final uri = Uri.parse(
      '${Constants.baseUrl}/email/verification-notification',
    );
    try {
      final response = await http.post(
        uri,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );

      _logEmailVerificationResponse(response.statusCode, response.body);

      dynamic decoded;
      try {
        decoded = jsonDecode(response.body);
      } on FormatException {
        final body = response.body.trim();
        return {
          'statusCode': response.statusCode,
          'responseBody': response.body,
          'message': body.isNotEmpty && !body.startsWith('<')
              ? 'HTTP ${response.statusCode}: $body'
              : 'HTTP ${response.statusCode}: Server mengembalikan respons non-JSON. Lihat log untuk response body lengkap.',
        };
      }

      if (decoded is Map) {
        decoded['statusCode'] = response.statusCode;
        decoded['responseBody'] = response.body;
        if (response.statusCode >= 400 &&
            (decoded['message'] == null ||
                decoded['message'].toString().trim().isEmpty)) {
          final errors = decoded['errors'];
          if (errors is Map && errors.isNotEmpty) {
            final firstError = errors.values.first;
            decoded['message'] = firstError is List && firstError.isNotEmpty
                ? firstError.first.toString()
                : firstError.toString();
          } else {
            decoded['message'] = 'Server tidak memberikan pesan error.';
          }
        }
        if (response.statusCode >= 400) {
          decoded['message'] =
              'HTTP ${response.statusCode}: ${decoded['message']}';
        }
        return decoded;
      }

      return {
        'statusCode': response.statusCode,
        'body': decoded,
        'responseBody': response.body,
        'message': response.statusCode >= 400
            ? 'HTTP ${response.statusCode}: Respons server bukan objek JSON.'
            : null,
      };
    } catch (e) {
      _logEmailVerificationFailure(uri.toString(), e);
      return {
        'error': e.toString(),
        'message':
            'Tidak dapat menghubungi server untuk mengirim email verifikasi: $e',
      };
    }
  }

  void _logEmailVerificationResponse(int statusCode, String responseBody) {
    if (!kDebugMode) return;

    debugPrint(
      '[ProfileService] Email verification response: '
      'POST ${Constants.baseUrl}/email/verification-notification '
      'status=$statusCode',
    );
    const chunkSize = 800;
    for (var start = 0; start < responseBody.length; start += chunkSize) {
      final end = (start + chunkSize).clamp(0, responseBody.length);
      debugPrint(
        '[ProfileService] response body: ${responseBody.substring(start, end)}',
      );
    }
    if (responseBody.isEmpty) {
      debugPrint('[ProfileService] response body: <empty>');
    }
  }

  void _logEmailVerificationFailure(String uri, Object error) {
    if (!kDebugMode) return;
    debugPrint(
      '[ProfileService] Email verification request failed: POST $uri; $error',
    );
  }

  // ── POST /api/profile/foto (Upload profile photo)
  Future<Map> uploadFotoProfil(String token, File imageFile) async {
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('${Constants.baseUrl}/profile/foto'),
      );

      request.headers.addAll({'Authorization': 'Bearer $token'});

      request.files.add(
        await http.MultipartFile.fromPath('foto', imageFile.path),
      );

      final streamedResponse = await request.send();
      final response = await http.Response.fromStream(streamedResponse);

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

  // ── POST /api/profile/change-password
  Future<Map> changePassword(
    String token, {
    required String oldPassword,
    required String newPassword,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/change-password'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({
          'old_password': oldPassword,
          'new_password': newPassword,
          'new_password_confirmation': newPassword,
        }),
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
