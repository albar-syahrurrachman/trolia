import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../helpers/pesanan_format_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart'; // FIX: sebelumnya belum diimport
import '../../models/kurir_pengiriman_model.dart';
import '../../services/notification_service.dart';
import '../../services/pesanan_service.dart';
import '../../services/storage_service.dart';
import 'detail_pengiriman_screen.dart';
import 'notifikasi_kurir_screen.dart';

class BerandaKurirScreen extends StatefulWidget {
  const BerandaKurirScreen({Key? key}) : super(key: key);

  @override
  State<BerandaKurirScreen> createState() => _BerandaKurirScreenState();
}

class _BerandaKurirScreenState extends State<BerandaKurirScreen> with WidgetsBindingObserver {
  final StorageService _storageService = StorageService();

  List<KurirPengirimanModel> _pengirimanList = [];
  bool _isLoading = true;
  String? _errorMessage;
  String _userName = 'Kurir';
  String? _token;
  int _unreadNotifCount = 0;
  Timer? _pollingTimer;

  static const Color primaryGreen = Color(0xFF2A8A26);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    // FIX: pengaturan warna status bar/nav bar dipindah ke AnnotatedRegion
    // di build() — lebih konsisten (otomatis re-apply tiap widget ini aktif)
    // daripada dipanggil imperatif sekali di initState.
    _loadData();
    _startPolling();
  }

  Future<void> _loadData({bool silent = false}) async {
    try {
      final token = await _storageService.getToken() ?? '';
      final userName = await _storageService.getUsername();
      final data = await PesananService.getKurirPengiriman(token);
      final notifications = await NotificationService.getNotifications(token);
      final unreadCount = notifications.where((item) {
        if (item is Map<String, dynamic>) {
          return item['is_read'] != true;
        }
        return true;
      }).length;
      final list = data
          .map((e) => KurirPengirimanModel.fromJson(e as Map<String, dynamic>))
          .toList();

      if (!mounted) return;
      setState(() {
        _pengirimanList = list;
        _userName = userName ?? 'Kurir';
        _token = token;
        _unreadNotifCount = unreadCount;
        _isLoading = false;
        _errorMessage = null;
      });
    } catch (e) {
      if (!mounted) return;
      if (!silent) {
        setState(() {
          _errorMessage = 'Gagal memuat data dashboard';
          _isLoading = false;
        });
      }
    }
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      _loadData(silent: true);
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startPolling();
      _loadData(silent: true);
    } else if (state == AppLifecycleState.paused) {
      _pollingTimer?.cancel();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pollingTimer?.cancel();
    super.dispose();
  }

  String _formatTanggalHariIni() {
    final now = DateTime.now();
    final hari = [
      'Senin',
      'Selasa',
      'Rabu',
      'Kamis',
      'Jumat',
      'Sabtu',
      'Minggu',
    ];
    final namaHari = hari[now.weekday - 1];
    final day = now.day.toString().padLeft(2, '0');
    final month = now.month.toString().padLeft(2, '0');
    final year = now.year.toString();
    return '$namaHari, $day/$month/$year';
  }

  Future<void> _hubungiAdminWhatsApp() async {
    const String nomorAdmin = '6281122856500';
    final String pesan = 'Halo Admin, saya $_userName (Kurir) ingin bertanya terkait aplikasi Trolia.';
    final Uri url = Uri.parse('https://wa.me/$nomorAdmin?text=${Uri.encodeComponent(pesan)}');
    if (await canLaunchUrl(url)) {
      await launchUrl(url, mode: LaunchMode.externalApplication);
    }
  }

  int get _jumlahMenunggu {
    return _pengirimanList.where((p) => p.status == 'menunggu_konfirmasi').length;
  }

  int get _jumlahAktif {
    return _pengirimanList.where((p) => ['diterima', 'menuju_lokasi', 'tiba'].contains(p.status)).length;
  }

  // FIX BUG TIMEZONE: sebelumnya tanggal dari API di-parse langsung tanpa
  // konversi UTC->WIB, padahal backend menyimpan timestamp dalam UTC
  // (lihat pola yang sama di notifikasi_kurir_screen.dart -> _formatWaktu).
  //
  // Akibatnya, di jam-jam dini hari WIB (00:00-06:59), pesanan yang baru
  // saja selesai HARI INI di WIB terbaca sebagai "KEMARIN" karena secara
  // UTC memang masih tanggal kemarin (WIB = UTC+7). Contoh: pesanan
  // selesai jam 00:36 WIB tanggal 2 Agustus = 17:36 UTC tanggal 1 Agustus
  // -> tanpa konversi, dianggap tanggal 1 Agustus, padahal untuk kurir di
  // WIB itu sudah tanggal 2 Agustus.
  //
  // "Hari ini" juga sekarang dihitung berdasarkan WIB (bukan cuma device
  // local time), supaya tetap benar meskipun HP kurir di-setting ke
  // timezone lain.
  DateTime? _parseToWib(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      return utcDate.add(const Duration(hours: 7));
    } catch (_) {
      return null;
    }
  }

  int get _jumlahSelesaiHariIni {
    final todayWib = DateTime.now().toUtc().add(const Duration(hours: 7));
    return _pengirimanList.where((p) {
      if (p.status != 'selesai') return false;
      final updatedAt = p.updatedAt ?? p.createdAt;
      final parsed = _parseToWib(updatedAt);
      if (parsed == null) return false;
      return parsed.year == todayWib.year &&
          parsed.month == todayWib.month &&
          parsed.day == todayWib.day;
    }).length;
  }

  String _statusLabel(String status) {
    switch (status) {
      case 'menunggu_konfirmasi':
        return 'Menunggu Konfirmasi';
      case 'diterima':
        return 'Diterima';
      case 'ditolak':
        return 'Ditolak';
      case 'menuju_lokasi':
        return 'Menuju Lokasi';
      case 'tiba':
        return 'Tiba di Lokasi';
      case 'selesai':
        return 'Selesai';
      default:
        return status;
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'menunggu_konfirmasi':
        return Colors.amber.shade700;
      case 'diterima':
        return const Color(0xFF2A8A26);
      case 'ditolak':
        return Colors.red;
      case 'menuju_lokasi':
        return Colors.orange;
      case 'tiba':
        return Colors.blue;
      case 'selesai':
        return Colors.green;
      default:
        return Colors.grey;
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (match) => '.',
    )}';
  }

  @override
  Widget build(BuildContext context) {
    // FIX: AnnotatedRegion menggantikan pemanggilan imperatif SystemChrome
    // di initState. systemNavigationBarIconBrightness sekarang eksplisit
    // "dark" karena background nav bar (F5F5F5) terang — sebelumnya tidak
    // di-set sama sekali, berisiko ikon nav bar jadi kurang kontras.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Color(0xFFF5F5F5),
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Container(
        color: const Color(0xFFF5F5F5),
        child: RefreshIndicator(
          color: primaryGreen,
          onRefresh: _loadData,
          child: _isLoading
              ? const Center(child: CircularProgressIndicator(color: primaryGreen))
              : _errorMessage != null
                  ? _buildError()
                  : CustomScrollView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      slivers: [
                        _buildHeaderSliver(),
                        SliverToBoxAdapter(
                          child: Padding(
                            padding: EdgeInsets.fromLTRB(
                              ResponsiveHelper.wp(context, 4.3),
                              ResponsiveHelper.hp(context, 1.5),
                              ResponsiveHelper.wp(context, 4.3),
                              ResponsiveHelper.hp(context, 3.0),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _buildStats(),
                                SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                                _buildTugasAktifCard(),
                                _buildTugasTerbaru(),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
        ),
      ),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 6.4)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.error_outline, size: ResponsiveHelper.sp(context, 56), color: Colors.red),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Text(
              _errorMessage ?? 'Terjadi kesalahan',
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.red),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            ElevatedButton(
              onPressed: () {
                setState(() => _isLoading = true);
                _loadData();
              },
              style: ElevatedButton.styleFrom(backgroundColor: primaryGreen),
              child: const Text('Coba Lagi', style: TextStyle(color: Colors.white)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeaderSliver() {
    return SliverAppBar(
      backgroundColor: const Color(0xFF2A8A26),
      // FIX: tinggi header responsif terhadap tinggi layar
      expandedHeight: ResponsiveHelper.hp(context, 16),
      floating: false,
      pinned: false,
      automaticallyImplyLeading: false,
      systemOverlayStyle: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
      ),
      flexibleSpace: FlexibleSpaceBar(
        background: Container(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [
                Color(0xFF2A8A26),
                Color(0xFF3DAA35),
                Color(0xFFB8DDB6),
                Color(0xFFF5F5F5),
              ],
              stops: [0.0, 0.50, 0.78, 1.0],
            ),
          ),
          child: Padding(
            // FIX: padding atas sekarang topSafeAreaPadding + sedikit ruang
            // ekstra, bukan angka fix "50" — supaya tidak nabrak status bar
            // / notch / dynamic island di device manapun. Ini penting karena
            // Scaffold pembungkus (kurir_home_screen.dart) tidak memakai
            // SafeArea sama sekali di sini.
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.topSafeAreaPadding(context) +
                  ResponsiveHelper.hp(context, 1.5),
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.hp(context, 1.7),
            ),
            child: Align(
              alignment: Alignment.topLeft,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              'Halo, $_userName 👋',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: ResponsiveHelper.sp(context, 18),
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                            Text(
                              'Semoga harimu lancar!',
                              style: TextStyle(
                                color: Colors.white70,
                                fontSize: ResponsiveHelper.sp(context, 13),
                              ),
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                            Text(
                              _formatTanggalHariIni(),
                              style: TextStyle(
                                color: Colors.white70,
                                fontSize: ResponsiveHelper.sp(context, 12),
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                      ),
                      GestureDetector(
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => const NotifikasiKurirScreen()),
                          ).then((_) => _loadData());
                        },
                        behavior: HitTestBehavior.opaque,
                        child: Stack(
                          clipBehavior: Clip.none,
                          children: [
                            Icon(Icons.notifications_none_rounded,
                                size: ResponsiveHelper.sp(context, 24), color: Colors.white),
                            if (_unreadNotifCount > 0)
                              Positioned(
                                right: -2,
                                top: -2,
                                child: Container(
                                  width: ResponsiveHelper.sp(context, _unreadNotifCount > 9 ? 18 : 15),
                                  height: ResponsiveHelper.sp(context, 15),
                                  decoration: const BoxDecoration(
                                    color: Colors.red,
                                    shape: BoxShape.circle,
                                  ),
                                  alignment: Alignment.center,
                                  child: Text(
                                    _unreadNotifCount > 9 ? '9+' : '$_unreadNotifCount',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: ResponsiveHelper.sp(context, 8),
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 4.3)),
                      GestureDetector(
                        onTap: _hubungiAdminWhatsApp,
                        behavior: HitTestBehavior.opaque,
                        child: Icon(Icons.chat_bubble_outline_rounded,
                            size: ResponsiveHelper.sp(context, 24), color: Colors.white),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildStats() {
    return Row(
      children: [
        Expanded(
          child: _buildStatCard(
            icon: Icons.hourglass_empty_rounded,
            iconColor: Colors.amber.shade700,
            value: '$_jumlahMenunggu',
            label: 'Menunggu',
          ),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
        Expanded(
          child: _buildStatCard(
            icon: Icons.local_shipping_rounded,
            iconColor: Colors.blue,
            value: '$_jumlahAktif',
            label: 'Aktif',
          ),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
        Expanded(
          child: _buildStatCard(
            icon: Icons.check_circle_rounded,
            iconColor: primaryGreen,
            value: '$_jumlahSelesaiHariIni',
            label: 'Selesai Hari Ini',
          ),
        ),
      ],
    );
  }

  Widget _buildStatCard({
    required IconData icon,
    required Color iconColor,
    required String value,
    required String label,
  }) {
    return Container(
      padding: EdgeInsets.symmetric(
          vertical: ResponsiveHelper.hp(context, 1.7),
          horizontal: ResponsiveHelper.wp(context, 2.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        children: [
          CircleAvatar(
            radius: ResponsiveHelper.wp(context, 4.3),
            backgroundColor: iconColor.withOpacity(0.12),
            child: Icon(icon, color: iconColor, size: ResponsiveHelper.sp(context, 18)),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          Text(
            value,
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 16),
              fontWeight: FontWeight.bold,
              color: const Color(0xFF1E1E1E),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 0.3)),
          Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 10),
              color: Colors.grey.shade600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTugasAktifCard() {
    final tugasAktif = _pengirimanList
        .where((p) => ['diterima', 'menuju_lokasi', 'tiba'].contains(p.status))
        .toList();

    if (tugasAktif.isEmpty) {
      return const SizedBox.shrink();
    }

    final pengiriman = tugasAktif.first;
    final buttonLabel = pengiriman.status == 'diterima'
        ? 'Mulai Antar Pesanan'
        : pengiriman.status == 'menuju_lokasi'
            ? 'Lanjutkan Pengiriman'
            : 'Selesaikan Pengiriman';

    return Column(
      children: [
        Container(
          width: double.infinity,
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
          decoration: BoxDecoration(
            color: primaryGreen.withOpacity(0.08),
            border: Border.all(color: primaryGreen.withOpacity(0.3)),
            borderRadius: BorderRadius.circular(14),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 2.7),
                    vertical: ResponsiveHelper.hp(context, 0.7)),
                decoration: BoxDecoration(
                  color: _statusColor(pengiriman.status).withOpacity(0.15),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  _statusLabel(pengiriman.status),
                  style: TextStyle(
                    color: _statusColor(pengiriman.status),
                    fontSize: ResponsiveHelper.sp(context, 11),
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text(
                'Pengiriman ${PesananFormatHelper.formatNomorTransaksi(pengiriman.pesananId, pengiriman.createdAt)}',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 14),
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
              if (pengiriman.pesanan != null) ...[
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(Icons.location_on_outlined,
                        size: ResponsiveHelper.sp(context, 16), color: const Color(0xFF2A8A26)),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Expanded(
                      child: Text(
                        pengiriman.pesanan!.alamatPengiriman,
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.black87),
                      ),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                Row(
                  children: [
                    Icon(Icons.payments_outlined,
                        size: ResponsiveHelper.sp(context, 16), color: const Color(0xFF2A8A26)),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Text(
                      _formatRupiah(pengiriman.pesanan!.totalHarga),
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        fontWeight: FontWeight.w700,
                        color: const Color(0xFF2A8A26),
                      ),
                    ),
                  ],
                ),
              ],
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: () async {
                    final token = _token ?? '';
                    if (token.isEmpty) {
                      NotificationHelper.showError('Token tidak ditemukan');
                      return;
                    }
                    final dialogContext = context;
                    final navigator = Navigator.of(dialogContext);
                    showDialog(
                      context: dialogContext,
                      barrierDismissible: false,
                      builder: (_) => const Center(child: CircularProgressIndicator()),
                    );
                    try {
                      final data = await PesananService.getPengirimanDetail(token, pengiriman.id);
                      if (!mounted) return;
                      navigator.pop();
                      if (!mounted) return;
                      final detailPengiriman = KurirPengirimanModel.fromJson(data);
                      await navigator.push(
                        MaterialPageRoute(
                          builder: (_) => DetailPengirimanScreen(
                            pengiriman: detailPengiriman,
                            token: token,
                          ),
                        ),
                      );
                    } catch (e) {
                      if (mounted) navigator.pop();
                      NotificationHelper.showError('Gagal mengambil detail pengiriman: $e');
                    }
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryGreen,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  child: Text(
                    buttonLabel,
                    style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 14)),
                  ),
                ),
              ),
            ],
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
      ],
    );
  }

  Widget _buildTugasTerbaru() {
    final tugas = _pengirimanList
        .where((p) => p.status == 'menunggu_konfirmasi' || ['diterima', 'menuju_lokasi', 'tiba'].contains(p.status))
        .take(3)
        .toList();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Tugas Terbaru',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 15),
            fontWeight: FontWeight.bold,
            color: const Color(0xFF1E1E1E),
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
        if (tugas.isEmpty)
          Container(
            width: double.infinity,
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 5.3)),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.04),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              children: [
                Icon(Icons.local_shipping_outlined,
                    size: ResponsiveHelper.sp(context, 42), color: Colors.grey.shade400),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                Text(
                  'Belum ada tugas baru',
                  style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 14),
                      fontWeight: FontWeight.w700,
                      color: const Color(0xFF1E1E1E)),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                Text(
                  'Nikmati waktu istirahatmu.\nPesanan baru akan muncul di sini.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12),
                      color: Colors.grey.shade500,
                      height: 1.4),
                ),
              ],
            ),
          )
        else
          ...tugas.map((p) => _buildTugasItem(p)).toList(),
      ],
    );
  }

  Widget _buildTugasItem(KurirPengirimanModel pengiriman) {
    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.2)),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // FIX: judul dan badge status ditumpuk vertikal (bukan sejajar
          // dalam satu Row) — konsisten dengan pola di PesananKurirScreen
          // dan RiwayatKurirScreen, supaya ID pesanan tidak berisiko
          // kepotong/wrap aneh kalau ID-nya panjang.
          Text(
            'Pengiriman ${PesananFormatHelper.formatNomorTransaksi(pengiriman.pesananId, pengiriman.createdAt)}',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w700),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          Align(
            alignment: Alignment.centerLeft,
            child: Container(
              padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 2.1),
                  vertical: ResponsiveHelper.hp(context, 0.5)),
              decoration: BoxDecoration(
                color: _statusColor(pengiriman.status).withOpacity(0.12),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Text(
                _statusLabel(pengiriman.status),
                style: TextStyle(
                  color: _statusColor(pengiriman.status),
                  fontSize: ResponsiveHelper.sp(context, 10),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
          if (pengiriman.pesanan != null) ...[
            Row(
              children: [
                Icon(Icons.location_on_outlined,
                    size: ResponsiveHelper.sp(context, 15), color: const Color(0xFF2A8A26)),
                SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                Expanded(
                  child: Text(
                    pengiriman.pesanan!.alamatPengiriman,
                    style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
            Row(
              children: [
                Icon(Icons.payments_outlined,
                    size: ResponsiveHelper.sp(context, 15), color: const Color(0xFF2A8A26)),
                SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                Text(
                  _formatRupiah(pengiriman.pesanan!.totalHarga),
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    fontWeight: FontWeight.w600,
                    color: const Color(0xFF2A8A26),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}