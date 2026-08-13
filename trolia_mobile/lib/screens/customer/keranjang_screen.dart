import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../helpers/responsive_helper.dart';
import '../../providers/cart_provider.dart';
import '../../providers/alamat_provider.dart';
import '../../services/barang_service.dart';
import '../../services/storage_service.dart';
import '../../models/barang_model.dart';
import '../../helpers/cart_helper.dart';
import '../../helpers/notification_helper.dart';
import 'cara_belanja_screen.dart';
import 'checkout_screen.dart';
import 'customer_home_screen.dart';

class KeranjangScreen extends StatefulWidget {
  const KeranjangScreen({Key? key}) : super(key: key);

  @override
  State<KeranjangScreen> createState() => _KeranjangScreenState();
}

class _KeranjangScreenState extends State<KeranjangScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color pageBackground = Color(0xFFF5F5F5);

  List<BarangModel> _promoBarangs = [];
  bool _isLoadingPromo = true;
  String _token = '';

  // Checkbox state: set of selected barang id
  Set<int> _selectedIds = {};
  bool _showTrustBanner = true;
  bool _hasInitialized = false;
  final Map<int, TextEditingController> _qtyControllers = {};

  @override
  void initState() {
    super.initState();
    _loadPromo();
  }

  @override
  void dispose() {
    for (final controller in _qtyControllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _loadPromo() async {
    try {
      _token = await StorageService().getToken() ?? '';
      final results = await BarangService.getBarangPromo(_token);
      if (!mounted) return;
      setState(() {
        _promoBarangs = results
            .map((e) => BarangModel.fromJson(e as Map<String, dynamic>))
            .toList();
        _isLoadingPromo = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _isLoadingPromo = false);
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  // Sinkronisasi selectedIds: pastikan tidak ada id yang sudah dihapus dari cart
  void _syncSelected(List<CartItem> items) {
    final cartIds = items
        .where((e) => e.barang.isAktif)
        .map((e) => e.barang.id)
        .toSet();
    _selectedIds = _selectedIds.intersection(cartIds);
  }

  bool get _isAllSelected {
    return _selectedIds.length == _currentCartItems.length &&
        _currentCartItems.isNotEmpty;
  }

  List<CartItem> _currentCartItems = [];

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah Android) sekarang menyesuaikan
    // warna background halaman ini (pageBackground), bukan abu-abu
    // default OS — konsisten dengan pola di halaman-halaman lain.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: pageBackground,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: pageBackground,
        appBar: AppBar(
          backgroundColor: primaryGreen,
          elevation: 0,
          leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => Navigator.of(context).pop(),
          ),
          title: Text(
            'Keranjang Saya',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
          actions: [
            Consumer<CartProvider>(
              builder: (_, cart, __) {
                if (cart.isEmpty) return const SizedBox.shrink();
                return TextButton.icon(
                  onPressed: () => _confirmKosongkan(context, cart),
                  icon: Icon(Icons.delete_sweep_rounded,
                      color: Colors.white70, size: ResponsiveHelper.sp(context, 18)),
                  label: Text(
                    'Hapus Semua',
                    style: TextStyle(
                      color: Colors.white70,
                      fontSize: ResponsiveHelper.sp(context, 12),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                );
              },
            ),
          ],
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
            child: Consumer<CartProvider>(
              builder: (context, cart, _) {
                _currentCartItems = cart.items.toList();
                _syncSelected(_currentCartItems);

                if (cart.isEmpty) return _buildEmpty(context);

                // Auto select semua hanya saat pertama kali buka — tidak diulang setelah user uncheck
                if (!_hasInitialized && _currentCartItems.isNotEmpty) {
                  _hasInitialized = true;
                  WidgetsBinding.instance.addPostFrameCallback((_) {
                    if (mounted) {
                      setState(() {
                        _selectedIds =
                            _currentCartItems.map((e) => e.barang.id).toSet();
                      });
                    }
                  });
                }

                return Column(
                  children: [
                    Expanded(
                      child: ListView(
                        padding: EdgeInsets.zero,
                        children: [
                          if (_showTrustBanner) _buildTrustBanner(),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          ..._currentCartItems.map((item) => Padding(
                                padding: EdgeInsets.fromLTRB(
                                  ResponsiveHelper.wp(context, 3.2), 0,
                                  ResponsiveHelper.wp(context, 3.2), ResponsiveHelper.hp(context, 1.0),
                                ),
                                child: _buildCartItem(context, cart, item),
                              )),
                          _buildPilihSemua(context, cart),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          _buildRekomendasiSection(cart),
                          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                        ],
                      ),
                    ),
                    _buildBottomCheckout(context, cart),
                  ],
                );
              },
            ),
          ),
        ),
      ),
    );
  }

  // ── Trust banner ──────────────────────────────────────────────────────────
  Widget _buildTrustBanner() {
    return Container(
      margin: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 3.2), ResponsiveHelper.hp(context, 1.5),
        ResponsiveHelper.wp(context, 3.2), 0,
      ),
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 3.7), ResponsiveHelper.hp(context, 1.5),
        ResponsiveHelper.wp(context, 2.1), ResponsiveHelper.hp(context, 1.5),
      ),
      decoration: BoxDecoration(
        color: const Color(0xFFE8F5E9),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFA5D6A7)),
      ),
      child: Row(
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 40.0),
            height: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 40.0),
            decoration: const BoxDecoration(
              color: primaryGreen,
              shape: BoxShape.circle,
            ),
            child: Icon(Icons.verified_user_rounded,
                color: Colors.white, size: ResponsiveHelper.sp(context, 20)),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Belanja aman di Trolia',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                    color: const Color(0xFF1E1E1E),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.3)),
                Text(
                  'Semua produk dijamin original dan pengiriman cepat.',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 11.5),
                    color: const Color(0xFF4CAF50),
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
          // Tombol close banner
          GestureDetector(
            onTap: () => setState(() => _showTrustBanner = false),
            child: Padding(
              padding: const EdgeInsets.all(6),
              child: Icon(Icons.close_rounded,
                  size: ResponsiveHelper.sp(context, 16), color: Colors.grey.shade500),
            ),
          ),
        ],
      ),
    );
  }

  // ── Cart item ─────────────────────────────────────────────────────────────
  Widget _buildCartItem(
      BuildContext context, CartProvider cart, CartItem item) {
    final isSelected = _selectedIds.contains(item.barang.id);
    final isAktif = item.barang.isAktif;
    final imageSize = ResponsiveHelper.wp(context, 21.3).clamp(66.0, 96.0);

    return Container(
      decoration: BoxDecoration(
        color: isAktif ? Colors.white : const Color(0xFFFAFAFA),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: !isAktif
              ? Colors.grey.shade200
              : isSelected
                  ? primaryGreen.withOpacity(0.3)
                  : Colors.grey.shade100,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            // Checkbox
            GestureDetector(
              onTap: !isAktif
                  ? null
                  : () {
                      setState(() {
                        if (isSelected) {
                          _selectedIds.remove(item.barang.id);
                        } else {
                          _selectedIds.add(item.barang.id);
                        }
                      });
                    },
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 150),
                width: ResponsiveHelper.sp(context, 22),
                height: ResponsiveHelper.sp(context, 22),
                decoration: BoxDecoration(
                  color: !isAktif
                      ? Colors.grey.shade200
                      : isSelected
                          ? primaryGreen
                          : Colors.white,
                  borderRadius: BorderRadius.circular(6),
                  border: Border.all(
                    color: !isAktif
                        ? Colors.grey.shade300
                        : isSelected
                            ? primaryGreen
                            : Colors.grey.shade300,
                    width: 1.5,
                  ),
                ),
                child: isSelected && isAktif
                    ? Icon(Icons.check_rounded,
                        color: Colors.white, size: ResponsiveHelper.sp(context, 14))
                    : null,
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
            // Gambar
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: SizedBox(
                width: imageSize,
                height: imageSize,
                child: Container(
                  color: const Color(0xFFF7FAF7),
                  child: item.barang.foto != null &&
                          item.barang.foto!.isNotEmpty
                      ? Image.network(
                          item.barang.foto!,
                          fit: BoxFit.cover,
                          errorBuilder: (_, __, ___) => Icon(
                              Icons.inventory_2_outlined,
                              size: ResponsiveHelper.sp(context, 24),
                              color: Colors.grey.shade300),
                        )
                      : Icon(Icons.inventory_2_outlined,
                          size: ResponsiveHelper.sp(context, 24), color: Colors.grey.shade300),
                ),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            // Info produk
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(
                          item.barang.nama,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 13.5),
                            fontWeight: FontWeight.w700,
                            color: isAktif
                                ? const Color(0xFF1E1E1E)
                                : Colors.grey.shade500,
                            height: 1.3,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (!isAktif) ...[
                    SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                    Container(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 1.9), vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.red.shade50,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        'Tidak Tersedia',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 10),
                          fontWeight: FontWeight.w700,
                          color: Colors.red.shade400,
                        ),
                      ),
                    ),
                  ],
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Text(
                        _formatRupiah(item.barang.harga),
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 15),
                          fontWeight: FontWeight.w800,
                          color: isAktif ? primaryGreen : Colors.grey.shade400,
                        ),
                      ),
                      const Spacer(),
                      if (isAktif) _qtyControl(context, cart, item),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _syncQtyController(CartItem item) {
    final controller = _qtyControllers.putIfAbsent(
      item.barang.id,
      () => TextEditingController(text: item.qty.toString()),
    );
    if (controller.text != item.qty.toString()) {
      controller.text = item.qty.toString();
    }
  }

  Future<void> _commitQtyChange(CartProvider cart, CartItem item) async {
    final controller = _qtyControllers[item.barang.id];
    if (controller == null) return;

    final rawValue = controller.text.trim();
    int parsedQty = int.tryParse(rawValue) ?? 0;
    if (parsedQty <= 0 || rawValue.isEmpty) {
      parsedQty = 1;
    }

    controller.text = parsedQty.toString();
    if (parsedQty != item.qty) {
      await cart.setQty(item.barang.id, parsedQty);
    }
  }

  // ── Qty control ───────────────────────────────────────────────────────────
  Widget _qtyControl(
      BuildContext context, CartProvider cart, CartItem item) {
    final canKurang = item.qty > 1;
    _syncQtyController(item);
    final btnSize = ResponsiveHelper.sp(context, 32);

    return Container(
      decoration: BoxDecoration(
        border: Border.all(color: Colors.grey.shade200),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          // Tombol minus — disabled (abu) kalau qty = 1
          GestureDetector(
            onTap: canKurang ? () => cart.kurangi(item.barang.id) : null,
            child: Container(
              width: btnSize,
              height: btnSize,
              alignment: Alignment.center,
              child: Icon(
                Icons.remove_rounded,
                size: ResponsiveHelper.sp(context, 16),
                color: canKurang ? primaryGreen : Colors.grey.shade300,
              ),
            ),
          ),
          Container(
            width: ResponsiveHelper.sp(context, 50),
            alignment: Alignment.center,
            child: TextField(
              controller: _qtyControllers[item.barang.id],
              textAlign: TextAlign.center,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
                color: const Color(0xFF1E1E1E),
              ),
              decoration: const InputDecoration(
                isDense: true,
                contentPadding: EdgeInsets.zero,
                border: InputBorder.none,
                enabledBorder: InputBorder.none,
                focusedBorder: InputBorder.none,
                disabledBorder: InputBorder.none,
                hintText: '',
              ),
              onSubmitted: (_) async {
                FocusScope.of(context).unfocus();
                await _commitQtyChange(cart, item);
              },
              onEditingComplete: () async {
                FocusScope.of(context).unfocus();
                await _commitQtyChange(cart, item);
              },
              onTapOutside: (_) {
                FocusScope.of(context).unfocus();
                _commitQtyChange(cart, item);
              },
            ),
          ),
          // Tombol plus
          GestureDetector(
            onTap: () => cart.tambah(item.barang),
            child: Container(
              width: btnSize,
              height: btnSize,
              alignment: Alignment.center,
              child: Icon(Icons.add_rounded,
                  size: ResponsiveHelper.sp(context, 16), color: primaryGreen),
            ),
          ),
        ],
      ),
    );
  }

  // ── Pilih semua ───────────────────────────────────────────────────────────
  Widget _buildPilihSemua(BuildContext context, CartProvider cart) {
    final allSelected = _isAllSelected;
    return Container(
      margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7), vertical: ResponsiveHelper.hp(context, 1.5)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Row(
        children: [
          GestureDetector(
            onTap: () {
              setState(() {
                if (allSelected) {
                  _selectedIds.clear();
                } else {
                  _selectedIds =
                      _currentCartItems.map((e) => e.barang.id).toSet();
                }
              });
            },
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 150),
              width: ResponsiveHelper.sp(context, 22),
              height: ResponsiveHelper.sp(context, 22),
              decoration: BoxDecoration(
                color: allSelected ? primaryGreen : Colors.white,
                borderRadius: BorderRadius.circular(6),
                border: Border.all(
                  color:
                      allSelected ? primaryGreen : Colors.grey.shade300,
                  width: 1.5,
                ),
              ),
              child: allSelected
                  ? Icon(Icons.check_rounded,
                      color: Colors.white, size: ResponsiveHelper.sp(context, 14))
                  : null,
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Text(
            'Pilih semua (${_currentCartItems.length})',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 13),
              fontWeight: FontWeight.w600,
              color: const Color(0xFF1E1E1E),
            ),
          ),
          const Spacer(),
          if (_selectedIds.isNotEmpty)
            GestureDetector(
              onTap: () => _confirmHapusSelected(context, cart),
              child: Text(
                'Hapus',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w600,
                  color: const Color(0xFFE53935),
                ),
              ),
            ),
        ],
      ),
    );
  }

  // ── Rekomendasi "Kamu mungkin juga suka" ─────────────────────────────────
  Widget _buildRekomendasiSection(CartProvider cart) {
    if (_isLoadingPromo) return const SizedBox.shrink();

    final cartIds = cart.items.map((e) => e.barang.id).toSet();
    final filtered =
        _promoBarangs.where((b) => !cartIds.contains(b.id)).toList();

    if (filtered.isEmpty) return const SizedBox.shrink();

    return Container(
      margin: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 3.2), ResponsiveHelper.hp(context, 1.0),
        ResponsiveHelper.wp(context, 3.2), 0,
      ),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                'Kamu mungkin juga suka',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 14),
                  fontWeight: FontWeight.w700,
                  color: const Color(0xFF1E1E1E),
                ),
              ),
              const Spacer(),
              GestureDetector(
                onTap: () {
                  Navigator.of(context).pop();
                  CustomerHomeScreen.bottomNavIndex.value = 1; // Promo
                },
                child: Text(
                  'Lihat semua',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    fontWeight: FontWeight.w600,
                    color: primaryGreen,
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          SizedBox(
            height: ResponsiveHelper.hp(context, 19).clamp(150.0, 190.0),
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              itemCount: filtered.length,
              itemBuilder: (context, index) =>
                  _buildRekomendasiCard(filtered[index], cart),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRekomendasiCard(BarangModel barang, CartProvider cart) {
    return Container(
      width: ResponsiveHelper.wp(context, 29.3).clamp(100.0, 130.0),
      margin: EdgeInsets.only(right: ResponsiveHelper.wp(context, 2.7)),
      decoration: BoxDecoration(
        color: const Color(0xFFF7FAF7),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius:
                const BorderRadius.vertical(top: Radius.circular(12)),
            child: SizedBox(
              height: ResponsiveHelper.hp(context, 9.5).clamp(70.0, 92.0),
              width: double.infinity,
              child: barang.foto != null && barang.foto!.isNotEmpty
                  ? Image.network(barang.foto!,
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => Icon(
                          Icons.image_not_supported_outlined,
                          size: ResponsiveHelper.sp(context, 24),
                          color: Colors.grey.shade300))
                  : Icon(Icons.inventory_2_outlined,
                      size: ResponsiveHelper.sp(context, 24), color: Colors.grey.shade300),
            ),
          ),
          Expanded(
            child: Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 1.9), ResponsiveHelper.hp(context, 0.6),
                ResponsiveHelper.wp(context, 1.9), ResponsiveHelper.hp(context, 0.6),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    barang.nama,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w600),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.3)),
                  Text(
                    _formatRupiah(barang.harga),
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11.5),
                      fontWeight: FontWeight.w800,
                      color: primaryGreen,
                    ),
                  ),
                  const Spacer(),
                  GestureDetector(
                    onTap: () => handleTambahKeranjang(context, barang),
                    child: Container(
                      width: double.infinity,
                      height: ResponsiveHelper.hp(context, 3.2).clamp(24.0, 30.0),
                      decoration: BoxDecoration(
                        border: Border.all(color: primaryGreen),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Icon(Icons.add_rounded,
                          color: primaryGreen, size: ResponsiveHelper.sp(context, 16)),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ── Bottom checkout bar ───────────────────────────────────────────────────
  Widget _buildBottomCheckout(BuildContext context, CartProvider cart) {
    // Hitung total hanya dari item yang diselect
    final selectedItems = cart.items
        .where((e) => _selectedIds.contains(e.barang.id))
        .toList();
    final totalSelected =
        selectedItems.fold<double>(0, (sum, e) => sum + e.subtotal);

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.08),
            blurRadius: 16,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 1.5),
            ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 1.7),
          ),
          child: Row(
            children: [
              Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Total Belanja',
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade500),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.3)),
                  Text(
                    _formatRupiah(totalSelected),
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 17),
                      fontWeight: FontWeight.w800,
                      color: primaryGreen,
                    ),
                  ),
                ],
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 4.3)),
              Expanded(
                child: SizedBox(
                  height: ResponsiveHelper.hp(context, 5.7).clamp(42.0, 54.0),
                  child: ElevatedButton(
                    onPressed: _selectedIds.isEmpty
                        ? null
                        : () => _checkout(context, cart),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: primaryGreen,
                      disabledBackgroundColor: Colors.grey.shade300,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Flexible(
                          child: Text(
                            _selectedIds.isEmpty
                                ? 'Pilih Produk Dulu'
                                : 'Checkout Sekarang',
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 13),
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        if (_selectedIds.isNotEmpty) ...[
                          SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                          Icon(Icons.arrow_forward_rounded,
                              color: Colors.white, size: ResponsiveHelper.sp(context, 15)),
                        ],
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ── Empty state ───────────────────────────────────────────────────────────
  Widget _buildEmpty(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        return SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: constraints.maxHeight),
            child: Center(
              child: Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8.5)),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: ResponsiveHelper.wp(context, 26.7).clamp(84.0, 120.0),
                      height: ResponsiveHelper.wp(context, 26.7).clamp(84.0, 120.0),
                      decoration: BoxDecoration(
                        color: primaryGreen.withOpacity(0.08),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(Icons.shopping_cart_outlined,
                          size: ResponsiveHelper.wp(context, 12.8), color: primaryGreen),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                    Text(
                      'Keranjang Kosong',
                      style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 18),
                          fontWeight: FontWeight.w700,
                          color: const Color(0xFF1E1E1E)),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Text(
                      'Yuk, tambahkan produk ke keranjang dulu!',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade500, height: 1.5),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 3.5)),
                    ElevatedButton(
                      onPressed: () {
                        Navigator.of(context).pop();
                        CustomerHomeScreen.bottomNavIndex.value = 0; // Belanja
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: primaryGreen,
                        elevation: 0,
                        padding: EdgeInsets.symmetric(
                            horizontal: ResponsiveHelper.wp(context, 8.5), vertical: ResponsiveHelper.hp(context, 1.7)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12)),
                      ),
                      child: Text(
                        'Mulai Belanja',
                        style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w700,
                            fontSize: ResponsiveHelper.sp(context, 14)),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        );
      },
    );
  }

  // ── Checkout logic ────────────────────────────────────────────────────────
  void _checkout(BuildContext context, CartProvider cart) {
    final alamatProvider =
        Provider.of<AlamatProvider>(context, listen: false);
    if (alamatProvider.daftarAlamat.isEmpty) {
      _showNoAlamatSheet(context);
      return;
    }

    // Ambil hanya item yang diselect
    final selectedItems = cart.items
        .where((e) => _selectedIds.contains(e.barang.id))
        .toList();

    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => CheckoutScreen(selectedItems: selectedItems),
      ),
    );
  }

  void _showNoAlamatSheet(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (sheetCtx) => Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(sheetCtx, 4.3), ResponsiveHelper.hp(sheetCtx, 2.2),
          ResponsiveHelper.wp(sheetCtx, 4.3),
          ResponsiveHelper.bottomSafeAreaPadding(sheetCtx) + ResponsiveHelper.hp(sheetCtx, 2.5),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 40, height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(sheetCtx, 2.5)),
            Icon(Icons.location_off_outlined,
                size: ResponsiveHelper.sp(sheetCtx, 48), color: primaryGreen),
            SizedBox(height: ResponsiveHelper.hp(sheetCtx, 1.5)),
            Text('Belum Ada Alamat',
                style: TextStyle(fontSize: ResponsiveHelper.sp(sheetCtx, 16), fontWeight: FontWeight.w700)),
            SizedBox(height: ResponsiveHelper.hp(sheetCtx, 1.0)),
            Text(
              'Tambahkan alamat pengiriman terlebih dahulu sebelum checkout.',
              textAlign: TextAlign.center,
              style: TextStyle(
                  fontSize: ResponsiveHelper.sp(sheetCtx, 13), color: Colors.grey.shade600, height: 1.5),
            ),
            SizedBox(height: ResponsiveHelper.hp(sheetCtx, 2.5)),
            SizedBox(
              width: double.infinity,
              height: ResponsiveHelper.hp(sheetCtx, 6.2).clamp(46.0, 56.0),
              child: ElevatedButton(
                onPressed: () {
                  Navigator.of(sheetCtx).pop();
                  Navigator.of(context).push(
                    MaterialPageRoute(
                        builder: (_) => const CaraBelanjaScreen()),
                  );
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: primaryGreen,
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                ),
                child: Text('Tambah Alamat',
                    style: TextStyle(
                        color: Colors.white, fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(sheetCtx, 14))),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ── Hapus item (langsung + undo snackbar) ─────────────────────────────────
  void _hapusItem(BuildContext context, CartProvider cart, CartItem item) {
    final removedBarang = item.barang;
    setState(() => _selectedIds.remove(removedBarang.id));
    cart.hapus(removedBarang.id);
    NotificationHelper.showWarning('${removedBarang.nama} dihapus dari keranjang');
  }

  // ── Konfirmasi hapus selected ─────────────────────────────────────────────
  void _confirmHapusSelected(BuildContext context, CartProvider cart) {
    final count = _selectedIds.length;
    showDialog(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        backgroundColor: Colors.white,
        shape:
            RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          'Hapus Produk Terpilih?',
          style: TextStyle(fontSize: ResponsiveHelper.sp(dialogCtx, 15), fontWeight: FontWeight.w700),
        ),
        content: Text(
          '$count produk yang dipilih akan dihapus dari keranjang.',
          style: TextStyle(fontSize: ResponsiveHelper.sp(dialogCtx, 13), color: const Color(0xFF555555)),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogCtx),
            child: Text('Batal',
                style: TextStyle(color: Colors.grey.shade600, fontSize: ResponsiveHelper.sp(dialogCtx, 13))),
          ),
          TextButton(
            onPressed: () {
              Navigator.pop(dialogCtx);
              _hapusSelected(context, cart);
            },
            style: TextButton.styleFrom(
              backgroundColor: const Color(0xFFFFEBEE),
              shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8)),
            ),
            child: Text('Hapus',
                style: TextStyle(
                    color: const Color(0xFFE53935),
                    fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(dialogCtx, 13))),
          ),
        ],
      ),
    );
  }

  // ── Hapus selected items ──────────────────────────────────────────────────
  void _hapusSelected(BuildContext context, CartProvider cart) {
    final count = _selectedIds.length;
    final ids = Set<int>.from(_selectedIds);
    setState(() => _selectedIds.clear());
    for (final id in ids) {
      cart.hapus(id);
    }
    NotificationHelper.showWarning('$count produk dihapus dari keranjang');
  }

  // ── Konfirmasi kosongkan semua ────────────────────────────────────────────
  void _confirmKosongkan(BuildContext context, CartProvider cart) {
    showDialog(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        backgroundColor: Colors.white,
        shape:
            RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          'Hapus Semua Produk?',
          style: TextStyle(fontSize: ResponsiveHelper.sp(dialogCtx, 15), fontWeight: FontWeight.w700),
        ),
        content: Text(
          'Semua produk di keranjang akan dihapus.',
          style: TextStyle(fontSize: ResponsiveHelper.sp(dialogCtx, 13), color: const Color(0xFF555555)),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogCtx),
            child: Text('Batal',
                style: TextStyle(color: Colors.grey.shade600, fontSize: ResponsiveHelper.sp(dialogCtx, 13))),
          ),
          TextButton(
            onPressed: () {
              Navigator.pop(dialogCtx);
              setState(() => _selectedIds.clear());
              cart.kosongkan();
            },
            style: TextButton.styleFrom(
              backgroundColor: const Color(0xFFFFEBEE),
              shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8)),
            ),
            child: Text('Hapus Semua',
                style: TextStyle(
                    color: const Color(0xFFE53935),
                    fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(dialogCtx, 13))),
          ),
        ],
      ),
    );
  }
}