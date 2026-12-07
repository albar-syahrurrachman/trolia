import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:trolia_mobile/helpers/error_message_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../services/notification_service.dart';
import '../../services/storage_service.dart';
import '../../services/notifikasi_promo_service.dart';
import '../../services/pesanan_service.dart';
import '../../models/pesanan_model.dart';
import 'customer_home_screen.dart';
import 'detail_pesanan_screen.dart';

class PemberitahuanScreen extends StatefulWidget {
  final int initialTabIndex;

  const PemberitahuanScreen({Key? key, this.initialTabIndex = 0}) : super(key: key);

  @override
  State<PemberitahuanScreen> createState() => _PemberitahuanScreenState();
}

class _PemberitahuanScreenState extends State<PemberitahuanScreen>
    with SingleTickerProviderStateMixin {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color pageBackground = Color(0xFFF5F6F8);
  late TabController _tabController;
  int _activeTabIndex = 0;

  bool _isLoadingPromo = true;
  bool _hasErrorPromo = false;
  String _errorMessagePromo = '';
  List<dynamic> _promoNotifications = [];

  bool _isLoadingInfo = true;
  bool _hasErrorInfo = false;
  String _errorMessageInfo = '';
  List<dynamic> _infoNotifications = [];

  void _handleTabChange() {
    if (!_tabController.indexIsChanging) {
      setState(() {
        _activeTabIndex = _tabController.index;
      });
    }
  }

  @override
  void initState() {
    super.initState();
    _tabController = TabController(
      length: 2,
      vsync: this,
      initialIndex: widget.initialTabIndex,
    );
    _tabController.addListener(_handleTabChange);
    _loadPromoNotifications();
    _loadInfoNotifications();
  }

  @override
  void dispose() {
    _tabController.removeListener(_handleTabChange);
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadPromoNotifications() async {
    setState(() {
      _isLoadingPromo = true;
      _hasErrorPromo = false;
    });
    try {
      final token = await StorageService().getToken() ?? '';
      final results = await NotifikasiPromoService.getNotifikasiPromo(token);
      setState(() {
        _promoNotifications = results;
        _isLoadingPromo = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _hasErrorPromo = true;
        _errorMessagePromo = friendlyErrorMessage(e);
        _isLoadingPromo = false;
      });
    }
  }

  Future<void> _loadInfoNotifications() async {
    setState(() {
      _isLoadingInfo = true;
      _hasErrorInfo = false;
    });
    try {
      final token = await StorageService().getToken() ?? '';
      final results = await NotificationService.getNotifications(token);
      setState(() {
        _infoNotifications = results;
        _isLoadingInfo = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _hasErrorInfo = true;
        _errorMessageInfo = friendlyErrorMessage(e);
        _isLoadingInfo = false;
      });
    }
  }

  Future<void> _onTapNotification(Map<String, dynamic> notif) async {
    if (notif['is_read'] != true) {
      try {
        final token = await StorageService().getToken() ?? '';
        final id = notif['id'] as int;
        await NotificationService.markAsRead(token, id);
        setState(() {
          notif['is_read'] = true;
        });
      } catch (e) {
        // Gagal mark as read, biarkan saja, tidak perlu mengganggu UX dengan error
      }
    }

    final relatedType = notif['related_type'];
    final relatedId = notif['related_id'];

    if (relatedType == 'pesanan' && relatedId != null) {
      try {
        final token = await StorageService().getToken() ?? '';
        final pesananId = int.tryParse(relatedId.toString());
        if (pesananId == null) return;

        final data = await PesananService.getPesananDetail(token, pesananId);
        final pesanan = PesananModel.fromJson(data);

        if (!mounted) return;
        await Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => DetailPesananScreen(pesanan: pesanan)),
        );
      } catch (e) {
        print('Error navigating to pesanan detail: $e');
      }
    }
    // 4. Default: tidak melakukan navigasi apapun, hanya menandai sebagai dibaca
    // (mark as read sudah dilakukan di bagian atas method)
  }

  Future<void> _onTapPromo(Map<String, dynamic> promo) async {
    if (promo['is_read'] != true) {
      try {
        final token = await StorageService().getToken() ?? '';
        final id = promo['id'] as int;
        await NotifikasiPromoService.markAsRead(token, id);
        setState(() {
          promo['is_read'] = true;
        });
      } catch (e) {
        // Gagal mark as read, biarkan saja, tidak perlu mengganggu UX dengan error
      }
    }

    CustomerHomeScreen.bottomNavIndex.value = 1;
    if (mounted) {
      Navigator.of(context).popUntil((route) => route.isFirst);
    }
  }

  Future<void> _markAllAsRead() async {
    try {
      final token = await StorageService().getToken() ?? '';
      if (_activeTabIndex == 0) {
        final unreadCount = _promoNotifications.where((n) => n['is_read'] != true).length;
        if (unreadCount == 0) return;
        await NotifikasiPromoService.markAllAsRead(token);
        setState(() {
          for (var promo in _promoNotifications) {
            promo['is_read'] = true;
          }
        });
      } else {
        final unreadCount = _infoNotifications.where((n) => n['is_read'] != true).length;
        if (unreadCount == 0) return;
        await NotificationService.markAllAsRead(token);
        setState(() {
          for (var notif in _infoNotifications) {
            notif['is_read'] = true;
          }
        });
      }
      if (mounted) {
        NotificationHelper.showSuccess('Semua ditandai sudah dibaca');
      }
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Gagal menandai semua: $e');
      }
    }
  }

  String _formatWaktu(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
      final months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      return '${wibDate.day} ${months[wibDate.month]} ${wibDate.year}, ${wibDate.hour.toString().padLeft(2, '0')}:${wibDate.minute.toString().padLeft(2, '0')}';
    } catch (_) {
      return dateString;
    }
  }

  Widget _buildDefaultBanner() {
    return Center(
      child: Icon(
        Icons.local_offer_rounded,
        size: ResponsiveHelper.sp(context, 40),
        color: Colors.white.withOpacity(0.9),
      ),
    );
  }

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
          scrolledUnderElevation: 0,
          shadowColor: Colors.transparent,
          surfaceTintColor: Colors.transparent,
          leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => Navigator.of(context).pop(),
          ),
          title: Text(
            'Notifikasi',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
          actions: [
            TextButton(
              onPressed: _markAllAsRead,
              child: Text(
                'Tandai Baca Semua',
                style: TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w600,
                  fontSize: ResponsiveHelper.sp(context, 12.5),
                ),
              ),
            ),
          ],
          bottom: PreferredSize(
            // Tab bar diberi background putih terpisah dari header hijau,
            // supaya tab terlihat seperti "lapisan" sendiri (mirip referensi)
            preferredSize: Size.fromHeight(ResponsiveHelper.hp(context, 5.7).clamp(42.0, 54.0)),
            child: Container(
              color: Colors.white,
              child: AnimatedBuilder(
                animation: _tabController,
                builder: (context, _) {
                  return TabBar(
                    controller: _tabController,
                    labelColor: primaryGreen,
                    unselectedLabelColor: Colors.grey.shade500,
                    indicator: const UnderlineTabIndicator(
                      borderSide: BorderSide(color: primaryGreen, width: 3),
                      insets: EdgeInsets.zero,
                    ),
                    indicatorSize: TabBarIndicatorSize.tab,
                    dividerColor: Colors.transparent,
                    labelStyle: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13.5),
                      fontWeight: FontWeight.w700,
                    ),
                    unselectedLabelStyle: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13.5),
                      fontWeight: FontWeight.w500,
                    ),
                    // Badge dipasang langsung di dalam tab (Row sejajar teks),
                    // sehingga warna teks "Promo"/"Info" otomatis ikut
                    // labelColor / unselectedLabelColor dari TabBar di atas
                    // (hijau saat aktif, abu saat tidak aktif).
                    tabs: [
                      Tab(
                        child: Builder(
                          builder: (_) {
                            final unreadPromo =
                                _promoNotifications.where((n) => n['is_read'] != true).length;
                            return Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Text('Promo'),
                                if (unreadPromo > 0) SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                                _badge(unreadPromo),
                              ],
                            );
                          },
                        ),
                      ),
                      Tab(
                        child: Builder(
                          builder: (_) {
                            final unreadInfo =
                                _infoNotifications.where((n) => n['is_read'] != true).length;
                            return Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Text('Info'),
                                if (unreadInfo > 0) SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                                _badge(unreadInfo),
                              ],
                            );
                          },
                        ),
                      ),
                    ],
                  );
                },
              ),
            ),
          ),
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
            child: TabBarView(
              controller: _tabController,
              children: [
                _buildPromoTab(),
                _buildInfoTab(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _badge(int count) {
    if (count <= 0) {
      // Tidak ada item baru/belum dibaca -> badge tidak perlu muncul sama sekali
      return const SizedBox.shrink();
    }
    return Container(
      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 1.6), vertical: 2),
      decoration: BoxDecoration(
        color: Colors.red,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        count > 9 ? '9+' : count.toString(),
        style: TextStyle(
          color: Colors.white,
          fontSize: ResponsiveHelper.sp(context, 10),
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }

  Widget _buildPromoTab() {
    if (_isLoadingPromo) {
      return const Center(child: CircularProgressIndicator(color: primaryGreen));
    }

    if (_hasErrorPromo) {
      return Center(
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.error_outline, size: ResponsiveHelper.wp(context, 14.9), color: Colors.red.shade300),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text('Gagal memuat promo', style: TextStyle(fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(context, 14))),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              Text(_errorMessagePromo, textAlign: TextAlign.center, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600)),
              SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
              ElevatedButton(
                onPressed: _loadPromoNotifications,
                style: ElevatedButton.styleFrom(backgroundColor: primaryGreen),
                child: Text('Coba Lagi', style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 14))),
              ),
            ],
          ),
        ),
      );
    }

    if (_promoNotifications.isEmpty) {
      return LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.local_offer_outlined, size: ResponsiveHelper.wp(context, 17), color: Colors.grey.shade300),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                      Text('Belum ada promo saat ini', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.w700)),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                      Text('Pantau terus ya, info promo akan muncul di sini', textAlign: TextAlign.center, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade500)),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      );
    }

    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: _loadPromoNotifications,
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        // FIX: tambah ekstra ruang bawah untuk safe-area navigasi
        // (gesture ATAU tombol), otomatis menyesuaikan device user.
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        itemCount: _promoNotifications.length,
        itemBuilder: (context, index) {
          final promo = _promoNotifications[index] as Map<String, dynamic>;
          final judul = promo['judul'] as String? ?? '-';
          final isi = promo['isi'] as String? ?? '';
          final gambar = promo['gambar'] as String?;
          final createdAt = promo['created_at'] as String? ?? '';
          final isRead = promo['is_read'] == true;

          // Setiap notifikasi dibungkus sebagai CARD terpisah:
          // - rounded corner
          // - background putih dengan shadow tipis
          // - margin bawah sebagai jarak antar card (gantinya Divider tipis)
          return Container(
            margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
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
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () => _onTapPromo(promo),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Gambar full-width, rounded hanya di atas (mengikuti card)
                  AspectRatio(
                    aspectRatio: 16 / 9,
                    child: Container(
                      width: double.infinity,
                      decoration: BoxDecoration(
                        color: gambar != null && gambar.isNotEmpty ? Colors.grey.shade200 : null,
                        gradient: gambar != null && gambar.isNotEmpty
                            ? null
                            : LinearGradient(
                                colors: [primaryGreen, primaryGreen.withOpacity(0.7)],
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight,
                              ),
                      ),
                      child: gambar != null && gambar.isNotEmpty
                          ? Image.network(
                              gambar,
                              fit: BoxFit.cover,
                              loadingBuilder: (context, child, progress) {
                                if (progress == null) return child;
                                return Center(
                                  child: SizedBox(
                                    width: ResponsiveHelper.sp(context, 24),
                                    height: ResponsiveHelper.sp(context, 24),
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: primaryGreen.withOpacity(0.6),
                                      value: progress.expectedTotalBytes != null
                                          ? progress.cumulativeBytesLoaded /
                                              (progress.expectedTotalBytes ?? 1)
                                          : null,
                                    ),
                                  ),
                                );
                              },
                              errorBuilder: (_, __, ___) => _buildDefaultBanner(),
                            )
                          : _buildDefaultBanner(),
                    ),
                  ),
                  Padding(
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 3.7),
                      ResponsiveHelper.hp(context, 1.5),
                      ResponsiveHelper.wp(context, 3.7),
                      ResponsiveHelper.hp(context, 1.7),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (!isRead)
                              Padding(
                                padding: EdgeInsets.only(top: 5, right: ResponsiveHelper.wp(context, 1.6)),
                                child: Container(
                                  width: 8,
                                  height: 8,
                                  decoration: const BoxDecoration(
                                    color: primaryGreen,
                                    shape: BoxShape.circle,
                                  ),
                                ),
                              ),
                            Expanded(
                              child: Text(
                                judul,
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 14),
                                  fontWeight: isRead ? FontWeight.w600 : FontWeight.w700,
                                  color: const Color(0xFF1E1E1E),
                                ),
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                        Text(
                          isi,
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12.5), color: Colors.grey.shade600, height: 1.4),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Divider(height: 1, color: Colors.grey.shade100),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Text(
                          _formatWaktu(createdAt),
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade400),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildInfoTab() {
    if (_isLoadingInfo) {
      return const Center(child: CircularProgressIndicator(color: primaryGreen));
    }

    if (_hasErrorInfo) {
      return Center(
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.error_outline, size: ResponsiveHelper.wp(context, 14.9), color: Colors.red.shade300),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text('Gagal memuat notifikasi', style: TextStyle(fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(context, 14))),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              Text(_errorMessageInfo, textAlign: TextAlign.center, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600)),
              SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
              ElevatedButton(
                onPressed: _loadInfoNotifications,
                style: ElevatedButton.styleFrom(backgroundColor: primaryGreen),
                child: Text('Coba Lagi', style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 14))),
              ),
            ],
          ),
        ),
      );
    }

    if (_infoNotifications.isEmpty) {
      return LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.notifications_none_rounded, size: ResponsiveHelper.wp(context, 17), color: Colors.grey.shade300),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                      Text('Belum ada notifikasi', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.w700)),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                      Text('Update pesananmu akan muncul di sini', textAlign: TextAlign.center, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade500)),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      );
    }

    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: _loadInfoNotifications,
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        // FIX: tambah ekstra ruang bawah untuk safe-area navigasi
        // (gesture ATAU tombol), otomatis menyesuaikan device user.
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        itemCount: _infoNotifications.length,
        itemBuilder: (context, index) {
          final notif = _infoNotifications[index] as Map<String, dynamic>;
          final isRead = notif['is_read'] == true;
          final title = notif['title'] as String? ?? '-';
          final message = notif['message'] as String? ?? '';
          final createdAt = notif['created_at'] as String? ?? '';

          return Container(
            margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.2)),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: isRead ? Colors.grey.shade100 : primaryGreen.withOpacity(0.25),
                width: 1,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.04),
                  blurRadius: 6,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () => _onTapNotification(notif),
              child: Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7), vertical: ResponsiveHelper.hp(context, 1.5)),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (!isRead)
                      Padding(
                        padding: EdgeInsets.only(top: 5, right: ResponsiveHelper.wp(context, 2.1)),
                        child: Container(
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(color: primaryGreen, shape: BoxShape.circle),
                        ),
                      )
                    else
                      SizedBox(width: ResponsiveHelper.wp(context, 4.3)),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            title,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 13.5),
                              fontWeight: isRead ? FontWeight.w600 : FontWeight.w700,
                              color: const Color(0xFF1E1E1E),
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                          Text(
                            message,
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600, height: 1.4),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                          Text(
                            _formatWaktu(createdAt),
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade400),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}