import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:upgrader/upgrader.dart';
import '../../helpers/responsive_helper.dart';
import '../../helpers/location_helper.dart';
import '../../services/alamat_service.dart';
import '../../services/storage_service.dart';
import '../../services/barang_service.dart';
import '../../services/kategori_service.dart';
import '../../services/notification_service.dart';
import '../../services/notifikasi_promo_service.dart';
import '../../services/banner_service.dart';
import '../../models/barang_model.dart';
import '../../models/kategori_model.dart';
import 'pesanan_screen.dart';
import 'profile_screen.dart';
import 'detail_barang_screen.dart';
import 'favorit_screen.dart';
import 'cara_belanja_screen.dart';
import 'kotak_masuk_screen.dart';
import 'pemberitahuan_screen.dart';
import 'belanja_screen.dart';
import 'promo_screen.dart';
import 'member_detail_screen.dart';
import '../../helpers/cart_helper.dart';
import '../../providers/cart_provider.dart';
import '../../providers/user_provider.dart';
import '../../utils/member_tier.dart';

class CustomerHomeScreen extends StatefulWidget {
  const CustomerHomeScreen({Key? key}) : super(key: key);

  static final ValueNotifier<int> bottomNavIndex = ValueNotifier<int>(0);
  static final ValueNotifier<int> notifRefreshTrigger = ValueNotifier<int>(0);

  @override
  State<CustomerHomeScreen> createState() => _CustomerHomeScreenState();
}

class _CustomerHomeScreenState extends State<CustomerHomeScreen>
    with WidgetsBindingObserver {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color darkGreen = Color(0xFF1A6B17);
  static const Color lightGreen = Color(0xFF3DAA35);

  final StorageService _storageService = StorageService();
  final _searchController = TextEditingController();
  final FocusNode _searchFocus = FocusNode();

  int _selectedIndex = CustomerHomeScreen.bottomNavIndex.value;
  String _userName = '';
  String _token = '';
  dynamic _memberSince;
  String _locationName = 'Mencari lokasi...';

  List<BarangModel> _barangs = [];
  List<KategoriModel> _kategoris = [];
  int? _selectedKategoriId;

  bool _isLoading = true;
  bool _isLoadingLokasi = true;
  bool _searchFocused = false;

  int _unreadNotifCount = 0;

  List<dynamic> _dynamicBanners = [];
  bool _isLoadingBanners = true;
  Timer? _bannerAutoSlideTimer;
  Timer? _dataPollingTimer;
  int _currentBanner = 0;
  late PageController _bannerController;
  int _bannerPageIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _checkAndRequestPermissions();
    });
    _bannerController = PageController();
    _loadUserData().then((_) => _startDataPolling());

    CustomerHomeScreen.bottomNavIndex.addListener(_handleBottomNavIndexChanged);
    CustomerHomeScreen.notifRefreshTrigger.addListener(
      _onNotifRefreshTriggered,
    );

    _searchFocus.addListener(() {
      setState(() => _searchFocused = _searchFocus.hasFocus);
    });
  }

  Future<void> _checkAndRequestPermissions() async {
    final prefs = await SharedPreferences.getInstance();
    final alreadyPrompted =
        prefs.getBool('trolia_pre_permission_shown') ?? false;
    if (alreadyPrompted) return;

    if (!mounted) return;
    final userAgreed = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext dialogContext) {
        return AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: const Text("Izin Akses Aplikasi"),
          content: const Text(
            "Aplikasi Trolia membutuhkan beberapa izin akses agar dapat berfungsi optimal:\n\n"
            "• Lokasi: Untuk menentukan alamat pengiriman & estimasi ongkos kirim.\n"
            "• Kamera: Untuk mengambil foto profil & foto toko mitra.\n"
            "• Notifikasi: Untuk menerima pembaruan status pesanan & informasi promo.",
          ),
          actions: [
            TextButton(
              child: const Text(
                "Setuju & Lanjutkan",
                style: TextStyle(fontWeight: FontWeight.bold),
              ),
              onPressed: () => Navigator.of(dialogContext).pop(true),
            ),
          ],
        );
      },
    );

    if (userAgreed == true) {
      await prefs.setBool('trolia_pre_permission_shown', true);
      await [
        Permission.location,
        Permission.camera,
        Permission.notification,
      ].request();
    }
  }

  @override
  void didUpdateWidget(covariant CustomerHomeScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    setState(() {
      _selectedKategoriId = null;
      _searchController.clear();
    });
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_selectedKategoriId != null) {
      setState(() {
        _selectedKategoriId = null;
        _searchController.clear();
      });
    }
  }

  @override
  void dispose() {
    _bannerAutoSlideTimer?.cancel();
    _dataPollingTimer?.cancel();
    CustomerHomeScreen.bottomNavIndex.removeListener(
      _handleBottomNavIndexChanged,
    );
    CustomerHomeScreen.notifRefreshTrigger.removeListener(
      _onNotifRefreshTriggered,
    );
    _searchController.dispose();
    _bannerController.dispose();
    _searchFocus.dispose();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _loadLocation();
      _startDataPolling();
      _refreshDataSilently();
      _fetchUnreadNotifCount();
    } else if (state == AppLifecycleState.paused) {
      _dataPollingTimer?.cancel();
    }
  }

  void _handleBottomNavIndexChanged() {
    final newIndex = CustomerHomeScreen.bottomNavIndex.value;
    setState(() {
      _selectedIndex = newIndex;
      _selectedKategoriId = null;
      _searchController.clear();
    });
    // Refresh lokasi setiap kali user kembali ke tab Beranda
    if (newIndex == 0) {
      _loadLocation();
    }
  }

  void _onNotifRefreshTriggered() {
    _fetchUnreadNotifCount();
  }

  Future<void> _loadUserData() async {
    try {
      final token = await _storageService.getToken();
      final userName = await _storageService.getUsername();
      final userEmail = await _storageService
          .getEmail(); // pakai email sebagai userId unik
      final userId = userEmail ?? token ?? 'guest';
      final savedUser = context.read<UserProvider>().user;

      setState(() {
        _token = token ?? '';
        _userName = userName ?? 'User';
        _memberSince = savedUser?['created_at'];
      });

      // Set user aktif di CartProvider agar keranjang tidak bocor antar akun
      if (context.mounted) {
        await Provider.of<CartProvider>(context, listen: false).setUser(userId);
      }

      await Future.wait([
        _fetchBarangs(),
        _fetchKategoris(),
        _fetchUnreadNotifCount(),
        _fetchBanners(),
        _loadLocation(),
      ]);
    } catch (e) {
      // ignore silently
    }
  }

  Future<void> _fetchUnreadNotifCount() async {
    try {
      final token = _token.isNotEmpty
          ? _token
          : (await _storageService.getToken() ?? '');

      final results = await Future.wait([
        NotifikasiPromoService.getNotifikasiPromo(token),
        NotificationService.getNotifications(token),
      ]);

      final promoList = results[0];
      final infoList = results[1];

      final unreadPromo = promoList.where((n) => n['is_read'] != true).length;
      final unreadInfo = infoList.where((n) => n['is_read'] != true).length;

      if (!mounted) return;
      setState(() {
        _unreadNotifCount = unreadPromo + unreadInfo;
      });
    } catch (e) {
      print('DEBUG _fetchUnreadNotifCount ERROR: $e');
    }
  }

  Future<void> _navigateToPemberitahuan() async {
    await Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => const PemberitahuanScreen()));
    _fetchUnreadNotifCount();
  }

  Future<void> _loadLocation() async {
    setState(() => _isLoadingLokasi = true);
    try {
      if (_token.isNotEmpty) {
        final result = await AlamatService().getAlamatList(_token);
        List<dynamic> alamatList = [];
        if (result['body'] is List) {
          alamatList = result['body'] as List;
        } else if (result['data'] is List) {
          alamatList = result['data'] as List;
        }

        if (alamatList.isNotEmpty) {
          // Kalau hanya 1 alamat, otomatis pakai alamat itu
          // Kalau lebih dari 1, cari yang utama
          dynamic alamatDipilih;
          if (alamatList.length == 1) {
            alamatDipilih = alamatList.first;
          } else {
            alamatDipilih = alamatList.firstWhere(
              (a) => a['is_utama'] == 1 || a['is_utama'] == true,
              orElse: () => alamatList.first,
            );
          }

          final alamatLengkap =
              alamatDipilih['alamat_lengkap'] as String? ?? '';
          final displayAlamat = alamatLengkap.contains(',')
              ? alamatLengkap.split(',').first.trim()
              : alamatLengkap;

          if (!mounted) return;
          setState(() {
            _locationName = displayAlamat.isNotEmpty
                ? displayAlamat
                : 'Alamat Saya';
            _isLoadingLokasi = false;
          });
          return;
        }
      }
    } catch (e) {
      // fallback ke GPS
    }

    // Fallback: belum ada alamat, pakai GPS
    final cityName = await LocationHelper.getCurrentCityName();
    if (!mounted) return;
    setState(() {
      _locationName = cityName;
      _isLoadingLokasi = false;
    });
  }

  Future<void> _fetchBarangs({bool silent = false}) async {
    try {
      if (!silent) setState(() => _isLoading = true);
      final List<dynamic> barangList = await BarangService.getBarangs(_token);
      final barangs = barangList
          .map((item) => BarangModel.fromJson(item as Map<String, dynamic>))
          .toList();
      barangs.sort((a, b) {
        final aDiskon = a.diskonAktif ? 0 : 1;
        final bDiskon = b.diskonAktif ? 0 : 1;
        return aDiskon.compareTo(bDiskon);
      });
      if (!mounted) return;
      setState(() {
        _barangs = barangs;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      if (!silent) setState(() => _isLoading = false);
    }
  }

  Future<void> _fetchKategoris() async {
    try {
      final List<dynamic> kategoriList = await KategoriService.getKategoris(
        _token,
      );
      setState(() {
        _kategoris = kategoriList
            .map((item) => KategoriModel.fromJson(item as Map<String, dynamic>))
            .toList();
      });
    } catch (e) {
      // ignore
    }
  }

  Future<void> _fetchBanners() async {
    try {
      final token = _token.isNotEmpty
          ? _token
          : (await _storageService.getToken() ?? '');
      final results = await BannerService.getBanners(token);
      if (!mounted) return;

      final previousLength = _dynamicBanners.length;
      final length = results.length;

      // Hanya buat ulang PageController jika sebelumnya kosong (pertama kali
      // load) atau jumlah banner berubah, agar posisi slide & auto-slide
      // timer tidak ter-reset setiap kali polling data terjadi
      final needsControllerReset = previousLength == 0 && length > 0;

      if (needsControllerReset) {
        final startPage = 1000 * length;
        _bannerController.dispose();
        _bannerController = PageController(initialPage: startPage);
        _bannerPageIndex = startPage;
      }

      setState(() {
        _dynamicBanners = results;
        _isLoadingBanners = false;
        if (needsControllerReset) {
          _currentBanner = 0;
        }
      });

      if (needsControllerReset) {
        _startBannerAutoSlide();
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoadingBanners = false;
      });
    }
  }

  void _startDataPolling() {
    _dataPollingTimer?.cancel();
    _dataPollingTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      _refreshDataSilently();
    });
  }

  Future<void> _refreshDataSilently() async {
    try {
      await Future.wait([
        _fetchBarangs(silent: true),
        _fetchKategoris(),
        _fetchBanners(),
        _fetchUnreadNotifCount(),
      ]);
    } catch (e) {
      // Gagal polling, biarkan saja, coba lagi di polling berikutnya
    }
  }

  void _startBannerAutoSlide() {
    _bannerAutoSlideTimer?.cancel();
    if (_dynamicBanners.length <= 1) return;

    _bannerAutoSlideTimer = Timer.periodic(const Duration(seconds: 4), (timer) {
      if (!mounted || !_bannerController.hasClients) return;
      _bannerPageIndex++;
      _bannerController.animateToPage(
        _bannerPageIndex,
        duration: const Duration(milliseconds: 600),
        curve: Curves.easeInOutCubic,
      );
    });
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (match) => '.')}';
  }

  void _addToCart(BarangModel barang) {
    handleTambahKeranjang(context, barang);
  }

  List<BarangModel> get _filteredBarangs {
    final keyword = _searchController.text.trim().toLowerCase();
    final barangs = _barangs.where((b) {
      final matchKategori =
          _selectedKategoriId == null ||
          b.kategoriBarangId == _selectedKategoriId;
      final matchSearch =
          keyword.isEmpty || b.nama.toLowerCase().contains(keyword);
      return matchKategori && matchSearch;
    }).toList();

    barangs.sort((a, b) {
      final salesComparison = b.jumlahTerjual.compareTo(a.jumlahTerjual);
      if (salesComparison != 0) return salesComparison;

      final discountComparison = (a.diskonAktif ? 0 : 1).compareTo(
        b.diskonAktif ? 0 : 1,
      );
      if (discountComparison != 0) return discountComparison;

      return a.nama.compareTo(b.nama);
    });

    return barangs;
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Color(0xFFF5F5F5),
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: UpgradeAlert(
        upgrader: Upgrader(),
        dialogStyle: UpgradeDialogStyle.material,
        barrierDismissible: false,
        shouldPopScope: () => false,
        showIgnore: false,
        showLater: true,
        child: Scaffold(
          backgroundColor: const Color(0xFFF5F5F5),
          body: _buildBody(),
          bottomNavigationBar: _buildBottomNav(),
        ),
      ),
    );
  }

  Widget _buildBody() {
    switch (_selectedIndex) {
      case 0:
        return _buildHomeTab();
      case 3:
        return const PesananScreen();
      case 4:
        return const ProfileScreen();
      case 2:
        return const BelanjaScreen();
      case 1:
        return const PromoScreen();
      default:
        return _buildHomeTab();
    }
  }

  Widget _buildPlaceholderTab(String label, IconData icon) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon, size: 64, color: Colors.grey.shade300),
          const SizedBox(height: 12),
          Text(
            'Halaman $label segera hadir',
            style: TextStyle(
              fontSize: 14,
              color: Colors.grey.shade500,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  // ══════════════════════════════════════
  // HOME TAB
  // ══════════════════════════════════════
  Widget _buildHomeTab() {
    final bestSellerBarangs = _filteredBarangs.take(2).toList();
    final emptyMessage = _searchController.text.trim().isNotEmpty
        ? 'Coba gunakan kata kunci lain.'
        : _selectedKategoriId != null
        ? 'Coba pilih kategori lain atau lihat semua produk.'
        : 'Produk akan segera tersedia. Silakan coba lagi nanti.';

    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: () async {
        await Future.wait([
          _fetchBarangs(),
          _fetchKategoris(),
          _loadLocation(),
          _fetchUnreadNotifCount(),
          _fetchBanners(),
        ]);
      },
      child: CustomScrollView(
        physics: const ClampingScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(child: _buildHeader()),
          SliverToBoxAdapter(child: _buildMemberTierBanner()),
          SliverToBoxAdapter(child: _buildBannerCarousel()),
          SliverToBoxAdapter(child: _buildKategoriSection()),
          SliverToBoxAdapter(child: _buildProdukSectionHeader()),
          _isLoading
              ? const SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: Padding(
                      padding: EdgeInsets.only(top: 40),
                      child: CircularProgressIndicator(color: primaryGreen),
                    ),
                  ),
                )
              : bestSellerBarangs.isEmpty
              ? SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.only(top: 40, bottom: 80),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.inventory_2_outlined,
                            size: 56,
                            color: Colors.grey.shade300,
                          ),
                          const SizedBox(height: 10),
                          Text(
                            'Belum ada produk yang cocok',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 14,
                              color: Colors.grey.shade700,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 28),
                            child: Text(
                              emptyMessage,
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 12,
                                color: Colors.grey.shade500,
                                height: 1.4,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                )
              : SliverToBoxAdapter(
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                    child: GridView.builder(
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: 2,
                        mainAxisExtent: _productCardHeight(context),
                        mainAxisSpacing: 12,
                        crossAxisSpacing: 10,
                      ),
                      itemCount: bestSellerBarangs.length,
                      itemBuilder: (context, index) =>
                          _buildBarangCard(bestSellerBarangs[index]),
                    ),
                  ),
                ),
        ],
      ),
    );
  }

  // ══════════════════════════════════════
  // HEADER
  // ══════════════════════════════════════
  Widget _buildHeader() {
    return Container(
      width: double.infinity,
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [
            Color(0xFF2A8A26),
            Color(0xFF3DAA35),
            Color(0xFFB8DDB6),
            Color(0xFFFFFFFF),
          ],
          stops: [0.0, 0.50, 0.78, 1.0],
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4),
              MediaQuery.of(context).padding.top + 12,
              ResponsiveHelper.wp(context, 4),
              0,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: GestureDetector(
                        onTap: () {
                          Navigator.of(context)
                              .push(
                                MaterialPageRoute(
                                  builder: (_) => const CaraBelanjaScreen(),
                                ),
                              )
                              .then((_) => _loadLocation());
                        },
                        child: Row(
                          children: [
                            const Icon(
                              Icons.location_on_rounded,
                              color: Colors.white,
                              size: 18,
                            ),
                            const SizedBox(width: 4),
                            Flexible(
                              child: _isLoadingLokasi
                                  ? const SizedBox(
                                      width: 80,
                                      child: LinearProgressIndicator(
                                        color: Colors.white,
                                        backgroundColor: Colors.white24,
                                        minHeight: 3,
                                      ),
                                    )
                                  : Text(
                                      _locationName,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 14,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                            ),
                            const SizedBox(width: 2),
                            const Icon(
                              Icons.keyboard_arrow_down_rounded,
                              color: Colors.white,
                              size: 18,
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    _headerIcon(
                      Icons.favorite_border_rounded,
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const FavoritScreen(),
                          ),
                        );
                      },
                    ),
                    const SizedBox(width: 16),
                    _headerIconBadge(
                      Icons.notifications_none_rounded,
                      showDot: _unreadNotifCount > 0,
                      onTap: _navigateToPemberitahuan,
                    ),
                    const SizedBox(width: 16),
                    buildKeranjangIcon(context),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  'Halo, $_userName \u{1F44B}',
                  style: TextStyle(
                    color: Colors.white.withOpacity(0.9),
                    fontSize: 12.5,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 14),
              ],
            ),
          ),
          Padding(
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4),
              0,
              ResponsiveHelper.wp(context, 4),
              20,
            ),
            child: _buildSearchBar(),
          ),
        ],
      ),
    );
  }

  Widget _headerIcon(IconData icon, {required VoidCallback onTap}) {
    return GestureDetector(
      onTap: onTap,
      child: Icon(icon, color: Colors.white, size: 22),
    );
  }

  Widget _headerIconBadge(
    IconData icon, {
    required VoidCallback onTap,
    required bool showDot,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Icon(icon, color: Colors.white, size: 22),
          if (showDot)
            Positioned(
              top: -2,
              right: -2,
              child: Container(
                width: 8,
                height: 8,
                decoration: const BoxDecoration(
                  color: Color(0xFFFF6B00),
                  shape: BoxShape.circle,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildSearchBar() {
    return AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      height: 48,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: _searchFocused
                ? primaryGreen.withOpacity(0.18)
                : Colors.black.withOpacity(0.08),
            blurRadius: _searchFocused ? 12 : 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: _searchFocused
              ? primaryGreen.withOpacity(0.5)
              : Colors.transparent,
          width: 1.5,
        ),
      ),
      child: Row(
        children: [
          const SizedBox(width: 14),
          Icon(
            Icons.search_rounded,
            color: _searchFocused ? primaryGreen : Colors.grey.shade400,
            size: 20,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Theme(
              data: Theme.of(context).copyWith(
                textSelectionTheme: const TextSelectionThemeData(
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
                style: const TextStyle(
                  fontSize: 13.5,
                  color: Color(0xFF1E1E1E),
                  fontWeight: FontWeight.w500,
                ),
                decoration: InputDecoration(
                  hintText: 'Cari produk kebutuhan Anda...',
                  hintStyle: TextStyle(
                    color: Colors.grey.shade400,
                    fontSize: 13,
                    fontWeight: FontWeight.w400,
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
                padding: const EdgeInsets.symmetric(horizontal: 12),
                child: Container(
                  width: 18,
                  height: 18,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.close_rounded,
                    color: Colors.white,
                    size: 12,
                  ),
                ),
              ),
            )
          else
            const SizedBox(width: 14),
        ],
      ),
    );
  }

  Widget _buildMemberTierBanner() {
    final tier = context.watch<UserProvider>().memberTier;
    final theme = getMemberTierTheme(tier);
    final themeText = theme['text'] as Color;
    final themeStart = theme['bgStart'] as Color;
    final themeEnd = theme['bgEnd'] as Color;

    return GestureDetector(
      onTap: () {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => MemberDetailScreen(
              memberTier: tier,
              userName: _userName,
              memberSince: _memberSince,
            ),
          ),
        );
      },
      child: Container(
        margin: const EdgeInsets.fromLTRB(16, 8, 16, 8),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [themeStart, themeEnd],
            transform: const GradientRotation(135 * 3.141592653589793 / 180),
          ),
          borderRadius: BorderRadius.circular(999),
        ),
        child: Row(
          children: [
            Container(
              width: 24,
              height: 24,
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.2),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(
                Icons.emoji_events_rounded,
                color: themeText,
                size: 15,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Member ${getMemberTierLabel(tier)}',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: themeText,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    'Harga spesial di setiap produk',
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w500,
                      color: themeText.withOpacity(0.82),
                    ),
                  ),
                ],
              ),
            ),
            Icon(Icons.arrow_forward_ios_rounded, color: themeText, size: 12),
          ],
        ),
      ),
    );
  }

  // ══════════════════════════════════════
  // BANNER CAROUSEL
  // ══════════════════════════════════════
  // FIX: rasio lebar:tinggi banner. Sebelumnya tinggi di-hardcode 150px
  // sementara lebar mengikuti layar (via margin proporsional) — di tablet
  // ini bikin banner jadi sangat lebar tapi tetap pendek, rasio jadi rusak.
  // Dengan AspectRatio, tinggi otomatis ikut lebar secara proporsional di
  // device manapun. Nilai 2.6 dipilih supaya tinggi di HP ukuran biasa
  // (~390 lebar layar) mendekati tinggi 150px yang lama.
  static const double _kBannerAspectRatio = 2.6;

  Widget _buildBannerCarousel() {
    if (_isLoadingBanners) {
      return Container(
        margin: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 4),
        ),
        decoration: BoxDecoration(
          color: Colors.grey.shade200,
          borderRadius: BorderRadius.circular(16),
        ),
        // FIX: skeleton loading sekarang pakai rasio yang SAMA dengan
        // banner asli, supaya tidak ada "lompatan" tinggi saat banner
        // selesai dimuat.
        child: AspectRatio(
          aspectRatio: _kBannerAspectRatio,
          child: const Center(
            child: CircularProgressIndicator(
              color: primaryGreen,
              strokeWidth: 2,
            ),
          ),
        ),
      );
    }

    if (_dynamicBanners.isEmpty) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(0, 4, 0, 4),
      child: Column(
        children: [
          AspectRatio(
            aspectRatio: _kBannerAspectRatio,
            child: PageView.builder(
              controller: _bannerController,
              itemCount: _dynamicBanners.isEmpty
                  ? 0
                  : 100000 * _dynamicBanners.length,
              onPageChanged: (i) {
                _bannerPageIndex = i;
                setState(() => _currentBanner = i % _dynamicBanners.length);
                _startBannerAutoSlide();
              },
              itemBuilder: (context, index) {
                final realIndex = index % _dynamicBanners.length;
                final banner =
                    _dynamicBanners[realIndex] as Map<String, dynamic>;
                final gambar = banner['gambar'] as String?;
                return Container(
                  margin: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 4),
                  ),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(18),
                    color: Colors.white,
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.10),
                        blurRadius: 14,
                        offset: const Offset(0, 6),
                      ),
                    ],
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: gambar != null && gambar.isNotEmpty
                      ? Image.network(
                          gambar,
                          fit: BoxFit.cover,
                          width: double.infinity,
                          loadingBuilder: (context, child, progress) {
                            if (progress == null) return child;
                            return const Center(
                              child: CircularProgressIndicator(
                                color: primaryGreen,
                                strokeWidth: 2,
                              ),
                            );
                          },
                          errorBuilder: (_, __, ___) => Center(
                            child: Icon(
                              Icons.image_not_supported_outlined,
                              size: 32,
                              color: Colors.grey.shade400,
                            ),
                          ),
                        )
                      : Center(
                          child: Icon(
                            Icons.image_outlined,
                            size: 32,
                            color: Colors.grey.shade400,
                          ),
                        ),
                );
              },
            ),
          ),
          if (_dynamicBanners.length > 1) ...[
            const SizedBox(height: 10),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(_dynamicBanners.length, (i) {
                final active = i == _currentBanner;
                return AnimatedContainer(
                  duration: const Duration(milliseconds: 250),
                  margin: const EdgeInsets.symmetric(horizontal: 3),
                  width: active ? 18 : 6,
                  height: 6,
                  decoration: BoxDecoration(
                    color: active ? primaryGreen : Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(3),
                  ),
                );
              }),
            ),
          ],
        ],
      ),
    );
  }

  // ══════════════════════════════════════
  // SECTION KATEGORI
  // ══════════════════════════════════════
  Widget _buildKategoriSection() {
    if (_kategoris.isEmpty) return const SizedBox.shrink();

    final visibleKategori = _kategoris.take(7).toList();
    final showAllTile = _kategoris.length > 7;

    return Padding(
      padding: const EdgeInsets.only(top: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 4),
            ),
            child: const Text(
              'Kategori',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: Color(0xFF1E1E1E),
              ),
            ),
          ),
          const SizedBox(height: 12),
          GridView.builder(
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 4),
            ),
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 4,
              mainAxisExtent: 102,
              mainAxisSpacing: 8,
              crossAxisSpacing: 4,
            ),
            itemCount: visibleKategori.length + (showAllTile ? 1 : 0),
            itemBuilder: (context, index) {
              if (index < visibleKategori.length) {
                return _buildCategoryItem(visibleKategori[index]);
              }

              return GestureDetector(
                onTap: _showAllCategories,
                behavior: HitTestBehavior.opaque,
                child: Column(
                  children: [
                    Container(
                      width: 64,
                      height: 64,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEAF5E9),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFB8DDB6)),
                      ),
                      child: const Icon(
                        Icons.grid_view_rounded,
                        color: primaryGreen,
                        size: 27,
                      ),
                    ),
                    const SizedBox(height: 5),
                    const Text(
                      'Lihat Semua',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: primaryGreen,
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  void _showAllCategories() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: Colors.transparent,
      builder: (sheetContext) => Container(
        height: MediaQuery.sizeOf(sheetContext).height * 0.78,
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 18, 12, 12),
              child: Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Semua Kategori',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF1E1E1E),
                      ),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(sheetContext),
                    icon: const Icon(Icons.close_rounded),
                    color: Colors.grey,
                    tooltip: 'Tutup',
                  ),
                ],
              ),
            ),
            Expanded(
              child: GridView.builder(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 4),
                  4,
                  ResponsiveHelper.wp(context, 4),
                  20,
                ),
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: 4,
                  mainAxisExtent: 102,
                  mainAxisSpacing: 8,
                  crossAxisSpacing: 4,
                ),
                itemCount: _kategoris.length,
                itemBuilder: (_, index) {
                  final kategori = _kategoris[index];
                  return _buildCategoryItem(
                    kategori,
                    onTap: () {
                      setState(() => _selectedKategoriId = kategori.id);
                      Navigator.pop(sheetContext);
                    },
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCategoryItem(KategoriModel kategori, {VoidCallback? onTap}) {
    final bool isSelected = _selectedKategoriId == kategori.id;
    final String? gambarUrl = kategori.gambar;

    return GestureDetector(
      onTap:
          onTap ??
          () => setState(
            () => _selectedKategoriId = isSelected ? null : kategori.id,
          ),
      child: Column(
        children: [
          Container(
            width: 64,
            height: 64,
            decoration: BoxDecoration(
              color: isSelected ? primaryGreen.withOpacity(0.1) : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color: isSelected ? primaryGreen : const Color(0xFFE0EFE0),
                width: isSelected ? 2 : 1,
              ),
            ),
            child: gambarUrl != null && gambarUrl.isNotEmpty
                ? ClipRRect(
                    borderRadius: BorderRadius.circular(11),
                    child: Image.network(
                      gambarUrl,
                      fit: BoxFit.contain,
                      errorBuilder: (_, __, ___) => const Icon(
                        Icons.category_rounded,
                        color: Colors.grey,
                        size: 28,
                      ),
                    ),
                  )
                : const Icon(
                    Icons.category_rounded,
                    color: Colors.grey,
                    size: 28,
                  ),
          ),
          const SizedBox(height: 5),
          Text(
            kategori.nama,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 10,
              fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
              color: isSelected ? primaryGreen : const Color(0xFF1E1E1E),
            ),
          ),
        ],
      ),
    );
  }

  // ══════════════════════════════════════
  // SECTION PRODUK HEADER
  // ══════════════════════════════════════
  Widget _buildProdukSectionHeader() {
    final selectedKategori = _selectedKategoriId == null
        ? null
        : _kategoris.firstWhere(
            (k) => k.id == _selectedKategoriId,
            orElse: () => _kategoris.first,
          );

    return Padding(
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4),
        18,
        ResponsiveHelper.wp(context, 4),
        10,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  selectedKategori != null
                      ? selectedKategori.nama
                      : 'Pilihan Untukmu',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF1E1E1E),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              GestureDetector(
                onTap: () => CustomerHomeScreen.bottomNavIndex.value = 2,
                behavior: HitTestBehavior.opaque,
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      'Lihat Semua Produk',
                      style: TextStyle(
                        fontSize: 11,
                        color: primaryGreen,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    SizedBox(width: 2),
                    Icon(
                      Icons.chevron_right_rounded,
                      color: primaryGreen,
                      size: 17,
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (_selectedKategoriId != null)
            GestureDetector(
              onTap: () => setState(() => _selectedKategoriId = null),
              child: const Padding(
                padding: EdgeInsets.only(top: 5),
                child: Text(
                  'Reset filter',
                  style: TextStyle(
                    fontSize: 12,
                    color: primaryGreen,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  // ══════════════════════════════════════
  // CARD PRODUK — KONSISTEN dengan belanja_screen
  // gambar: 110px | padding: 6 | tombol: 26px | total: 210px
  // ══════════════════════════════════════
  // FIX: ukuran card produk sebelumnya hardcode (width 140, image height
  // 110, button height 26, font fixed px) — gak menyesuaikan device sama
  // sekali. Sekarang dihitung dari ResponsiveHelper supaya proporsional:
  // di HP kecil sedikit lebih ramping, di HP besar/tablet sedikit lebih
  // lega, tapi tetap di-clamp biar gak jadi terlalu kecil/besar.
  double _productCardWidth(BuildContext context) {
    return ResponsiveHelper.wp(context, 44).clamp(128.0, 170.0);
  }

  double _productImageHeight(BuildContext context) {
    // Rasio gambar mengikuti lebar card (mendekati rasio asli 140:110).
    return _productCardWidth(context) * 0.79;
  }

  double _productCardHeight(BuildContext context) {
    // Tinggi gambar + tinggi konten (nama, stok, harga, tombol) + padding.
    // Ada buffer ekstra supaya tetap aman kalau font sedikit membesar akibat
    // pengaturan ukuran teks sistem (aksesibilitas) di device user.
    return _productImageHeight(context) + 124;
  }

  double _productButtonHeight(BuildContext context) {
    return ResponsiveHelper.hp(context, 3.3).clamp(30.0, 36.0);
  }

  Widget _buildBarangCard(BarangModel barang) {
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
        width: cardWidth,
        margin: const EdgeInsets.only(right: 10),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Colors.grey.shade100, width: 1),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 6,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Stack(
              children: [
                ClipRRect(
                  borderRadius: const BorderRadius.vertical(
                    top: Radius.circular(12),
                  ),
                  child: SizedBox(
                    height: imageHeight,
                    width: double.infinity,
                    child: Container(
                      color: const Color(0xFFF7FAF7),
                      child: barang.foto != null && barang.foto!.isNotEmpty
                          ? Image.network(
                              barang.foto!,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) {
                                return Icon(
                                  Icons.image_not_supported_outlined,
                                  size: 28,
                                  color: Colors.grey.shade300,
                                );
                              },
                            )
                          : Icon(
                              Icons.inventory_2_outlined,
                              size: 28,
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
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE53935),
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
                padding: const EdgeInsets.fromLTRB(8, 6, 8, 6),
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
                        color: const Color(0xFF1E1E1E),
                      ),
                    ),
                    const SizedBox(height: 1),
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
                    const SizedBox(height: 4),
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
                    const Spacer(),
                    SizedBox(
                      width: double.infinity,
                      height: buttonHeight,
                      child: ElevatedButton(
                        onPressed: tersedia ? () => _addToCart(barang) : null,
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

  Widget _buildBottomNav() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.07),
            blurRadius: 12,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        bottom: true,
        child: SizedBox(
          height: 60,
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              _navItem(0, Icons.home_outlined, Icons.home_rounded, 'Beranda'),
              _navItem(
                1,
                Icons.local_offer_outlined,
                Icons.local_offer_rounded,
                'Promo',
              ),
              _navItem(
                2,
                Icons.storefront_outlined,
                Icons.storefront_rounded,
                'Belanja',
              ),
              _navItem(
                3,
                Icons.receipt_long_outlined,
                Icons.receipt_long_rounded,
                'Pesanan',
              ),
              _navItem(
                4,
                Icons.person_outline_rounded,
                Icons.person_rounded,
                'Akun',
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _navItem(
    int index,
    IconData iconOutline,
    IconData iconFilled,
    String label,
  ) {
    final isActive = _selectedIndex == index;
    return Expanded(
      child: GestureDetector(
        onTap: () {
          if (index == 0 && _selectedIndex == 0) {
            setState(() {
              _selectedKategoriId = null;
              _searchController.clear();
            });
          } else {
            setState(() => _selectedIndex = index);
            CustomerHomeScreen.bottomNavIndex.value = index;
          }
        },
        behavior: HitTestBehavior.opaque,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              isActive ? iconFilled : iconOutline,
              color: isActive ? primaryGreen : Colors.grey.shade400,
              size: 22,
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
                color: isActive ? primaryGreen : Colors.grey.shade400,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
