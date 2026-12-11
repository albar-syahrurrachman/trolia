import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'package:provider/provider.dart';
import '../../models/barang_model.dart';
import '../../models/kategori_model.dart';
import '../../services/barang_service.dart';
import '../../services/kategori_service.dart';
import '../../services/storage_service.dart';
import '../../helpers/cart_helper.dart';
import 'detail_barang_screen.dart';

class BelanjaScreen extends StatefulWidget {
  const BelanjaScreen({Key? key}) : super(key: key);

  @override
  State<BelanjaScreen> createState() => _BelanjaScreenState();
}

class _BelanjaScreenState extends State<BelanjaScreen> {
  static Color primaryGreen = Color(0xFF2A8A26);

  final StorageService _storageService = StorageService();
  final TextEditingController _searchController = TextEditingController();
  final FocusNode _searchFocus = FocusNode();
  bool _searchFocused = false;

  List<BarangModel> _rekomendasiBarangs = [];
  List<KategoriModel> _kategoris = [];
  int? _selectedKategoriId;
  bool _isLoading = true;
  String _token = '';

  @override
  void initState() {
    super.initState();
    _loadData();
    _searchFocus.addListener(() {
      setState(() => _searchFocused = _searchFocus.hasFocus);
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    _searchFocus.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      _token = await _storageService.getToken() ?? '';
      final results = await Future.wait([
        BarangService.getBarangs(_token),
        KategoriService.getKategoris(_token),
      ]);
      final barangs = (results[0] as List<dynamic>)
          .map((e) => BarangModel.fromJson(e as Map<String, dynamic>))
          .toList();

      // Produk promo muncul paling depan
      barangs.sort((a, b) {
        if (a.diskonAktif && !b.diskonAktif) return -1;
        if (!a.diskonAktif && b.diskonAktif) return 1;
        return 0;
      });

      setState(() {
        _rekomendasiBarangs = barangs;
        _kategoris = (results[1] as List<dynamic>)
            .map((e) => KategoriModel.fromJson(e as Map<String, dynamic>))
            .toList();
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  List<BarangModel> get _filteredBarangs {
    final keyword = _searchController.text.trim().toLowerCase();
    return _rekomendasiBarangs.where((b) {
      final matchKategori =
          _selectedKategoriId == null ||
          b.kategoriBarangId == _selectedKategoriId;
      final matchSearch =
          keyword.isEmpty || b.nama.toLowerCase().contains(keyword);
      return matchKategori && matchSearch;
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem sekarang menyesuaikan warna background halaman
    // ini, bukan abu-abu default OS.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Color(0xFFF5F5F5),
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: Color(0xFFF5F5F5),
        appBar: AppBar(
          backgroundColor: primaryGreen,
          elevation: 0,
          automaticallyImplyLeading: false,
          title: Text(
            'Belanja',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
          actions: [
            Padding(
              padding: EdgeInsets.only(
                right: ResponsiveHelper.wp(context, 3.2),
              ),
              child: buildKeranjangIconButton(context),
            ),
          ],
        ),
        // FIX: Align(topCenter) — bukan Center — supaya konten tetap nempel
        // di atas, bukan ngambang di tengah kalau list produk pendek.
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: RefreshIndicator(
              color: primaryGreen,
              onRefresh: _loadData,
              child: ListView(
                children: [
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                  // ── Search Bar ─────────────────────────────────────────────
                  Padding(
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 4.3),
                    ),
                    child: AnimatedContainer(
                      duration: Duration(milliseconds: 200),
                      height: ResponsiveHelper.hp(
                        context,
                        5.4,
                      ).clamp(40.0, 50.0),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: _searchFocused
                              ? primaryGreen.withOpacity(0.5)
                              : Colors.grey.shade200,
                          width: 1.5,
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: _searchFocused
                                ? primaryGreen.withOpacity(0.1)
                                : Colors.black.withOpacity(0.05),
                            blurRadius: 6,
                            offset: Offset(0, 2),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                          Icon(
                            Icons.search,
                            color: _searchFocused
                                ? primaryGreen
                                : Colors.grey.shade400,
                            size: ResponsiveHelper.sp(context, 20),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          Expanded(
                            child: Theme(
                              data: Theme.of(context).copyWith(
                                textSelectionTheme: TextSelectionThemeData(
                                  cursorColor: primaryGreen,
                                  selectionColor: Color(0xFF2A8A26),
                                  selectionHandleColor: Color(0xFF2A8A26),
                                ),
                              ),
                              child: TextField(
                                controller: _searchController,
                                focusNode: _searchFocus,
                                onChanged: (_) => setState(() {}),
                                cursorColor: primaryGreen,
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 13),
                                  color: Color(0xFF1E1E1E),
                                ),
                                decoration: InputDecoration(
                                  hintText: 'Cari produk...',
                                  hintStyle: TextStyle(
                                    color: Colors.grey.shade400,
                                    fontSize: ResponsiveHelper.sp(context, 13),
                                  ),
                                  border: InputBorder.none,
                                  isDense: true,
                                  contentPadding: EdgeInsets.zero,
                                ),
                              ),
                            ),
                          ),
                          if (_searchController.text.isNotEmpty)
                            GestureDetector(
                              onTap: () {
                                _searchController.clear();
                                _searchFocus.unfocus();
                                setState(() {});
                              },
                              child: Padding(
                                padding: EdgeInsets.symmetric(
                                  horizontal: ResponsiveHelper.wp(context, 3.2),
                                ),
                                child: Container(
                                  width: ResponsiveHelper.wp(
                                    context,
                                    4.8,
                                  ).clamp(12.0, 26.0),
                                  height: ResponsiveHelper.wp(
                                    context,
                                    4.8,
                                  ).clamp(12.0, 26.0),
                                  decoration: BoxDecoration(
                                    color: Colors.grey.shade300,
                                    shape: BoxShape.circle,
                                  ),
                                  child: Icon(
                                    Icons.close_rounded,
                                    color: Colors.white,
                                    size: ResponsiveHelper.sp(context, 12),
                                  ),
                                ),
                              ),
                            )
                          else
                            SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
                        ],
                      ),
                    ),
                  ),

                  _buildKategoriSection(),

                  Padding(
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 4.3),
                      ResponsiveHelper.hp(context, 2.0),
                      ResponsiveHelper.wp(context, 4.3),
                      ResponsiveHelper.hp(context, 1.2),
                    ),
                    child: Row(
                      children: [
                        Text(
                          _selectedKategoriId == null
                              ? 'Semua Produk'
                              : _kategoris
                                    .firstWhere(
                                      (k) => k.id == _selectedKategoriId,
                                      orElse: () => _kategoris.first,
                                    )
                                    .nama,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w800,
                            color: Color(0xFF1E1E1E),
                          ),
                        ),
                        Spacer(),
                        if (_selectedKategoriId != null)
                          GestureDetector(
                            onTap: () =>
                                setState(() => _selectedKategoriId = null),
                            child: Row(
                              children: [
                                Text(
                                  'Reset filter',
                                  style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 12),
                                    fontWeight: FontWeight.w600,
                                    color: primaryGreen,
                                  ),
                                ),
                                SizedBox(
                                  width: ResponsiveHelper.wp(context, 1.1),
                                ),
                                Icon(
                                  Icons.close,
                                  size: ResponsiveHelper.sp(context, 14),
                                  color: primaryGreen,
                                ),
                              ],
                            ),
                          )
                        else
                          SizedBox.shrink(),
                      ],
                    ),
                  ),

                  _buildRekomendasiList(),
                  // Safe-area bawah, otomatis menyesuaikan jenis navigasi device.
                  SizedBox(
                    height:
                        ResponsiveHelper.hp(context, 3.0) +
                        ResponsiveHelper.bottomSafeAreaPadding(context),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildKategoriSection() {
    if (_isLoading) return SizedBox.shrink();
    if (_kategoris.isEmpty) return SizedBox.shrink();

    final row1 = _kategoris.take((_kategoris.length / 2).ceil()).toList();
    final row2 = _kategoris.skip((_kategoris.length / 2).ceil()).toList();

    return Padding(
      padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 2.0)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 4.3),
            ),
            child: Text(
              'Belanja Berdasarkan Kategori',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 14),
                fontWeight: FontWeight.w800,
                color: Color(0xFF1E1E1E),
              ),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 4.3),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: row1
                      .map(
                        (k) => Padding(
                          padding: EdgeInsets.only(
                            right: ResponsiveHelper.wp(context, 2.7),
                          ),
                          child: _buildKategoriItem(k),
                        ),
                      )
                      .toList(),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                Row(
                  children: row2
                      .map(
                        (k) => Padding(
                          padding: EdgeInsets.only(
                            right: ResponsiveHelper.wp(context, 2.7),
                          ),
                          child: _buildKategoriItem(k),
                        ),
                      )
                      .toList(),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildKategoriItem(KategoriModel kategori) {
    final isSelected = _selectedKategoriId == kategori.id;
    return GestureDetector(
      onTap: () => setState(() {
        _selectedKategoriId = isSelected ? null : kategori.id;
      }),
      child: SizedBox(
        width: ResponsiveHelper.wp(context, 21.3).clamp(72.0, 92.0),
        height: ResponsiveHelper.hp(context, 11.7).clamp(86.0, 108.0),
        child: Column(
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 17.1).clamp(58.0, 72.0),
              height: ResponsiveHelper.wp(context, 17.1).clamp(58.0, 72.0),
              decoration: BoxDecoration(
                color: isSelected
                    ? primaryGreen.withOpacity(0.1)
                    : Color(0xFFF5F5F5),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(
                  color: isSelected ? primaryGreen : Color(0xFFE0EFE0),
                  width: isSelected ? 2 : 1,
                ),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.04),
                    blurRadius: 4,
                    offset: Offset(0, 2),
                  ),
                ],
              ),
              child: kategori.gambar != null && kategori.gambar!.isNotEmpty
                  ? ClipRRect(
                      borderRadius: BorderRadius.circular(14),
                      child: Image.network(
                        kategori.gambar!,
                        fit: BoxFit.contain,
                        errorBuilder: (_, __, ___) => Icon(
                          Icons.category_rounded,
                          color: Colors.grey,
                          size: ResponsiveHelper.sp(context, 28),
                        ),
                      ),
                    )
                  : Icon(
                      Icons.category_rounded,
                      color: Colors.grey,
                      size: ResponsiveHelper.sp(context, 28),
                    ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
            Text(
              kategori.nama,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 10),
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                color: isSelected ? primaryGreen : Color(0xFF1E1E1E),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRekomendasiList() {
    if (_isLoading) {
      return SizedBox(
        height: ResponsiveHelper.hp(context, 24.6).clamp(160.0, 240.0),
        child: Center(child: CircularProgressIndicator(color: primaryGreen)),
      );
    }

    if (_filteredBarangs.isEmpty) {
      final emptyMessage = _searchController.text.trim().isNotEmpty
          ? 'Coba gunakan kata kunci lain.'
          : _selectedKategoriId != null
          ? 'Coba pilih kategori lain atau lihat semua produk.'
          : 'Produk belum tersedia saat ini. Silakan coba lagi nanti.';

      return Padding(
        padding: EdgeInsets.symmetric(
          vertical: ResponsiveHelper.hp(context, 4.9),
        ),
        child: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                Icons.inventory_2_outlined,
                size: ResponsiveHelper.sp(context, 56),
                color: Colors.grey.shade300,
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
              Text(
                'Belum ada produk yang cocok',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 14),
                  color: Colors.grey.shade700,
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
              Padding(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 8),
                ),
                child: Text(
                  emptyMessage,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    color: Colors.grey.shade500,
                    height: 1.4,
                  ),
                ),
              ),
            ],
          ),
        ),
      );
    }

    return SizedBox(
      height: _productCardHeight(context),
      child: ListView.builder(
        scrollDirection: Axis.horizontal,
        physics: ClampingScrollPhysics(),
        padding: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 4.3),
        ),
        itemCount: _filteredBarangs.length,
        itemBuilder: (context, index) =>
            _buildRekomendasiCard(_filteredBarangs[index]),
      ),
    );
  }

  double _productCardWidth(BuildContext context) {
    return ResponsiveHelper.wp(context, 38).clamp(128.0, 170.0);
  }

  double _productImageHeight(BuildContext context) {
    return _productCardWidth(context) * 0.79;
  }

  double _productCardHeight(BuildContext context) {
    return _productImageHeight(context) + 124;
  }

  double _productButtonHeight(BuildContext context) {
    return ResponsiveHelper.hp(context, 3.3).clamp(30.0, 36.0);
  }

  Widget _buildRekomendasiCard(BarangModel barang) {
    final punya_diskon = barang.diskonAktif && barang.hargaDiskon != null;
    final tersedia = barang.stok > 0;
    final hasDasarPrice =
        barang.hargaDasar > 0 && barang.hargaDasar != barang.harga;
    final cardWidth = _productCardWidth(context);
    final imageHeight = _productImageHeight(context);
    final buttonHeight = _productButtonHeight(context);

    return GestureDetector(
      onTap: () async {
        final detail = await BarangService.getBarangDetail(_token, barang.id);
        if (detail.isNotEmpty && context.mounted) {
          Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => DetailBarangScreen(
                barang: BarangModel.fromJson(Map<String, dynamic>.from(detail)),
              ),
            ),
          );
        }
      },
      child: Container(
        // FIX: card sebelumnya gak punya tinggi tetap (cuma ngikutin
        // konten), jadi Spacer() gak punya ruang kosong yang konsisten
        // buat didorong — hasilnya tombol "+Keranjang" jadi mepet ke
        // harga di semua card, gak ada jarak napas kayak di halaman
        // Beranda. Sekarang tinggi card dipaksa SAMA PERSIS dengan tinggi
        // SizedBox pembungkus list (lihat _buildRekomendasiList), supaya
        // Spacer() bisa menghitung ruang sisa yang sebenarnya dan mengisi
        // gap secara proporsional — card dengan konten sedikit (gak ada
        // diskon) otomatis dapat gap lebih besar, card dengan konten
        // banyak (ada diskon) dapat gap lebih kecil, tapi tombol tetap
        // sejajar di baris yang sama.
        width: cardWidth,
        margin: EdgeInsets.only(right: ResponsiveHelper.wp(context, 2.7)),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Colors.grey.shade100),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 6,
              offset: Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Stack(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.vertical(top: Radius.circular(12)),
                  child: SizedBox(
                    height: imageHeight,
                    width: double.infinity,
                    child: Container(
                      color: Color(0xFFF7FAF7),
                      child: barang.foto != null && barang.foto!.isNotEmpty
                          ? Image.network(
                              barang.foto!,
                              fit: BoxFit.cover,
                              errorBuilder: (_, __, ___) => Icon(
                                Icons.image_not_supported_outlined,
                                size: ResponsiveHelper.sp(context, 28),
                                color: Colors.grey.shade300,
                              ),
                            )
                          : Icon(
                              Icons.inventory_2_outlined,
                              size: ResponsiveHelper.sp(context, 28),
                              color: Colors.grey.shade300,
                            ),
                    ),
                  ),
                ),
                if (punya_diskon && barang.diskonPersen != null)
                  Positioned(
                    top: 6,
                    right: 6,
                    child: Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 1.6),
                        vertical: ResponsiveHelper.hp(context, 0.4),
                      ),
                      decoration: BoxDecoration(
                        color: Color(0xFFE53935),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        '${barang.diskonPersen}%',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: ResponsiveHelper.sp(context, 10),
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
            Expanded(
              child: Padding(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 2.1),
                  ResponsiveHelper.hp(context, 0.7),
                  ResponsiveHelper.wp(context, 2.1),
                  ResponsiveHelper.hp(context, 0.7),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      barang.nama,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11.5),
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF1E1E1E),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.1)),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 7,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: tersedia
                            ? primaryGreen.withOpacity(0.1)
                            : Colors.red.withOpacity(0.1),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        tersedia ? 'Tersedia' : 'Stok habis',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 9),
                          fontWeight: FontWeight.w700,
                          color: tersedia ? primaryGreen : Colors.red.shade400,
                        ),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Flexible(
                          child: Text(
                            _formatRupiah(barang.harga),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 12.5),
                              fontWeight: FontWeight.w800,
                              color: primaryGreen,
                            ),
                          ),
                        ),
                        if (hasDasarPrice) ...[
                          const SizedBox(width: 5),
                          Flexible(
                            child: Text(
                              _formatRupiah(barang.hargaDasar),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 9),
                                color: Colors.grey,
                                decoration: TextDecoration.lineThrough,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                    Spacer(),
                    SizedBox(
                      width: double.infinity,
                      height: buttonHeight,
                      child: ElevatedButton(
                        onPressed: tersedia
                            ? () => handleTambahKeranjang(context, barang)
                            : null,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: tersedia
                              ? primaryGreen
                              : Colors.grey.shade400,
                          disabledBackgroundColor: Colors.grey.shade400,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(7),
                          ),
                          elevation: 0,
                          padding: EdgeInsets.zero,
                        ),
                        child: Text(
                          tersedia ? '+ Keranjang' : 'Stok Habis',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 10),
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
