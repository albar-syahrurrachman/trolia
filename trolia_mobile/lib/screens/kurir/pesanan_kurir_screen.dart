import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'dart:async';
import 'package:trolia_mobile/helpers/error_message_helper.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/pesanan_format_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/kurir_pengiriman_model.dart';
import '../../services/pesanan_service.dart';
import '../../services/storage_service.dart';
import 'detail_pengiriman_screen.dart';

class PesananKurirScreen extends StatefulWidget {
  const PesananKurirScreen({Key? key}) : super(key: key);

  @override
  State<PesananKurirScreen> createState() => _PesananKurirScreenState();
}

class _PesananKurirScreenState extends State<PesananKurirScreen> with WidgetsBindingObserver {
  final StorageService _storageService = StorageService();

  List<KurirPengirimanModel> _pengirimanList = [];
  bool _isLoading = true;
  String? _errorMessage;
  String _token = '';
  Timer? _pollingTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadData();
    _startPolling();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startPolling();
      _refreshDataSilently();
    } else if (state == AppLifecycleState.paused) {
      _pollingTimer?.cancel();
    }
  }

  Future<void> _loadData() async {
    try {
      final token = await _storageService.getToken() ?? '';
      setState(() => _token = token);
      final data = await PesananService.getKurirPengiriman(token);
      setState(() {
        _pengirimanList = data
            .map((e) => KurirPengirimanModel.fromJson(e as Map<String, dynamic>))
            .toList();
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = friendlyErrorMessage(e);
        _isLoading = false;
      });
    }
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      _refreshDataSilently();
    });
  }

  Future<void> _refreshDataSilently() async {
    try {
      final data = await PesananService.getKurirPengiriman(_token);
      if (!mounted) return;
      setState(() {
        _pengirimanList = data
            .map((e) => KurirPengirimanModel.fromJson(e as Map<String, dynamic>))
            .toList();
      });
    } catch (e) {
      // Gagal polling, biarkan saja, coba lagi di polling berikutnya
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pollingTimer?.cancel();
    super.dispose();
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

  IconData _statusIcon(String status) {
    switch (status) {
      case 'menunggu_konfirmasi':
        return Icons.schedule_outlined;
      case 'diterima':
        return Icons.check_circle_outline;
      case 'ditolak':
        return Icons.cancel_outlined;
      case 'menuju_lokasi':
        return Icons.local_shipping_outlined;
      case 'tiba':
        return Icons.location_on_outlined;
      case 'selesai':
        return Icons.check_circle_outline;
      default:
        return Icons.info_outline;
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (match) => '.',
    )}';
  }

  String _formatWaktuRiwayat(KurirPengirimanModel pengiriman) {
    final label = pengiriman.status == 'selesai' ? 'Selesai' : 'Ditolak';
    final waktu = PesananFormatHelper.formatTanggalWaktu(
      pengiriman.updatedAt,
    );
    if (waktu == null) return 'Waktu ${label.toLowerCase()} tidak tersedia';
    return '$label · $waktu';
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
      child: Container(
        color: Colors.grey[100],
        child: Column(
        children: [
          Container(
            width: double.infinity,
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.statusBarHeight(context) + 16,
              ResponsiveHelper.wp(context, 5.3),
              16,
            ),
            color: const Color(0xFF2A8A26),
            child: Text(
              'Pesanan',
              style: TextStyle(
                color: Colors.white,
                fontSize: ResponsiveHelper.sp(context, 20),
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator(color: Color(0xFF2A8A26)))
                : _errorMessage != null
                    ? _buildError()
                    : _buildBody(),
          ),
        ],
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
            Icon(Icons.error_outline, size: ResponsiveHelper.wp(context, 16), color: Colors.red),
            SizedBox(height: ResponsiveHelper.hp(context, 2)),
            Text(
              _errorMessage!,
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.red, fontSize: ResponsiveHelper.sp(context, 14)),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2)),
            ElevatedButton(
              onPressed: () {
                setState(() { _isLoading = true; _errorMessage = null; });
                _loadData();
              },
              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF2A8A26)),
              child: Text('Coba Lagi', style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 14))),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBody() {
    final aktif = _pengirimanList
        .where(
          (p) => [
            'menunggu_konfirmasi',
            'diterima',
            'menuju_lokasi',
            'tiba',
          ].contains(p.status),
        )
        .toList();
    final riwayat = _pengirimanList
        .where((p) => ['selesai', 'ditolak'].contains(p.status))
        .toList()
      ..sort((a, b) {
        final aTime =
            DateTime.tryParse(a.createdAt) ??
            DateTime.fromMillisecondsSinceEpoch(0);
        final bTime =
            DateTime.tryParse(b.createdAt) ??
            DateTime.fromMillisecondsSinceEpoch(0);
        return bTime.compareTo(aTime);
      });

    return DefaultTabController(
      length: 2,
      child: Column(
        children: [
          Container(
            margin: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4.3),
              ResponsiveHelper.hp(context, 1.5),
              ResponsiveHelper.wp(context, 4.3),
              ResponsiveHelper.hp(context, 1),
            ),
            decoration: BoxDecoration(
              color: const Color(0xFFE9EFE9),
              borderRadius: BorderRadius.circular(14),
            ),
            child: TabBar(
              dividerColor: Colors.transparent,
              indicatorSize: TabBarIndicatorSize.tab,
              indicatorPadding: const EdgeInsets.all(4),
              indicator: BoxDecoration(
                color: const Color(0xFF2A8A26),
                borderRadius: BorderRadius.circular(11),
              ),
              labelColor: Colors.white,
              unselectedLabelColor: Colors.grey.shade700,
              labelStyle: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
              unselectedLabelStyle: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w600,
              ),
              tabs: [
                Tab(text: 'Aktif (${aktif.length})'),
                Tab(text: 'Riwayat (${riwayat.length})'),
              ],
            ),
          ),
          Expanded(
            child: TabBarView(
              children: [
                _buildTabContent(aktif, isHistory: false),
                _buildTabContent(riwayat, isHistory: true),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTabContent(
    List<KurirPengirimanModel> orders, {
    required bool isHistory,
  }) {
    return RefreshIndicator(
      color: const Color(0xFF2A8A26),
      onRefresh: _loadData,
      child: orders.isEmpty
          ? _buildEmpty(isHistory: isHistory)
          : _buildList(orders, isHistory: isHistory),
    );
  }

  Widget _buildEmpty({required bool isHistory}) {
    return LayoutBuilder(
      builder: (context, constraints) {
        return ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8)),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        isHistory ? Icons.history_rounded : Icons.delivery_dining,
                        size: ResponsiveHelper.wp(context, 21.3),
                        color: Colors.grey,
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 2)),
                      Text(
                        isHistory
                            ? 'Belum ada riwayat pengiriman'
                            : 'Belum ada pesanan aktif',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), color: Colors.grey),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildList(
    List<KurirPengirimanModel> orders, {
    required bool isHistory,
  }) {
    final menungguKonfirmasi = orders
        .where((p) => p.status == 'menunggu_konfirmasi')
        .toList();
    final aktif = orders
        .where(
          (p) => ['diterima', 'menuju_lokasi', 'tiba'].contains(p.status),
        )
        .toList();
    return ListView(
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.wp(context, 4.3),
        // Safe-area bawah supaya card terakhir tidak mepet gesture-nav/tombol nav.
        ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
      ),
      children: [
        if (isHistory) ...orders.map((p) => _buildCard(p)),
        if (!isHistory && menungguKonfirmasi.isNotEmpty) ...[
          Text(
            'Menunggu Konfirmasi',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.bold,
              color: Colors.amber.shade700,
            ),
          ),
          const SizedBox(height: 8),
          ...menungguKonfirmasi.map((p) => _buildCard(p)),
          const SizedBox(height: 16),
        ],
        if (!isHistory && aktif.isNotEmpty) ...[
          Text(
            'Pengiriman Aktif',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 8),
          ...aktif.map((p) => _buildCard(p)),
        ],
      ],
    );
  }

  Widget _buildCard(KurirPengirimanModel pengiriman) {
    final isHistory = ['selesai', 'ditolak'].contains(pengiriman.status);
    final waktuPesanan = PesananFormatHelper.formatTanggalWaktu(
      pengiriman.pesanan?.createdAt,
    );
    return GestureDetector(
      onTap: () async {
        final token = _token;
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
          _loadData();
        } catch (e) {
          if (mounted) navigator.pop();
          NotificationHelper.showError('Gagal mengambil detail pengiriman: $e');
        }
      },
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE8EFE7)),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.035),
              blurRadius: 8,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Judul dan badge status ditumpuk vertikal (bukan sejajar dalam
            // satu Row) supaya ID pesanan tampil penuh dan tidak kepotong
            // "TRL-202...", terutama di HP kecil atau kalau ID-nya panjang.
            Text(
              'Pengiriman ${PesananFormatHelper.formatNomorTransaksi(pengiriman.pesananId, pengiriman.createdAt)}',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: ResponsiveHelper.sp(context, 14)),
            ),
            const SizedBox(height: 6),
            Align(
              alignment: Alignment.centerLeft,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: _statusColor(pengiriman.status).withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: _statusColor(pengiriman.status).withValues(alpha: 0.28),
                  ),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      _statusIcon(pengiriman.status),
                      size: ResponsiveHelper.sp(context, 12),
                      color: _statusColor(pengiriman.status),
                    ),
                    const SizedBox(width: 4),
                    Text(
                      _statusLabel(pengiriman.status),
                      style: TextStyle(
                        color: _statusColor(pengiriman.status),
                        fontSize: ResponsiveHelper.sp(context, 11),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 10),
            if (pengiriman.pesanan != null) ...[
              if (!isHistory) ...[
                Row(
                  children: [
                    Icon(
                      Icons.event_outlined,
                      size: ResponsiveHelper.sp(context, 14),
                      color: const Color(0xFF2A8A26),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        waktuPesanan == null
                            ? 'Tanggal pemesanan tidak tersedia'
                            : 'Pesanan dibuat · $waktuPesanan',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          color: Colors.grey.shade700,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
              ],
              Row(
                children: [
                  const Icon(Icons.location_on_outlined, size: 16, color: Color(0xFF2A8A26)),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      LocationHelper.removePlusCodes(
                        pengiriman.pesanan!.alamatPengiriman,
                      ),
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        color: Colors.grey.shade700,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  const Icon(Icons.payments_outlined, size: 16, color: Color(0xFF2A8A26)),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      'Total pesanan',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        color: Colors.grey.shade700,
                      ),
                    ),
                  ),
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
            if (isHistory) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  Icon(
                    Icons.schedule_outlined,
                    size: ResponsiveHelper.sp(context, 14),
                    color: const Color(0xFF2A8A26),
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      _formatWaktuRiwayat(pengiriman),
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        color: Colors.grey.shade700,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 10),
            Align(
              alignment: Alignment.centerRight,
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 7,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F8F0),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      'Lihat Detail',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        color: const Color(0xFF2A8A26),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Icon(
                      Icons.arrow_forward_rounded,
                      size: ResponsiveHelper.sp(context, 13),
                      color: const Color(0xFF2A8A26),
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