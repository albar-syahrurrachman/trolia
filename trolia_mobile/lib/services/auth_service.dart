import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class AuthService {
  Future<Map> register(
    String nama,
    String whatsapp,
    String email,
    String password,
    String role,
  ) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/register'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'nama': nama,
          'whatsapp': whatsapp,
          'email': email,
          'password': password,
          'role': role,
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

  Future<Map> login(String email, String password) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/login'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'email': email,
          'password': password,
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

  Future<Map> logout(String token) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/logout'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  Future<Map> logoutAll(String token) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/logout-all'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  Future<Map> createSsoTicket(String token) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/sso/create-ticket'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }

  Future<Map> loginViaSso(String ticket) async {
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/sso/exchange'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({'ticket': ticket}),
      );
      return jsonDecode(response.body);
    } catch (e) {
      return {'error': e.toString()};
    }
  }
}