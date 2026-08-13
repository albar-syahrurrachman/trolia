import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import '../../services/favorit_service.dart';
import '../../services/storage_service.dart';
import '../../services/barang_service.dart';
import '../../models/barang_model.dart';
import '../../utils/constants.dart';
import 'detail_barang_screen.dart';

class FavoritScreen extends StatefulWidget {
  const FavoritScreen({Key? key}) : super(key: key);

  @override
  State<FavoritScreen> createState() => _FavoritScreenState();
}

class _FavoritScreenState extends State<FavoritScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color pageBackground = Color(0xFFF5F5F5);
  final StorageService _storageService = StorageService();

  List<Map<String, dynamic>> _favoritRaw = [];
  bool _isLoading = true;
  bool _showInfoBanner = true;
  bool _isGridView = false;
  String _token = '';
  String _sortBy = 'terbaru';

  @override
  void initState() {
    super.initState();
    _loadFavorit();
  }

  Future<void> _loadFavorit() async {
    setState(() => _isLoading = true);
    final token = await _storageService.getToken();
    _token = token ?? '';
    final raw = await FavoritService.getFavorit(_token);
    setState(() {
      _favoritRaw = raw
          .where((item) => item['barang'] != null)
          .map((item) => item as Map<String, dynamic>)
          .toList();
      _isLoading = false;
    });
  }

  Future<void> _removeFavorit(int barangId) async {
    await FavoritService.toggleFavorit(_token, barangId);
    await _loadFavorit();
  }

  String _formatRupiah(dynamic price) {
    final p = double.tryParse(price.toString()) ?? 0;
    return 'Rp${p.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  String _buildImageUrl(String? foto) {
    if (foto == null || foto.isEmpty) return '';
    if (foto.startsWith('http')) return foto;
    return '${Constants.baseUrl.replaceAll('/api', '')}/storage/$foto';
  }

  List<Map<String, dynamic>> get _sortedFavorit {
    final list = List<Map<String, dynamic>>.from(_favoritRaw);
    switch (_sortBy) {
      case 'harga_terendah':
        list.sort((a, b) {
          final hargaA = double.tryParse(a['barang']['harga'].toString()) ?? 0;
          final hargaB = double.tryParse(b['barang']['harga'].toString()) ?? 0;
          return hargaA.compareTo(hargaB);
        });
        break;
      case 'harga_tertinggi':
        list.sort((a, b) {
          final hargaA = double.tryParse(a['barang']['harga'].toString()) ?? 0;
          final hargaB = double.tryParse(b['barang']['harga'].toString()) ?? 0;
          return hargaB.compareTo(hargaA);
        });
        break;
      case 'nama_az':
        list.sort((a, b) {
          final namaA = a['barang']['nama'].toString().toLowerCase();
          final namaB = b['barang']['nama'].toString().toLowerCase();
          return namaA.compareTo(namaB);
        });
        break;
      default:
        break;
    }
    return list;
  }

  void _showSortSheet() {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (ctx) {
        return Padding(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(ctx, 4.3),
            ResponsiveHelper.hp(ctx, 2.0),
            ResponsiveHelper.wp(ctx, 4.3),
            ResponsiveHelper.hp(ctx, 4.0),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40, height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(ctx, 2.0)),
              Text('Urutkan',
                  style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 15), fontWeight: FontWeight.w700)),
              SizedBox(height: ResponsiveHelper.hp(ctx, 1.5)),
              _sortOption(ctx, 'terbaru', 'Terbaru'),
              _sortOption(ctx, 'harga_terendah', 'Harga Terendah'),
              _sortOption(ctx, 'harga_tertinggi', 'Harga Tertinggi'),
              _sortOption(ctx, 'nama_az', 'Nama A-Z'),
            ],
          ),
        );
      },
    );
  }

  Widget _sortOption(BuildContext ctx, String value, String label) {
    final isSelected = _sortBy == value;
    return GestureDetector(
      onTap: () {
        setState(() => _sortBy = value);
        Navigator.pop(ctx);
      },
      child: Container(
        width: double.infinity,
        padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(ctx, 1.7), horizontal: 4),
        decoration: BoxDecoration(
          border: Border(bottom: BorderSide(color: Colors.grey.shade100)),
        ),
        child: Row(
          children: [
            Expanded(
              child: Text(label,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(ctx, 13),
                    fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                    color: isSelected ? primaryGreen : const Color(0xFF1E1E1E),
                  )),
            ),
            if (isSelected)
              Icon(Icons.check_rounded, color: primaryGreen, size: ResponsiveHelper.sp(ctx, 18)),
          ],
        ),
      ),
    );
  }

  void _confirmClearAll() {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        title: Text('Hapus Semua?',
            style: TextStyle(fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(ctx, 15))),
        content: Text('Semua produk favorit akan dihapus.', style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 13))),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text('Batal', style: TextStyle(color: Colors.grey, fontSize: ResponsiveHelper.sp(ctx, 13))),
          ),
          TextButton(
            onPressed: () async {
              Navigator.pop(ctx);
              for (final item in List.from(_favoritRaw)) {
                final barang = item['barang'] as Map<String, dynamic>;
                await FavoritService.toggleFavorit(_token, barang['id']);
              }
              await _loadFavorit();
            },
            child: Text('Hapus',
                style: TextStyle(color: Colors.red, fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(ctx, 13))),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah dengan tombol/gesture indicator
    // Android) sekarang menyesuaikan warna background halaman ini
    // (pageBackground), bukan abu-abu default OS lagi — konsisten dengan
    // pola yang sudah dipakai di halaman-halaman lain.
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
        appBar: _buildAppBar(),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
            child: _isLoading
                ? const Center(child: CircularProgressIndicator(color: primaryGreen))
                : _favoritRaw.isEmpty
                    ? _buildEmpty()
                    : _buildContent(),
          ),
        ),
      ),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    return AppBar(
      backgroundColor: primaryGreen,
      elevation: 0,
      scrolledUnderElevation: 0,
      shadowColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back, color: Colors.white),
        onPressed: () => Navigator.of(context).pop(),
      ),
      title: Text(
        'Favorit Saya',
        style: TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w700,
          fontSize: ResponsiveHelper.sp(context, 18),
        ),
      ),
    );
  }

  Widget _buildEmpty() {
    return Center(
      child: Padding(
        padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8)),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 26.7).clamp(84.0, 120.0),
              height: ResponsiveHelper.wp(context, 26.7).clamp(84.0, 120.0),
              decoration: BoxDecoration(
                color: Colors.red.shade50,
                shape: BoxShape.circle,
              ),
              child: Icon(Icons.favorite_border_rounded,
                  size: ResponsiveHelper.wp(context, 12.8), color: Colors.red.shade200),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            Text('Belum ada produk favorit',
                style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 15),
                    fontWeight: FontWeight.w700,
                    color: const Color(0xFF1E1E1E))),
            SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
            Text(
              'Tambahkan produk ke favorit\nagar mudah ditemukan',
              textAlign: TextAlign.center,
              style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade500, height: 1.5),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent() {
    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: _loadFavorit,
      child: ListView(
        // FIX: sebelumnya padding cuma simetris di semua sisi, gak ada
        // ekstra ruang bawah buat safe-area navigasi (gesture ATAU
        // tombol). ResponsiveHelper.bottomSafeAreaPadding() otomatis
        // menyesuaikan ke jenis navigasi yang dipakai user saat itu.
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        children: [
          // Info Banner
          if (_showInfoBanner) ...[
            Container(
              margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.04),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Row(
                children: [
                  Container(
                    width: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 46.0),
                    height: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 46.0),
                    decoration: BoxDecoration(
                      color: primaryGreen.withOpacity(0.1),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(Icons.favorite_border_rounded,
                        color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Produk favorit',
                            style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w700,
                                color: const Color(0xFF1E1E1E))),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.3)),
                        Text('Produk yang kamu simpan akan muncul di sini.',
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey)),
                      ],
                    ),
                  ),
                  GestureDetector(
                    onTap: () => setState(() => _showInfoBanner = false),
                    child: Icon(Icons.close, size: ResponsiveHelper.sp(context, 18), color: Colors.grey.shade400),
                  ),
                ],
              ),
            ),
          ],

          // Counter + Urutkan
          Padding(
            padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.2)),
            child: Row(
              children: [
                Text(
                  '${_favoritRaw.length} Produk',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                    color: const Color(0xFF1E1E1E),
                  ),
                ),
                const Spacer(),
                GestureDetector(
                  onTap: _showSortSheet,
                  child: Row(
                    children: [
                      Text('Urutkan',
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600)),
                      SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                      Icon(Icons.sort_rounded, size: ResponsiveHelper.sp(context, 18), color: Colors.grey.shade600),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // List Produk
          ..._sortedFavorit.map((item) => _buildFavoritCard(item)),
        ],
      ),
    );
  }

  Widget _buildFavoritCard(Map<String, dynamic> item) {
    final barang = item['barang'] as Map<String, dynamic>;
    final nama = barang['nama']?.toString() ?? '';
    final harga = barang['harga'];
    final foto = barang['foto']?.toString();
    final stokObj = barang['stok_barang'];
    final stokVal = stokObj != null && stokObj['jumlah'] != null
        ? stokObj['jumlah'].toString()
        : '-';
    final jumlahStok = stokObj != null && stokObj['jumlah'] != null
        ? int.tryParse(stokObj['jumlah'].toString()) ?? 0
        : 0;
    final imageUrl = _buildImageUrl(foto);
    final barangId = barang['id'] as int;
    final isAktif = barang['is_aktif'] == 1 || barang['is_aktif'] == true;
    final tersedia = isAktif && jumlahStok > 0;
    final imageSize = ResponsiveHelper.wp(context, 24).clamp(76.0, 110.0);

    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        children: [
          GestureDetector(
            onTap: () async {
              final detail = await BarangService.getBarangDetail(_token, barang['id']);
              if (detail.isNotEmpty && context.mounted) {
                await Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => DetailBarangScreen(
                      barang: BarangModel.fromJson(Map<String, dynamic>.from(detail)),
                    ),
                  ),
                );
                _loadFavorit();
              }
            },
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Gambar
                Stack(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: SizedBox(
                        width: imageSize,
                        height: imageSize,
                        child: imageUrl.isNotEmpty
                            ? Image.network(imageUrl,
                                fit: BoxFit.cover,
                                errorBuilder: (_, __, ___) => Container(
                                  color: const Color(0xFFF7FAF7),
                                  child: Icon(
                                    Icons.image_not_supported_outlined,
                                    size: ResponsiveHelper.sp(context, 28),
                                    color: Colors.grey.shade300,
                                  ),
                                ))
                            : Container(
                                color: const Color(0xFFF7FAF7),
                                child: Icon(
                                  Icons.inventory_2_outlined,
                                  size: ResponsiveHelper.sp(context, 28),
                                  color: Colors.grey.shade300,
                                ),
                              ),
                      ),
                    ),
                    Positioned(
                      top: 4,
                      right: 4,
                      child: Container(
                        width: ResponsiveHelper.sp(context, 26),
                        height: ResponsiveHelper.sp(context, 26),
                        decoration: const BoxDecoration(
                          color: Colors.white,
                          shape: BoxShape.circle,
                        ),
                        child: Icon(Icons.favorite_rounded,
                            color: Colors.red, size: ResponsiveHelper.sp(context, 15)),
                      ),
                    ),
                  ],
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                // Info
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        nama,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13.5),
                          fontWeight: FontWeight.w700,
                          color: const Color(0xFF1E1E1E),
                          height: 1.3,
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                      Text(
                        _formatRupiah(harga),
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 15),
                          fontWeight: FontWeight.w800,
                          color: primaryGreen,
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                      Row(
                        children: [
                          Container(
                            padding: EdgeInsets.symmetric(
                                horizontal: ResponsiveHelper.wp(context, 2.1), vertical: 3),
                            decoration: BoxDecoration(
                              color: isAktif
                                  ? primaryGreen.withOpacity(0.1)
                                  : Colors.red.shade50,
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              isAktif ? 'Tersedia' : 'Tidak Tersedia',
                              style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 10),
                                  fontWeight: FontWeight.w700,
                                  color: isAktif ? primaryGreen : Colors.red.shade400),
                            ),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          Flexible(
                            child: Text('Stok: $stokVal',
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade600)),
                          ),
                        ],
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                      Row(
                        children: [
                          Icon(Icons.star_rounded, color: const Color(0xFFFFC107), size: ResponsiveHelper.sp(context, 14)),
                          SizedBox(width: ResponsiveHelper.wp(context, 0.8)),
                          Text('4.8 (120)',
                              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade600)),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                          Text('|', style: TextStyle(color: Colors.grey.shade300)),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                          Flexible(
                            child: Text('Terjual 1.2K+',
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade600)),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          const Divider(height: 1, color: Color(0xFFF0F0F0)),
          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          // Tombol Hapus & + Keranjang
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _removeFavorit(barangId),
                  icon: Icon(Icons.favorite_rounded, size: ResponsiveHelper.sp(context, 15), color: Colors.red),
                  label: Text('Hapus',
                      style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          fontWeight: FontWeight.w700,
                          color: Colors.red)),
                  style: OutlinedButton.styleFrom(
                    side: const BorderSide(color: Colors.red),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                    padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.2)),
                  ),
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: tersedia
                      ? () async {
                          final detail = await BarangService.getBarangDetail(_token, barang['id']);
                          if (detail.isNotEmpty && context.mounted) {
                            Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => DetailBarangScreen(
                                  barang: BarangModel.fromJson(Map<String, dynamic>.from(detail)),
                                ),
                              ),
                            );
                          }
                        }
                      : null,
                  icon: Icon(
                    tersedia ? Icons.shopping_cart_outlined : Icons.remove_shopping_cart_outlined,
                    size: ResponsiveHelper.sp(context, 15),
                    color: Colors.white,
                  ),
                  label: Text(
                    tersedia ? '+ Keranjang' : 'Stok Habis',
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        fontWeight: FontWeight.w700,
                        color: Colors.white),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: tersedia ? primaryGreen : Colors.grey.shade400,
                    disabledBackgroundColor: Colors.grey.shade400,
                    elevation: 0,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                    padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.2)),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}