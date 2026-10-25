import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import '../utils/member_tier.dart';

class StorageService {
  static const String _tokenKey         = 'token';
  static const String _userKey          = 'user';
  static const String _registerDraftKey = 'register_draft';

  // ── Token
  Future<void> saveToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
  }

  Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  Future<void> clearToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }

  // ── User
  Future<void> saveUser(Map user) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_userKey, jsonEncode(user));
  }

  Future<Map?> getUser() async {
    final prefs = await SharedPreferences.getInstance();
    final userJson = prefs.getString(_userKey);
    if (userJson != null) {
      return jsonDecode(userJson) as Map;
    }
    return null;
  }

  Future<String?> getUsername() async {
    final user = await getUser();
    if (user != null && user['name'] != null) {
      return user['name'] as String;
    }
    return null;
  }

  Future<String?> getEmail() async {
    final user = await getUser();
    if (user != null && user['email'] != null) {
      return user['email'] as String;
    }
    return null;
  }

  Future<String?> getRole() async {
    final user = await getUser();
    if (user != null && user['roles'] != null) {
      final roles = user['roles'] as List;
      if (roles.isNotEmpty) {
        return roles.first['name'] as String;
      }
    }
    return null;
  }

  Future<String> getMemberTier() async {
    final user = await getUser();
    if (user == null) return 'bronze';
    return normalizeMemberTier(user['member_tier'] ?? user['memberTier']);
  }

  Future<void> clearAll() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
  }

  // ── Register Draft
  Future<void> saveRegisterDraft({
    required String nama,
    required String whatsapp,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      _registerDraftKey,
      jsonEncode({
        'nama':     nama,
        'whatsapp': whatsapp,
      }),
    );
  }

  Future<Map<String, String>?> getRegisterDraft() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_registerDraftKey);
    if (raw == null) return null;
    final decoded = jsonDecode(raw) as Map<String, dynamic>;
    return {
      'nama':     decoded['nama']     as String,
      'whatsapp': decoded['whatsapp'] as String,
    };
  }

  Future<void> clearRegisterDraft() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_registerDraftKey);
  }
}
