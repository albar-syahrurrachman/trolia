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

  static final ValueNotifier<int> _promoFilterRequest = ValueNotifier<int>(0);
  static bool _promoFilterPending = false;
  static final ValueNotifier<int> _homeFilterRequest = ValueNotifier<int>(0);
  static _ShopNavigationRequest? _pendingHomeFilterRequest;

  static void requestPromoFilter() {
    _pendingHomeFilterRequest = null;
    _promoFilterPending = true;
    _promoFilterRequest.value++;
  }

  static void requestCategoryFilter(int categoryId) {
    _promoFilterPending = false;
    _pendingHomeFilterRequest = _ShopNavigationRequest(categoryId: categoryId);
    _homeFilterRequest.value++;
  }

  static void requestAllProducts() {
    _promoFilterPending = false;
    _pendingHomeFilterRequest = const _ShopNavigationRequest(categoryId: null);
    _homeFilterRequest.value++;
  }

  static bool _consumePromoFilterRequest() {
    final pending = _promoFilterPending;
    _promoFilterPending = false;
    return pending;
  }

  static _ShopNavigationRequest? _consumeHomeFilterRequest() {
    final request = _pendingHomeFilterRequest;
    _pendingHomeFilterRequest = null;
    return request;
  }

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
  double? _minimumHarga;
  double? _maksimumHarga;
  bool _hanyaPromo = false;
  bool _hanyaStokTersedia = false;
  bool _isLoading = true;
  String _token = '';

  @override
  void initState() {
    super.initState();
    final homeFilterRequest = BelanjaScreen._consumeHomeFilterRequest();
    if (homeFilterRequest != null) {
      _selectedKategoriId = homeFilterRequest.categoryId;
    }
    if (BelanjaScreen._consumePromoFilterRequest()) {
      _hanyaPromo = true;
    }
    BelanjaScreen._homeFilterRequest.addListener(_handleHomeFilterRequest);
    BelanjaScreen._promoFilterRequest.addListener(_handlePromoFilterRequest);
    _loadData();
    _searchFocus.addListener(() {
      setState(() => _searchFocused = _searchFocus.hasFocus);
    });
  }

  @override
  void dispose() {
    BelanjaScreen._homeFilterRequest.removeListener(_handleHomeFilterRequest);
    BelanjaScreen._promoFilterRequest.removeListener(_handlePromoFilterRequest);
    _searchController.dispose();
    _searchFocus.dispose();
    super.dispose();
  }

  void _handleHomeFilterRequest() {
    if (!mounted) return;
    final request = BelanjaScreen._consumeHomeFilterRequest();
    if (request == null) return;

    FocusScope.of(context).unfocus();
    setState(() {
      _selectedKategoriId = request.categoryId;
      _minimumHarga = null;
      _maksimumHarga = null;
      _hanyaPromo = false;
      _hanyaStokTersedia = false;
      _searchController.clear();
    });
  }

  void _handlePromoFilterRequest() {
    if (!mounted) return;
    BelanjaScreen._consumePromoFilterRequest();
    setState(() {
      _selectedKategoriId = null;
      _minimumHarga = null;
      _maksimumHarga = null;
      _hanyaPromo = true;
      _hanyaStokTersedia = false;
      _searchController.clear();
    });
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

  int get _activeFilterCount {
    return (_selectedKategoriId != null ? 1 : 0) +
        (_minimumHarga != null || _maksimumHarga != null ? 1 : 0) +
        (_hanyaPromo ? 1 : 0) +
        (_hanyaStokTersedia ? 1 : 0);
  }

  String? get _selectedKategoriName {
    for (final kategori in _kategoris) {
      if (kategori.id == _selectedKategoriId) return kategori.nama;
    }
    return null;
  }

  List<BarangModel> get _filteredBarangs {
    final keyword = _searchController.text.trim().toLowerCase();
    return _rekomendasiBarangs.where((b) {
      final matchKategori =
          _selectedKategoriId == null ||
          b.kategoriBarangId == _selectedKategoriId;
      final matchSearch =
          keyword.isEmpty || b.nama.toLowerCase().contains(keyword);
      final matchMinimumHarga =
          _minimumHarga == null || b.harga >= _minimumHarga!;
      final matchMaksimumHarga =
          _maksimumHarga == null || b.harga <= _maksimumHarga!;
      final matchPromo =
          !_hanyaPromo || (b.diskonAktif && b.hargaDiskon != null);
      final matchStok = !_hanyaStokTersedia || b.stok > 0;
      return matchKategori &&
          matchSearch &&
          matchMinimumHarga &&
          matchMaksimumHarga &&
          matchPromo &&
          matchStok;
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

                  _buildFilterSection(),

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
                          _searchController.text.trim().isNotEmpty
                              ? 'Hasil Pencarian'
                              : _activeFilterCount > 0
                              ? 'Hasil Filter'
                              : 'Semua Produk',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w800,
                            color: Color(0xFF1E1E1E),
                          ),
                        ),
                        Spacer(),
                        Text(
                          '${_filteredBarangs.length} produk',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11),
                            color: Colors.grey.shade600,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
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

  Widget _buildFilterSection() {
    if (_isLoading) return SizedBox.shrink();

    final activeChips = <Widget>[];
    if (_selectedKategoriId != null) {
      activeChips.add(
        _buildActiveFilterChip(
          'Kategori: ${_selectedKategoriName ?? 'Dipilih'}',
          () => setState(() => _selectedKategoriId = null),
        ),
      );
    }
    if (_minimumHarga != null || _maksimumHarga != null) {
      final priceLabel = _minimumHarga != null && _maksimumHarga != null
          ? '${_formatRupiah(_minimumHarga!)} - ${_formatRupiah(_maksimumHarga!)}'
          : _minimumHarga != null
          ? 'Mulai ${_formatRupiah(_minimumHarga!)}'
          : 'Maks. ${_formatRupiah(_maksimumHarga!)}';
      activeChips.add(
        _buildActiveFilterChip(
          priceLabel,
          () => setState(() {
            _minimumHarga = null;
            _maksimumHarga = null;
          }),
        ),
      );
    }
    if (_hanyaPromo) {
      activeChips.add(
        _buildActiveFilterChip(
          'Promo & diskon',
          () => setState(() => _hanyaPromo = false),
        ),
      );
    }
    if (_hanyaStokTersedia) {
      activeChips.add(
        _buildActiveFilterChip(
          'Stok tersedia',
          () => setState(() => _hanyaStokTersedia = false),
        ),
      );
    }

    return Padding(
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.hp(context, 2.0),
        ResponsiveHelper.wp(context, 4.3),
        0,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: _showFilterSheet,
                  style: OutlinedButton.styleFrom(
                    alignment: Alignment.centerLeft,
                    backgroundColor: Colors.white,
                    foregroundColor: Color(0xFF1E1E1E),
                    side: BorderSide(color: Colors.grey.shade300),
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 3.2),
                      vertical: ResponsiveHelper.hp(context, 1.3),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Row(
                    children: [
                      Icon(
                        Icons.tune_rounded,
                        color: primaryGreen,
                        size: ResponsiveHelper.sp(context, 19),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                      Text(
                        'Filter',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13),
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Spacer(),
                      if (_activeFilterCount > 0)
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: ResponsiveHelper.wp(context, 2),
                            vertical: ResponsiveHelper.hp(context, 0.3),
                          ),
                          decoration: BoxDecoration(
                            color: primaryGreen,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            '$_activeFilterCount',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 10),
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      SizedBox(width: ResponsiveHelper.wp(context, 1.5)),
                      Icon(
                        Icons.keyboard_arrow_down_rounded,
                        color: Colors.grey.shade600,
                      ),
                    ],
                  ),
                ),
              ),
              if (_activeFilterCount > 0) ...[
                SizedBox(width: ResponsiveHelper.wp(context, 2)),
                TextButton(
                  onPressed: () => setState(() {
                    _selectedKategoriId = null;
                    _minimumHarga = null;
                    _maksimumHarga = null;
                    _hanyaPromo = false;
                    _hanyaStokTersedia = false;
                  }),
                  child: Text(
                    'Reset',
                    style: TextStyle(
                      color: primaryGreen,
                      fontSize: ResponsiveHelper.sp(context, 12),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ],
          ),
          if (activeChips.isNotEmpty) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1)),
            Wrap(spacing: 8, runSpacing: 4, children: activeChips),
          ],
        ],
      ),
    );
  }

  Widget _buildActiveFilterChip(String label, VoidCallback onDeleted) {
    return InputChip(
      label: Text(label),
      onDeleted: onDeleted,
      backgroundColor: Color(0xFFEAF5E9),
      deleteIconColor: primaryGreen,
      side: BorderSide(color: Color(0xFFD4EAD2)),
      visualDensity: VisualDensity.compact,
      labelStyle: TextStyle(
        color: primaryGreen,
        fontSize: ResponsiveHelper.sp(context, 11),
        fontWeight: FontWeight.w600,
      ),
    );
  }

  InputDecoration _filterInputDecoration({
    String? labelText,
    bool currencyPrefix = false,
  }) {
    final border = OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: BorderSide(color: Colors.grey.shade300),
    );
    return InputDecoration(
      labelText: labelText,
      prefixText: currencyPrefix ? 'Rp ' : null,
      filled: true,
      fillColor: Color(0xFFF9FAF9),
      contentPadding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 3.2),
        vertical: ResponsiveHelper.hp(context, 1.2),
      ),
      border: border,
      enabledBorder: border,
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: primaryGreen, width: 1.5),
      ),
    );
  }

  Widget _buildFilterSectionHeading({
    required IconData icon,
    required String title,
  }) {
    return Row(
      children: [
        Container(
          width: 32,
          height: 32,
          decoration: BoxDecoration(
            color: Color(0xFFEAF4EA),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(
            icon,
            size: ResponsiveHelper.sp(context, 17),
            color: primaryGreen,
          ),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 2.5)),
        Text(
          title,
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 14),
            fontWeight: FontWeight.w700,
            color: Color(0xFF1E1E1E),
          ),
        ),
      ],
    );
  }

  Widget _buildPriceField(
    TextEditingController controller,
    String label,
    ValueChanged<String> onChanged,
  ) {
    return TextField(
      controller: controller,
      keyboardType: TextInputType.number,
      inputFormatters: [FilteringTextInputFormatter.digitsOnly],
      onChanged: onChanged,
      decoration: _filterInputDecoration(
        labelText: label,
        currencyPrefix: true,
      ),
    );
  }

  Widget _buildFilterSwitch({
    required IconData icon,
    required String title,
    required String subtitle,
    required bool value,
    required ValueChanged<bool> onChanged,
  }) {
    final borderRadius = BorderRadius.circular(14);

    return Material(
      color: Color(0xFFF7F9F7),
      borderRadius: borderRadius,
      child: InkWell(
        borderRadius: borderRadius,
        onTap: () => onChanged(!value),
        child: Padding(
          padding: EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 3),
            vertical: ResponsiveHelper.hp(context, 1),
          ),
          child: Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Icon(
                  icon,
                  size: ResponsiveHelper.sp(context, 18),
                  color: primaryGreen,
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 3)),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF1E1E1E),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.25)),
                    Text(
                      subtitle,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ],
                ),
              ),
              Switch(
                value: value,
                activeTrackColor: primaryGreen,
                onChanged: onChanged,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _showFilterSheet() async {
    FocusScope.of(context).unfocus();

    final minPriceController = TextEditingController(
      text: _minimumHarga?.toStringAsFixed(0) ?? '',
    );
    final maxPriceController = TextEditingController(
      text: _maksimumHarga?.toStringAsFixed(0) ?? '',
    );
    int? kategoriId =
        _kategoris.any((kategori) => kategori.id == _selectedKategoriId)
        ? _selectedKategoriId
        : null;
    bool onlyPromo = _hanyaPromo;
    bool onlyAvailable = _hanyaStokTersedia;
    String? priceError;

    _ShopFilterValues? result;
    ModalRoute<_ShopFilterValues>? sheetRoute;
    try {
      result = await showModalBottomSheet<_ShopFilterValues>(
        context: context,
        isScrollControlled: true,
        useSafeArea: true,
        backgroundColor: Colors.transparent,
        sheetAnimationStyle: const AnimationStyle(
          duration: Duration(milliseconds: 160),
          reverseDuration: Duration(milliseconds: 130),
        ),
        builder: (sheetContext) {
          sheetRoute = ModalRoute.of<_ShopFilterValues>(sheetContext);
          return StatefulBuilder(
            builder: (context, setModalState) {
              final keyboardInset = MediaQuery.viewInsetsOf(context).bottom;
              final availableHeight =
                  (MediaQuery.sizeOf(context).height - keyboardInset)
                      .clamp(0.0, MediaQuery.sizeOf(context).height)
                      .toDouble();

              Future<void> closeSheet([_ShopFilterValues? value]) async {
                FocusManager.instance.primaryFocus?.unfocus();
                await WidgetsBinding.instance.endOfFrame;
                if (!sheetContext.mounted) return;
                Navigator.of(sheetContext).pop(value);
              }

              return Padding(
                padding: EdgeInsets.only(bottom: keyboardInset),
                child: Container(
                  constraints: BoxConstraints(maxHeight: availableHeight * 0.9),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.vertical(
                      top: Radius.circular(22),
                    ),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Padding(
                        padding: EdgeInsets.only(
                          top: ResponsiveHelper.hp(context, 1),
                        ),
                        child: Container(
                          width: 36,
                          height: 4,
                          decoration: BoxDecoration(
                            color: Colors.grey.shade300,
                            borderRadius: BorderRadius.circular(4),
                          ),
                        ),
                      ),
                      Padding(
                        padding: EdgeInsets.fromLTRB(
                          ResponsiveHelper.wp(context, 4.3),
                          ResponsiveHelper.hp(context, 1.2),
                          ResponsiveHelper.wp(context, 2.1),
                          ResponsiveHelper.hp(context, 1),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    'Filter Produk',
                                    style: TextStyle(
                                      fontSize: ResponsiveHelper.sp(
                                        context,
                                        18,
                                      ),
                                      fontWeight: FontWeight.w800,
                                      color: Color(0xFF1E1E1E),
                                    ),
                                  ),
                                ),
                                TextButton(
                                  onPressed: () {
                                    setModalState(() {
                                      kategoriId = null;
                                      minPriceController.clear();
                                      maxPriceController.clear();
                                      onlyPromo = false;
                                      onlyAvailable = false;
                                      priceError = null;
                                    });
                                  },
                                  child: Text(
                                    'Reset',
                                    style: TextStyle(
                                      color: primaryGreen,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                                IconButton(
                                  onPressed: closeSheet,
                                  icon: Icon(Icons.close_rounded),
                                  color: Colors.grey.shade600,
                                  tooltip: 'Tutup',
                                  style: IconButton.styleFrom(
                                    backgroundColor: Color(0xFFF3F5F3),
                                  ),
                                ),
                              ],
                            ),
                            Padding(
                              padding: EdgeInsets.only(
                                left: ResponsiveHelper.wp(context, 0.5),
                              ),
                              child: Text(
                                'Atur hasil belanja sesuai kebutuhanmu',
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 12),
                                  color: Colors.grey.shade600,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      Divider(height: 1, color: Colors.grey.shade200),
                      Flexible(
                        child: SingleChildScrollView(
                          padding: EdgeInsets.fromLTRB(
                            ResponsiveHelper.wp(context, 4.3),
                            ResponsiveHelper.hp(context, 1.8),
                            ResponsiveHelper.wp(context, 4.3),
                            ResponsiveHelper.hp(context, 1.8),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _buildFilterSectionHeading(
                                icon: Icons.category_outlined,
                                title: 'Kategori',
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 1)),
                              DropdownButtonFormField<int?>(
                                key: ValueKey<int?>(kategoriId),
                                initialValue: kategoriId,
                                isExpanded: true,
                                hint: Text('Semua kategori'),
                                icon: Icon(
                                  Icons.keyboard_arrow_down_rounded,
                                  color: primaryGreen,
                                ),
                                decoration: _filterInputDecoration(),
                                items: [
                                  DropdownMenuItem<int?>(
                                    value: null,
                                    child: Text('Semua kategori'),
                                  ),
                                  ..._kategoris.map(
                                    (kategori) => DropdownMenuItem<int?>(
                                      value: kategori.id,
                                      child: Text(
                                        kategori.nama,
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                  ),
                                ],
                                onChanged: (value) {
                                  setModalState(() => kategoriId = value);
                                },
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 2)),
                              _buildFilterSectionHeading(
                                icon: Icons.payments_outlined,
                                title: 'Rentang Harga',
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 1)),
                              Row(
                                children: [
                                  Expanded(
                                    child: _buildPriceField(
                                      minPriceController,
                                      'Minimum',
                                      (_) {
                                        if (priceError != null) {
                                          setModalState(
                                            () => priceError = null,
                                          );
                                        }
                                      },
                                    ),
                                  ),
                                  SizedBox(
                                    width: ResponsiveHelper.wp(context, 3),
                                  ),
                                  Expanded(
                                    child: _buildPriceField(
                                      maxPriceController,
                                      'Maksimum',
                                      (_) {
                                        if (priceError != null) {
                                          setModalState(
                                            () => priceError = null,
                                          );
                                        }
                                      },
                                    ),
                                  ),
                                ],
                              ),
                              if (priceError != null) ...[
                                SizedBox(
                                  height: ResponsiveHelper.hp(context, 0.8),
                                ),
                                Text(
                                  priceError!,
                                  style: TextStyle(
                                    color: Colors.red.shade700,
                                    fontSize: ResponsiveHelper.sp(context, 11),
                                  ),
                                ),
                              ],
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 1.6),
                              ),
                              _buildFilterSwitch(
                                icon: Icons.local_offer_outlined,
                                title: 'Promo & diskon',
                                subtitle:
                                    'Tampilkan produk dengan diskon aktif',
                                value: onlyPromo,
                                onChanged: (value) =>
                                    setModalState(() => onlyPromo = value),
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 1)),
                              _buildFilterSwitch(
                                icon: Icons.inventory_2_outlined,
                                title: 'Stok tersedia',
                                subtitle:
                                    'Sembunyikan produk yang sedang habis',
                                value: onlyAvailable,
                                onChanged: (value) =>
                                    setModalState(() => onlyAvailable = value),
                              ),
                            ],
                          ),
                        ),
                      ),
                      Padding(
                        padding: EdgeInsets.fromLTRB(
                          ResponsiveHelper.wp(context, 4.3),
                          ResponsiveHelper.hp(context, 1),
                          ResponsiveHelper.wp(context, 4.3),
                          ResponsiveHelper.hp(context, 1.5) +
                              MediaQuery.paddingOf(context).bottom,
                        ),
                        child: SizedBox(
                          width: double.infinity,
                          height: ResponsiveHelper.hp(
                            context,
                            5.8,
                          ).clamp(46.0, 54.0),
                          child: ElevatedButton(
                            onPressed: () async {
                              final minimum = double.tryParse(
                                minPriceController.text,
                              );
                              final maximum = double.tryParse(
                                maxPriceController.text,
                              );
                              if (minimum != null &&
                                  maximum != null &&
                                  minimum > maximum) {
                                setModalState(() {
                                  priceError =
                                      'Harga minimum tidak boleh melebihi harga maksimum.';
                                });
                                return;
                              }
                              await closeSheet(
                                _ShopFilterValues(
                                  kategoriId: kategoriId,
                                  minimumHarga: minimum,
                                  maksimumHarga: maximum,
                                  hanyaPromo: onlyPromo,
                                  hanyaStokTersedia: onlyAvailable,
                                ),
                              );
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: primaryGreen,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              elevation: 0,
                            ),
                            child: Text(
                              'Terapkan Filter',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: ResponsiveHelper.sp(context, 14),
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          );
        },
      );
      await sheetRoute?.completed;
    } finally {
      minPriceController.dispose();
      maxPriceController.dispose();
    }

    final appliedFilters = result;
    if (appliedFilters == null || !mounted) return;
    setState(() {
      _selectedKategoriId = appliedFilters.kategoriId;
      _minimumHarga = appliedFilters.minimumHarga;
      _maksimumHarga = appliedFilters.maksimumHarga;
      _hanyaPromo = appliedFilters.hanyaPromo;
      _hanyaStokTersedia = appliedFilters.hanyaStokTersedia;
    });
  }

  Widget _buildRekomendasiList() {
    if (_isLoading) {
      return SizedBox(
        height: ResponsiveHelper.hp(context, 24.6).clamp(160.0, 240.0),
        child: Center(child: CircularProgressIndicator(color: primaryGreen)),
      );
    }

    final filteredBarangs = _filteredBarangs;
    if (filteredBarangs.isEmpty) {
      final emptyMessage = _searchController.text.trim().isNotEmpty
          ? _activeFilterCount > 0
                ? 'Coba ubah kata kunci atau filter yang dipilih.'
                : 'Coba gunakan kata kunci lain.'
          : _activeFilterCount > 0
          ? 'Coba ubah atau reset filter untuk melihat produk lainnya.'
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

    return GridView.builder(
      shrinkWrap: true,
      physics: NeverScrollableScrollPhysics(),
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
      ),
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        mainAxisExtent: _productCardHeight(context),
        mainAxisSpacing: ResponsiveHelper.hp(context, 1.5),
        crossAxisSpacing: ResponsiveHelper.wp(context, 2.7),
      ),
      itemCount: filteredBarangs.length,
      itemBuilder: (context, index) {
        return _buildRekomendasiCard(filteredBarangs[index]);
      },
    );
  }

  double _productCardWidth(BuildContext context) {
    final horizontalPadding = ResponsiveHelper.wp(context, 4.3) * 2;
    final columnSpacing = ResponsiveHelper.wp(context, 2.7);
    return (ResponsiveHelper.maxContentWidth(context) -
            horizontalPadding -
            columnSpacing) /
        2;
  }

  double _productImageHeight(BuildContext context) {
    return _productCardWidth(context) * 0.79;
  }

  double _productCardHeight(BuildContext context) {
    return _productImageHeight(context) + 140;
  }

  double _productButtonHeight(BuildContext context) {
    return ResponsiveHelper.hp(context, 3.3).clamp(30.0, 36.0);
  }

  Widget _buildRekomendasiCard(BarangModel barang) {
    final punya_diskon = barang.diskonAktif && barang.hargaDiskon != null;
    final tersedia = barang.stok > 0;
    final hasDasarPrice =
        barang.hargaDasar > 0 && barang.hargaDasar != barang.harga;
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
        // Keep card heights consistent so actions align within each grid row.
        width: double.infinity,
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
                      maxLines: 2,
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

class _ShopFilterValues {
  const _ShopFilterValues({
    required this.kategoriId,
    required this.minimumHarga,
    required this.maksimumHarga,
    required this.hanyaPromo,
    required this.hanyaStokTersedia,
  });

  final int? kategoriId;
  final double? minimumHarga;
  final double? maksimumHarga;
  final bool hanyaPromo;
  final bool hanyaStokTersedia;
}

class _ShopNavigationRequest {
  const _ShopNavigationRequest({required this.categoryId});

  final int? categoryId;
}
