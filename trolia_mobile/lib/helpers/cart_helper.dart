import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/barang_model.dart';
import '../providers/alamat_provider.dart';
import '../providers/cart_provider.dart';
import '../helpers/notification_helper.dart';
import '../screens/customer/keranjang_screen.dart';
import '../screens/customer/pilih_cara_belanja_sheet.dart';

// ─────────────────────────────────────────────────────────
// HELPER: cek apakah user sudah punya alamat utama
// ─────────────────────────────────────────────────────────
bool _hasAlamatUtama(BuildContext context) {
  final alamatProvider = Provider.of<AlamatProvider>(context, listen: false);
  final list = alamatProvider.daftarAlamat;
  if (list.isEmpty) return false;
  // 1 alamat → otomatis utama; 2+ alamat → cek isUtama
  return list.length == 1 || list.any((a) => a.isUtama);
}

// ─────────────────────────────────────────────────────────
// LOGIC: klik icon Troli/Keranjang
// ─────────────────────────────────────────────────────────
void handleKeranjangTap(BuildContext context) {
  if (_hasAlamatUtama(context)) {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const KeranjangScreen()),
    );
  } else {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => const PilihCaraBelanjaSheet(),
    );
  }
}

// ─────────────────────────────────────────────────────────
// LOGIC: klik tombol "+ Keranjang" pada produk
// ─────────────────────────────────────────────────────────
void handleTambahKeranjang(BuildContext context, BarangModel barang) {
  if (!_hasAlamatUtama(context)) {
    // Belum ada alamat → tampilkan popup pilih cara belanja
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => const PilihCaraBelanjaSheet(),
    );
    return;
  }

  // Sudah ada alamat → tambah ke keranjang
  final cart = Provider.of<CartProvider>(context, listen: false);
  cart.tambah(barang);
  NotificationHelper.showSuccess('${barang.nama} ditambahkan ke keranjang');
}

// ─────────────────────────────────────────────────────────
// WIDGET: icon keranjang dengan badge (untuk header Beranda)
// ─────────────────────────────────────────────────────────
Widget buildKeranjangIcon(BuildContext context,
    {Color iconColor = Colors.white}) {
  return Consumer<CartProvider>(
    builder: (_, cart, __) {
      return GestureDetector(
        onTap: () => handleKeranjangTap(context),
        child: Stack(
          clipBehavior: Clip.none,
          children: [
            Icon(Icons.shopping_cart_outlined, color: iconColor, size: 22),
            if (cart.totalItems > 0)
              Positioned(
                top: -6,
                right: -6,
                child: Container(
                  padding: const EdgeInsets.all(3),
                  constraints:
                      const BoxConstraints(minWidth: 16, minHeight: 16),
                  decoration: const BoxDecoration(
                    color: Color(0xFFFF6B00),
                    shape: BoxShape.circle,
                  ),
                  child: Text(
                    cart.totalItems > 9 ? '9+' : '${cart.totalItems}',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 9,
                      fontWeight: FontWeight.w700,
                    ),
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
          ],
        ),
      );
    },
  );
}

// ─────────────────────────────────────────────────────────
// WIDGET: icon keranjang untuk AppBar (Belanja & Promo)
// ─────────────────────────────────────────────────────────
Widget buildKeranjangIconButton(BuildContext context) {
  return Consumer<CartProvider>(
    builder: (_, cart, __) {
      return GestureDetector(
        onTap: () => handleKeranjangTap(context),
        child: Stack(
          clipBehavior: Clip.none,
          children: [
            const Icon(Icons.shopping_cart_outlined,
                color: Colors.white, size: 22),
            if (cart.totalItems > 0)
              Positioned(
                top: -6,
                right: -6,
                child: Container(
                  padding: const EdgeInsets.all(3),
                  constraints:
                      const BoxConstraints(minWidth: 16, minHeight: 16),
                  decoration: const BoxDecoration(
                    color: Color(0xFFFF6B00),
                    shape: BoxShape.circle,
                  ),
                  child: Text(
                    cart.totalItems > 9 ? '9+' : '${cart.totalItems}',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 9,
                      fontWeight: FontWeight.w700,
                    ),
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
          ],
        ),
      );
    },
  );
}