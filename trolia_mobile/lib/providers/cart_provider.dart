import 'package:flutter/material.dart';
import '../models/barang_model.dart';
import '../services/keranjang_service.dart';
import '../services/storage_service.dart';

class CartItem {
  final int? keranjangId; // id dari backend (null kalau belum sync)
  final BarangModel barang;
  int qty;

  CartItem({this.keranjangId, required this.barang, this.qty = 1});

  double get subtotal => barang.harga * qty;

  Map<String, dynamic> toJson() => {
        'keranjang_id': keranjangId,
        'barang': barang.toJson(),
        'qty': qty,
      };
}

class CartProvider extends ChangeNotifier {
  final Map<String, List<CartItem>> _cartPerUser = {};
  String _currentUserId = '';
  String _currentToken = '';
  bool _isSyncing = false;

  List<CartItem> get items =>
      List.unmodifiable(_cartPerUser[_currentUserId] ?? []);

  int get totalItems => items.length;

  double get totalHarga => items.fold(0, (sum, item) => sum + item.subtotal);

  bool get isEmpty => items.isEmpty;
  bool get isSyncing => _isSyncing;

  // ── Set user & load dari backend ─────────────────────────────────────────
  Future<void> setUser(String userId) async {
    if (_currentUserId == userId && _cartPerUser.containsKey(userId)) return;
    _currentUserId = userId;
    _currentToken = await StorageService().getToken() ?? '';
    await _loadFromBackend();
    notifyListeners();
  }

  void clearUser() {
    _currentUserId = '';
    _currentToken = '';
    notifyListeners();
  }

  // ── Load dari backend ─────────────────────────────────────────────────────
  Future<void> _loadFromBackend() async {
    if (_currentToken.isEmpty || _currentUserId.isEmpty) return;
    try {
      _isSyncing = true;
      notifyListeners();

      final data = await KeranjangService.getKeranjang(_currentToken);
      final items = data.map((e) {
        final barangData = e['barang'] as Map<String, dynamic>;
        return CartItem(
          keranjangId: e['id'] as int?,
          barang: BarangModel.fromJson(barangData),
          qty: e['qty'] as int? ?? 1,
        );
      }).toList();

      _cartPerUser[_currentUserId] = items;
    } catch (_) {
      _cartPerUser.putIfAbsent(_currentUserId, () => []);
    } finally {
      _isSyncing = false;
      notifyListeners();
    }
  }

  /// Refresh keranjang dari backend (panggil saat kembali ke halaman keranjang)
  Future<void> refresh() => _loadFromBackend();

  List<CartItem> _currentCart() {
    if (_currentUserId.isEmpty) return [];
    return _cartPerUser.putIfAbsent(_currentUserId, () => []);
  }

  // ── Tambah ────────────────────────────────────────────────────────────────
  Future<void> tambah(BarangModel barang, {int qty = 1}) async {
    final cart = _currentCart();
    final idx = cart.indexWhere((e) => e.barang.id == barang.id);

    if (idx >= 0) {
      // Update qty lokal dulu (instant feedback)
      final newQty = cart[idx].qty + qty;
      cart[idx] = CartItem(
        keranjangId: cart[idx].keranjangId,
        barang: barang,
        qty: newQty,
      );
      notifyListeners();

      // Sync ke backend
      if (_currentToken.isNotEmpty) {
        if (cart[idx].keranjangId != null) {
          await KeranjangService.updateQty(
              _currentToken, cart[idx].keranjangId!, newQty);
        } else {
          await _syncTambah(barang, newQty, idx);
        }
      }
    } else {
      // Tambah baru lokal dulu
      cart.add(CartItem(barang: barang, qty: qty));
      notifyListeners();

      // Sync ke backend
      if (_currentToken.isNotEmpty) {
        await _syncTambah(barang, qty, cart.length - 1);
      }
    }
  }

  Future<void> _syncTambah(BarangModel barang, int qty, int idx) async {
    final result = await KeranjangService.tambah(
        _currentToken, barang.id, qty);
    if (result) {
      // Reload untuk dapat keranjangId dari backend
      await _loadFromBackend();
    }
  }

  // ── Kurangi ───────────────────────────────────────────────────────────────
  Future<void> kurangi(int barangId) async {
    final cart = _currentCart();
    final idx = cart.indexWhere((e) => e.barang.id == barangId);
    if (idx < 0) return;

    if (cart[idx].qty > 1) {
      final newQty = cart[idx].qty - 1;
      final keranjangId = cart[idx].keranjangId;
      cart[idx] = CartItem(
        keranjangId: keranjangId,
        barang: cart[idx].barang,
        qty: newQty,
      );
      notifyListeners();

      if (_currentToken.isNotEmpty && keranjangId != null) {
        await KeranjangService.updateQty(_currentToken, keranjangId, newQty);
      }
    } else {
      await hapus(barangId);
    }
  }

  // ── Set Qty langsung ──────────────────────────────────────────────────────
  Future<void> setQty(int barangId, int qty) async {
    if (qty <= 0) {
      await hapus(barangId);
      return;
    }
    final cart = _currentCart();
    final idx = cart.indexWhere((e) => e.barang.id == barangId);
    if (idx < 0) return;

    final keranjangId = cart[idx].keranjangId;
    cart[idx] = CartItem(
      keranjangId: keranjangId,
      barang: cart[idx].barang,
      qty: qty,
    );
    notifyListeners();

    if (_currentToken.isNotEmpty && keranjangId != null) {
      await KeranjangService.updateQty(_currentToken, keranjangId, qty);
    }
  }

  // ── Hapus 1 item ──────────────────────────────────────────────────────────
  Future<void> hapus(int barangId) async {
    final cart = _currentCart();
    final idx = cart.indexWhere((e) => e.barang.id == barangId);
    if (idx < 0) return;

    final keranjangId = cart[idx].keranjangId;
    cart.removeAt(idx);
    notifyListeners();

    if (_currentToken.isNotEmpty && keranjangId != null) {
      await KeranjangService.hapus(_currentToken, keranjangId);
    }
  }

  // ── Kosongkan semua ───────────────────────────────────────────────────────
  Future<void> kosongkan() async {
    _currentCart().clear();
    notifyListeners();

    if (_currentToken.isNotEmpty) {
      await KeranjangService.kosongkan(_currentToken);
    }
  }

  // ── Helpers ───────────────────────────────────────────────────────────────
  bool sudahDiKeranjang(int barangId) =>
      _currentCart().any((e) => e.barang.id == barangId);

  int getQty(int barangId) {
    final idx = _currentCart().indexWhere((e) => e.barang.id == barangId);
    return idx >= 0 ? _currentCart()[idx].qty : 0;
  }
}