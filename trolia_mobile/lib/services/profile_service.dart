import 'package:http/http.dart' as http;
import 'dart:convert';
import 'dart:io';
import '../utils/constants.dart';

class ProfileService {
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
        final request = http.MultipartRequest('POST', Uri.parse('${Constants.baseUrl}/profile'));
        request.headers.addAll({'Authorization': 'Bearer $token'});
        request.fields['_method'] = 'PUT';
        if (name != null) request.fields['name'] = name;
        if (tanggalLahir != null) request.fields['tanggal_lahir'] = tanggalLahir;
        if (jenisKelamin != null) request.fields['jenis_kelamin'] = jenisKelamin;
        if (statusPernikahan != null) request.fields['status_pernikahan'] = statusPernikahan;
        if (namaToko != null) request.fields['nama_toko'] = namaToko;
        if (lokasiMitra != null) request.fields['lokasi_mitra'] = lokasiMitra;
        if (fotoKtp != null) {
          request.files.add(await http.MultipartFile.fromPath('foto_ktp', fotoKtp.path));
        }
        if (fotoToko != null) {
          request.files.add(await http.MultipartFile.fromPath('foto_toko', fotoToko.path));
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
      if (tanggalLahir != null) body['tanggal_lahir'] = tanggalLahir;
      if (jenisKelamin != null) body['jenis_kelamin'] = jenisKelamin;
      if (statusPernikahan != null) body['status_pernikahan'] = statusPernikahan;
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

  // ── POST /api/profile/email
  Future<Map> updateEmail(String token, String email) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/profile/email'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({'email': email}),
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
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/email/verification-notification'),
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

  // ── POST /api/profile/foto (Upload profile photo)
  Future<Map> uploadFotoProfil(String token, File imageFile) async {
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('${Constants.baseUrl}/profile/foto'),
      );
      
      request.headers.addAll({
        'Authorization': 'Bearer $token',
      });
      
      request.files.add(
        await http.MultipartFile.fromPath(
          'foto',
          imageFile.path,
        ),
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