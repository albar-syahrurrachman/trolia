import 'package:flutter/material.dart';
import '../models/alamat_model.dart';
import '../services/alamat_service.dart';
import '../services/storage_service.dart';

class AlamatProvider extends ChangeNotifier {
  final _service = AlamatService();
  final _storageService = StorageService();

  List<AlamatModel> _daftarAlamat = [];
  bool _isLoading = false;
  String? _errorMessage;

  // Getters
  List<AlamatModel> get daftarAlamat => _daftarAlamat;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  /// Fetch all addresses
  Future<bool> fetchAlamat() async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        _errorMessage = 'Token tidak ditemukan';
        _isLoading = false;
        notifyListeners();
        return false;
      }

      final response = await _service.getAlamatList(token);
      final statusCode = response['statusCode'] as int?;

      // DEBUG: Log raw response
      print('=== DEBUG: Raw API Response ===');
      print('Status Code: $statusCode');
      print('Full Response: $response');
      print('Data: ${response['data']}');
      print('===============================');

      if (statusCode == 200) {
        final data = response['data'];
        if (data is List) {
          _daftarAlamat = data
              .map((item) => AlamatModel.fromJson(item as Map<String, dynamic>))
              .toList();
          
          // DEBUG: Log parsed addresses
          print('=== DEBUG: Parsed Addresses ===');
          for (var i = 0; i < _daftarAlamat.length; i++) {
            final alamat = _daftarAlamat[i];
            print('Address $i: label=${alamat.label}, isUtama=${alamat.isUtama}, namaPenerima=${alamat.namaPenerima}');
          }
          print('===============================');
          
          _errorMessage = null;
          _isLoading = false;
          notifyListeners();
          return true;
        }
      }

      _errorMessage = response['message']?.toString() ?? 'Gagal mengambil data alamat';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _errorMessage = 'Terjadi kesalahan: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  /// Add new address
  Future<bool> tambahAlamat({
    required String label,
    required String namaPenerima,
    required String nomorWhatsapp,
    required String alamatLengkap,
    required bool isUtama,
    double? latitude,
    double? longitude,
  }) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        _errorMessage = 'Token tidak ditemukan';
        _isLoading = false;
        notifyListeners();
        return false;
      }

      final response = await _service.tambahAlamat(
        token,
        label: label,
        namaPenerima: namaPenerima,
        nomorWhatsapp: nomorWhatsapp,
        alamatLengkap: alamatLengkap,
        isUtama: isUtama,
        latitude: latitude,
        longitude: longitude,
      );

      final statusCode = response['statusCode'] as int?;
      if (statusCode == 201 || statusCode == 200) {
        await fetchAlamat(); // Refresh the list
        return true;
      }

      _errorMessage = response['message']?.toString() ?? 'Gagal menambah alamat';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _errorMessage = 'Terjadi kesalahan: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  /// Update address
  Future<bool> updateAlamat(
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
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        _errorMessage = 'Token tidak ditemukan';
        _isLoading = false;
        notifyListeners();
        return false;
      }

      final response = await _service.updateAlamat(
        token,
        id,
        label: label,
        namaPenerima: namaPenerima,
        nomorWhatsapp: nomorWhatsapp,
        alamatLengkap: alamatLengkap,
        isUtama: isUtama,
        latitude: latitude,
        longitude: longitude,
      );

      final statusCode = response['statusCode'] as int?;
      if (statusCode == 200) {
        await fetchAlamat(); // Refresh the list
        return true;
      }

      _errorMessage = response['message']?.toString() ?? 'Gagal mengupdate alamat';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _errorMessage = 'Terjadi kesalahan: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  /// Delete address
  Future<bool> hapusAlamat(int id) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        _errorMessage = 'Token tidak ditemukan';
        _isLoading = false;
        notifyListeners();
        return false;
      }

      final response = await _service.hapusAlamat(token, id);
      final statusCode = response['statusCode'] as int?;

      if (statusCode == 200) {
        _daftarAlamat.removeWhere((alamat) => alamat.id == id);
        _errorMessage = null;
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _errorMessage = response['message']?.toString() ?? 'Gagal menghapus alamat';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _errorMessage = 'Terjadi kesalahan: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  /// Set address as primary/main
  Future<bool> setAlamatUtama(int id) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        _errorMessage = 'Token tidak ditemukan';
        _isLoading = false;
        notifyListeners();
        return false;
      }

      final response = await _service.setAlamatUtama(token, id);
      final statusCode = response['statusCode'] as int?;

      if (statusCode == 200) {
        await fetchAlamat(); // Refresh the list
        return true;
      }

      _errorMessage = response['message']?.toString() ?? 'Gagal set alamat utama';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _errorMessage = 'Terjadi kesalahan: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }
}
