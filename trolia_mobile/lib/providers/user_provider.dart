import 'package:flutter/material.dart';
import '../services/storage_service.dart';
import '../utils/member_tier.dart';

class UserProvider extends ChangeNotifier {
  final StorageService _storageService = StorageService();

  Map<String, dynamic>? _user;
  String? _token;

  Map<String, dynamic>? get user => _user;
  String? get userName => _user?['name']?.toString();
  String? get email => _user?['email']?.toString();
  String? get role {
    final directRole = _user?['role'];
    if (directRole is String) return directRole;

    final roles = _user?['roles'];
    if (roles is List && roles.isNotEmpty) {
      final firstRole = roles.first;
      if (firstRole is String) return firstRole;
      if (firstRole is Map) return firstRole['name']?.toString();
    }
    return null;
  }
  String get memberTier => normalizeMemberTier(
        _user?['member_tier'] ?? _user?['memberTier'],
      );
  String? get token => _token;

  Future<void> loadFromStorage() async {
    final storedUser = await _storageService.getUser();
    final storedToken = await _storageService.getToken();

    _user = storedUser == null
        ? null
        : Map<String, dynamic>.from(storedUser);
    _token = storedToken;
    notifyListeners();
  }

  Future<void> setUser(
    Map<String, dynamic> newUserData, {
    bool merge = true,
  }) async {
    _user = merge
        ? {...?_user, ...newUserData}
        : {...newUserData};
    _token = await _storageService.getToken();
    await _storageService.saveUser(_user!);
    notifyListeners();
  }

  Future<void> clearUser() async {
    _user = null;
    _token = null;
    await _storageService.clearAll();
    notifyListeners();
  }
}