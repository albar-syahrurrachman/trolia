import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:flutter/services.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import 'customer_home_screen.dart';
import 'pilih_cara_belanja_sheet.dart';
import 'detail_pesanan_screen.dart';
import 'bayar_sekarang_screen.dart';
import 'lacak_pesanan_screen.dart';
import 'rating_ulasan_page.dart';
import '../ulasan_screen.dart';
import '../../widgets/alasan_pembatalan_sheet.dart';
import '../../services/storage_service.dart';
import '../../providers/user_provider.dart';
import '../../services/pesanan_service.dart';
import '../../services/ulasan_service.dart';
import '../../services/barang_service.dart';
import '../../helpers/pesanan_format_helper.dart';
import '../../models/pesanan_model.dart';
import '../../helpers/notification_helper.dart';
import '../../models/barang_model.dart';
import 'detail_barang_screen.dart';

class PesananScreen extends StatefulWidget {
  final String? initialFilter;
  const PesananScreen({Key? key, this.initialFilter}) : super(key: key);

  @override
  State<PesananScreen> createState() => _PesananScreenState();
}

class _PesananScreenState extends State<PesananScreen> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();

  String _token = '';
  List<PesananModel> _pesanans = [];
  List<PesananModel> _filteredPesanans = [];
  bool _isLoading = true;
  String _selectedFilter = 'Semua';
  Timer? _pollingTimer;
  final Map<int, Future<bool>> _orderReviewStatusFutures = {};

  final List<String> _filters = [
    'Semua',
    'Menunggu',
    'Diproses',
    'Dikirim',
    'Selesai',
  ];

  @override
  void initState() {
    super.initState();
    if (widget.initialFilter != null) {
      _selectedFilter = widget.initialFilter!;
    }
    _loadPesanans();
    _startPolling();
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    super.dispose();
  }

  Future<void> _loadPesanans() async {
    try {
      final token = await _storageService.getToken();
      setState(() => _token = token ?? '');
      if (_token.isEmpty) {
        _showErrorSnackBar('Token tidak ditemukan');
        setState(() => _isLoading = false);
        return;
      }
      await _fetchPesanans();
    } catch (e) {
      debugPrint('Error loading pesanan: $e');
      if (!mounted) return;
      setState(() => _isLoading = false);
      _showErrorSnackBar(
        'Gagal memuat daftar pesanan. Periksa koneksi internet Anda.',
      );
    }
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = Timer.periodic(Duration(seconds: 10), (_) {
      if (!mounted) return;
      _fetchPesanans(silent: true);
    });
  }

  Future<void> _fetchPesanans({bool silent = false}) async {
    try {
      if (!silent) _orderReviewStatusFutures.clear();
      if (!silent) setState(() => _isLoading = true);
      final response = await PesananService.getPesanans(_token);
      if (!mounted) return;
      setState(() {
        _pesanans = (response as List)
            .map((item) => PesananModel.fromJson(item as Map<String, dynamic>))
            .toList();
        _applyFilter(_selectedFilter);
        if (!silent) _isLoading = false;
      });
    } catch (e) {
      debugPrint('Error fetching pesanan: $e');
      if (!mounted) return;
      if (!silent) {
        setState(() => _isLoading = false);
        _showErrorSnackBar('Gagal memuat pesanan. Silakan coba lagi.');
      }
    }
  }

  Future<bool> _isOrderReviewed(int pesananId) {
    if (_orderReviewStatusFutures.containsKey(pesananId)) {
      return _orderReviewStatusFutures[pesananId]!;
    }
    final future = _fetchOrderReviewStatus(pesananId);
    _orderReviewStatusFutures[pesananId] = future;
    return future;
  }

  Future<bool> _fetchOrderReviewStatus(int pesananId) async {
    if (_token.isEmpty) return false;
    try {
      final result = await UlasanService.getItemsForReview(_token, pesananId);
      if (result['success'] == true) {
        final items = result['items'] as List<dynamic>;
        return items.isNotEmpty &&
            items.every((item) => item['sudah_diulas'] == true);
      }
    } catch (_) {
      // Fallback to allowing review navigation if the check fails.
    }
    return false;
  }

  Future<void> _showPesananDetail(PesananModel pesanan) async {
    if (_token.isEmpty) {
      NotificationHelper.showError('Token tidak ditemukan');
      return;
    }

    final dialogContext = context;
    final navigator = Navigator.of(dialogContext);
    showDialog(
      context: dialogContext,
      barrierDismissible: false,
      builder: (_) => Center(child: CircularProgressIndicator()),
    );
    try {
      final data = await PesananService.getPesananDetail(_token, pesanan.id);
      if (!mounted) return;
      navigator.pop();
      if (!mounted) return;
      final fullPesanan = PesananModel.fromJson(data);
      await navigator.push(
        MaterialPageRoute(
          builder: (_) => DetailPesananScreen(pesanan: fullPesanan),
        ),
      );
    } catch (e) {
      if (mounted) Navigator.of(context).pop();
      NotificationHelper.showError('Gagal mengambil detail pesanan: $e');
    }
  }

  void _applyFilter(String filter) {
    setState(() {
      _selectedFilter = filter;
      if (filter == 'Semua') {
        _filteredPesanans = List.from(_pesanans);
      } else {
        final statusMap = {
          'Menunggu': 'pending',
          'Diproses': 'diproses',
          'Dikirim': 'dikirim',
          'Selesai': 'selesai',
        };
        _filteredPesanans = _pesanans
            .where((p) => p.status == statusMap[filter])
            .toList();
      }
    });
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  String _formatDate(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      final wibDate = utcDate.add(Duration(hours: 7));
      final months = [
        '',
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
      ];
      return '${wibDate.day} ${months[wibDate.month]} ${wibDate.year} • ${wibDate.hour.toString().padLeft(2, '0')}:${wibDate.minute.toString().padLeft(2, '0')}';
    } catch (_) {
      return dateString;
    }
  }

  String _formatId(int id) => id.toString().padLeft(4, '0');

  String _getMetodePembayaranLabel(String? metode) {
    switch ((metode ?? '').toLowerCase()) {
      case 'cash':
        return 'Cash (Tunai Langsung)';
      case 'cod':
        return 'COD (Bayar di Tempat)';
      case 'transfer':
        return 'Transfer Manual';
      default:
        return metode?.isNotEmpty == true ? metode!.toUpperCase() : '-';
    }
  }

  IconData _getMetodePembayaranIcon(String? metode) {
    switch ((metode ?? '').toLowerCase()) {
      case 'cash':
        return Icons.money_rounded;
      case 'cod':
        return Icons.local_shipping_rounded;
      case 'transfer':
        return Icons.account_balance_rounded;
      default:
        return Icons.payment_rounded;
    }
  }

  // ── Status helpers ─────────────────────────────────────────────────────────
  Color _getStatusColor(String status) {
    switch (status) {
      case 'pending':
        return Color(0xFFE65100);
      case 'diproses':
        return Color(0xFF1565C0);
      case 'dikirim':
        return Color(0xFF6A1B9A);
      case 'tiba':
        return Color(0xFF1565C0);
      case 'siap_diambil':
        return Color(0xFFFFA000);
      case 'selesai':
        return primaryGreen;
      case 'dibatalkan':
        return Colors.red;
      default:
        return Colors.grey;
    }
  }

  Color _getStatusBgColor(String status) {
    switch (status) {
      case 'pending':
        return Color(0xFFFFF3E0);
      case 'diproses':
        return Color(0xFFE3F2FD);
      case 'dikirim':
        return Color(0xFFF3E5F5);
      case 'tiba':
        return Color(0xFFE3F2FD);
      case 'siap_diambil':
        return Color(0xFFFFF8E1);
      case 'selesai':
        return Color(0xFFE8F5E9);
      case 'dibatalkan':
        return Color(0xFFFFEBEE);
      default:
        return Colors.grey.shade100;
    }
  }

  IconData _getStatusIcon(String status) {
    switch (status) {
      case 'pending':
        return Icons.access_time_rounded;
      case 'diproses':
        return Icons.local_shipping_rounded;
      case 'dikirim':
        return Icons.local_shipping_rounded;
      case 'tiba':
        return Icons.location_on_rounded;
      case 'siap_diambil':
        return Icons.storefront_rounded;
      case 'selesai':
        return Icons.check_circle_rounded;
      case 'dibatalkan':
        return Icons.cancel_rounded;
      default:
        return Icons.help_outline_rounded;
    }
  }

  String _getStatusLabel(String status) {
    switch (status) {
      case 'pending':
        return 'Menunggu Pembayaran';
      case 'diproses':
        return 'Diproses';
      case 'dikirim':
        return 'Dikirim';
      case 'tiba':
        return 'Tiba di Lokasi';
      case 'siap_diambil':
        return 'Siap Diambil';
      case 'selesai':
        return 'Selesai';
      case 'dibatalkan':
        return 'Dibatalkan';
      default:
        return status;
    }
  }

  void _showErrorSnackBar(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: Colors.red),
    );
  }

  // ── Build ──────────────────────────────────────────────────────────────────
  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah Android) sekarang menyesuaikan
    // warna background halaman ini (kBgGrey), bukan abu-abu default OS —
    // konsisten dengan pola di halaman-halaman lain.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: kBgGrey,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: kBgGrey,
        appBar: _buildAppBar(),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: Column(
              children: [
                _buildFilterBar(),
                Expanded(child: _buildBody()),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ── AppBar ─────────────────────────────────────────────────────────────────
  PreferredSizeWidget _buildAppBar() {
    return AppBar(
      backgroundColor: primaryGreen,
      elevation: 0,
      automaticallyImplyLeading: false,
      title: Text(
        'Riwayat Pesanan',
        style: TextStyle(
          color: Colors.white,
          fontSize: ResponsiveHelper.sp(context, 17),
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  // ── Filter bar ─────────────────────────────────────────────────────────────
  Widget _buildFilterBar() {
    return Container(
      color: Colors.white,
      child: Column(
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 3.2),
              vertical: ResponsiveHelper.hp(context, 1.2),
            ),
            child: Row(
              children: _filters.map((f) {
                final isActive = _selectedFilter == f;
                return GestureDetector(
                  onTap: () => _applyFilter(f),
                  child: AnimatedContainer(
                    duration: Duration(milliseconds: 200),
                    margin: EdgeInsets.only(
                      right: ResponsiveHelper.wp(context, 2.1),
                    ),
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 4.3),
                      vertical: ResponsiveHelper.hp(context, 0.9),
                    ),
                    decoration: BoxDecoration(
                      color: isActive ? primaryGreen : Colors.transparent,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color: isActive ? primaryGreen : Colors.grey.shade300,
                        width: 1.5,
                      ),
                    ),
                    child: Text(
                      f,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12.5),
                        fontWeight: isActive
                            ? FontWeight.w700
                            : FontWeight.w500,
                        color: isActive ? Colors.white : Colors.grey.shade600,
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
          ),
          Container(height: 1, color: Colors.grey.shade100),
        ],
      ),
    );
  }

  // ── Body ───────────────────────────────────────────────────────────────────
  Widget _buildBody() {
    if (_isLoading) {
      return Center(child: CircularProgressIndicator(color: primaryGreen));
    }

    if (_filteredPesanans.isEmpty) {
      return _buildEmptyState();
    }

    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: _fetchPesanans,
      child: ListView.builder(
        physics: ClampingScrollPhysics(),
        // FIX: card pesanan terakhir sebelumnya berisiko mepet ke
        // gesture-nav bar karena padding bawah cuma nilai statis kecil.
        // Sekarang ditambah ResponsiveHelper.bottomSafeAreaPadding()
        // supaya selalu ada jarak aman di ujung list, sama seperti fix
        // di DetailPesananScreen.
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.hp(context, 1.5),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.hp(context, 3.0) +
              ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        itemCount: _filteredPesanans.length,
        itemBuilder: (_, i) => _buildPesananCard(_filteredPesanans[i]),
      ),
    );
  }

  // ── Empty state ────────────────────────────────────────────────────────────
  Widget _buildEmptyState() {
    return Center(
      child: Padding(
        padding: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 10.7),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 32.0).clamp(114.0, 128.0),
              height: ResponsiveHelper.wp(context, 32.0).clamp(114.0, 128.0),
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.receipt_long_rounded,
                size: ResponsiveHelper.sp(context, 56),
                color: primaryGreen.withOpacity(0.4),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
            Text(
              _selectedFilter == 'Semua'
                  ? 'Belum ada transaksi'
                  : 'Tidak ada pesanan "$_selectedFilter"',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 15),
                fontWeight: FontWeight.w700,
                color: Color(0xFF1E1E1E),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              _selectedFilter == 'Semua'
                  ? 'Tunggu apa lagi, belanja sekarang!'
                  : 'Coba pilih filter lain',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.grey.shade500,
                height: 1.5,
              ),
            ),
            if (_selectedFilter == 'Semua') ...[
              SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
              SizedBox(
                width: ResponsiveHelper.wp(context, 42.7).clamp(140.0, 200.0),
                height: ResponsiveHelper.hp(context, 5.4).clamp(40.0, 50.0),
                child: ElevatedButton(
                  onPressed: () {
                    CustomerHomeScreen.bottomNavIndex.value = 1;
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryGreen,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    elevation: 0,
                  ),
                  child: Text(
                    'Yuk, Belanja',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
                    ),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ── Card pesanan ───────────────────────────────────────────────────────────
  Widget _buildPesananCard(PesananModel pesanan) {
    final statusColor = _getStatusColor(pesanan.status);
    final statusBg = _getStatusBgColor(pesanan.status);
    final statusIcon = _getStatusIcon(pesanan.status);
    final statusLabel = _getStatusLabel(pesanan.status);

    final bool isPickup = pesanan.metodePengiriman == 'pickup';
    final String methodLabel = isPickup ? 'Pickup' : 'Delivery';
    final Color methodBg = isPickup ? Color(0xFFE8F5E9) : Color(0xFFD0E8FF);
    final Color methodColor = isPickup ? Color(0xFF1B5E20) : Color(0xFF0D47A1);

    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 10,
            offset: Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(16),
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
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
              builder: (_) => Center(child: CircularProgressIndicator()),
            );
            try {
              final data = await PesananService.getPesananDetail(
                token,
                pesanan.id,
              );
              if (!mounted) return;
              navigator.pop();
              if (!mounted) return;
              final fullPesanan = PesananModel.fromJson(data);
              await navigator.push(
                MaterialPageRoute(
                  builder: (_) => DetailPesananScreen(pesanan: fullPesanan),
                ),
              );
            } catch (e) {
              if (mounted) Navigator.of(context).pop();
              NotificationHelper.showError(
                'Gagal mengambil detail pesanan: $e',
              );
            }
          },
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // ── Header ──────────────────────────────────────────────────────
              Padding(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 3.7),
                  ResponsiveHelper.hp(context, 1.7),
                  ResponsiveHelper.wp(context, 3.7),
                  ResponsiveHelper.hp(context, 1.2),
                ),
                child: Row(
                  children: [
                    Container(
                      width: ResponsiveHelper.wp(
                        context,
                        11.7,
                      ).clamp(38.0, 52.0),
                      height: ResponsiveHelper.wp(
                        context,
                        11.7,
                      ).clamp(38.0, 52.0),
                      decoration: BoxDecoration(
                        color: primaryGreen.withOpacity(0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child:
                            pesanan.firstProductFoto != null &&
                                pesanan.firstProductFoto!.isNotEmpty
                            ? Image.network(
                                pesanan.firstProductFoto!,
                                width: ResponsiveHelper.wp(
                                  context,
                                  11.7,
                                ).clamp(38.0, 52.0),
                                height: ResponsiveHelper.wp(
                                  context,
                                  11.7,
                                ).clamp(38.0, 52.0),
                                fit: BoxFit.cover,
                                errorBuilder: (context, error, stackTrace) {
                                  return Icon(
                                    Icons.inventory_2_rounded,
                                    color: primaryGreen,
                                    size: ResponsiveHelper.sp(context, 24),
                                  );
                                },
                              )
                            : Center(
                                child: Icon(
                                  Icons.inventory_2_rounded,
                                  color: primaryGreen,
                                  size: ResponsiveHelper.sp(context, 24),
                                ),
                              ),
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            PesananFormatHelper.formatNomorTransaksi(
                              pesanan.id,
                              pesanan.createdAt,
                            ),
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 10.5),
                              fontWeight: FontWeight.w700,
                              color: Colors.grey.shade400,
                              letterSpacing: 0.3,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                          Text(
                            pesanan.firstProductName ??
                                'Pesanan ${PesananFormatHelper.formatNomorTransaksi(pesanan.id, pesanan.createdAt)}',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 14),
                              fontWeight: FontWeight.w800,
                              color: Color(0xFF1E1E1E),
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                          Text(
                            [
                              _formatDate(pesanan.createdAt),
                              if (pesanan.totalProducts > 1)
                                '+${pesanan.totalProducts - 1} produk lainnya',
                            ].join(' • '),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11),
                              color: Colors.grey.shade500,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                          Wrap(
                            spacing: ResponsiveHelper.wp(context, 1.6),
                            runSpacing: ResponsiveHelper.hp(context, 0.7),
                            children: [
                              Container(
                                padding: EdgeInsets.symmetric(
                                  horizontal: ResponsiveHelper.wp(context, 2.7),
                                  vertical: ResponsiveHelper.hp(context, 0.6),
                                ),
                                decoration: BoxDecoration(
                                  color: statusBg,
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      statusIcon,
                                      size: ResponsiveHelper.sp(context, 13),
                                      color: statusColor,
                                    ),
                                    SizedBox(
                                      width: ResponsiveHelper.wp(context, 1.1),
                                    ),
                                    Text(
                                      statusLabel,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontSize: ResponsiveHelper.sp(
                                          context,
                                          11,
                                        ),
                                        fontWeight: FontWeight.w700,
                                        color: statusColor,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              if (pesanan.luarJamOperasional)
                                Container(
                                  padding: EdgeInsets.symmetric(
                                    horizontal: ResponsiveHelper.wp(
                                      context,
                                      2.1,
                                    ),
                                    vertical: ResponsiveHelper.hp(context, 0.5),
                                  ),
                                  decoration: BoxDecoration(
                                    color: Color(0xFFFFF8E1),
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(
                                      color: Color(0xFFFFB300),
                                    ),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Icon(
                                        Icons.access_time_rounded,
                                        size: ResponsiveHelper.sp(context, 12),
                                        color: Color(0xFF6D4C00),
                                      ),
                                      SizedBox(
                                        width: ResponsiveHelper.wp(
                                          context,
                                          1.1,
                                        ),
                                      ),
                                      Text(
                                        'Diluar Jam Operasional',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: ResponsiveHelper.sp(
                                            context,
                                            10,
                                          ),
                                          fontWeight: FontWeight.w700,
                                          color: Color(0xFF6D4C00),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              Divider(
                height: 1,
                indent: 14,
                endIndent: 14,
                color: Colors.grey.shade200.withOpacity(0.6),
              ),

              // ── Info pengiriman ──────────────────────────────────────────────
              Padding(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 3.7),
                  ResponsiveHelper.hp(context, 1.5),
                  ResponsiveHelper.wp(context, 3.7),
                  ResponsiveHelper.hp(context, 0.5),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Icon(
                          Icons.shopping_bag_outlined,
                          size: ResponsiveHelper.sp(context, 15),
                          color: Colors.grey.shade500,
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                        Text(
                          'Metode Pembelian:',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11),
                            color: Colors.grey.shade500,
                          ),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: ResponsiveHelper.wp(context, 2.1),
                            vertical: ResponsiveHelper.hp(context, 0.5),
                          ),
                          decoration: BoxDecoration(
                            color: methodBg,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            methodLabel,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 10),
                              fontWeight: FontWeight.w700,
                              color: methodColor,
                            ),
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          Icons.location_on_outlined,
                          size: ResponsiveHelper.sp(context, 15),
                          color: Colors.grey.shade500,
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                isPickup ? 'Ambil di:' : 'Dikirim ke:',
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 11),
                                  color: Colors.grey.shade500,
                                ),
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 0.1),
                              ),
                              Text(
                                LocationHelper.removePlusCodes(
                                  isPickup
                                      ? (pesanan.toko != null
                                            ? '${pesanan.toko!.nama}\n${pesanan.toko!.alamat}'
                                            : pesanan.alamatPengiriman)
                                      : pesanan.alamatPengiriman,
                                ),
                                maxLines: isPickup ? 3 : 2,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 12),
                                  fontWeight: FontWeight.w600,
                                  color: Colors.grey.shade700,
                                  height: 1.4,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

              if (pesanan.metodePembayaran != null)
                Padding(
                  padding: EdgeInsets.fromLTRB(
                    ResponsiveHelper.wp(context, 3.7),
                    ResponsiveHelper.hp(context, 1.0),
                    ResponsiveHelper.wp(context, 3.7),
                    ResponsiveHelper.hp(context, 0.0),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        _getMetodePembayaranIcon(pesanan.metodePembayaran),
                        size: ResponsiveHelper.sp(context, 15),
                        color: Colors.grey.shade500,
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                      Expanded(
                        child: Text(
                          _getMetodePembayaranLabel(pesanan.metodePembayaran),
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            fontWeight: FontWeight.w600,
                            color: Colors.grey.shade700,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

              // ── Catatan (kalau ada) ──────────────────────────────────────────
              if (pesanan.catatan != null && pesanan.catatan!.isNotEmpty)
                Padding(
                  padding: EdgeInsets.fromLTRB(
                    ResponsiveHelper.wp(context, 3.7),
                    ResponsiveHelper.hp(context, 0.7),
                    ResponsiveHelper.wp(context, 3.7),
                    ResponsiveHelper.hp(context, 0.0),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.notes_rounded,
                        size: ResponsiveHelper.sp(context, 14),
                        color: Colors.grey.shade400,
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                      Expanded(
                        child: Text(
                          pesanan.catatan!,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11.5),
                            color: Colors.grey.shade500,
                            fontStyle: FontStyle.italic,
                            height: 1.4,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Divider(
                height: 1,
                indent: 14,
                endIndent: 14,
                color: Colors.grey.shade200.withOpacity(0.6),
              ),

              // ── Total & tombol aksi ──────────────────────────────────────────
              Padding(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 3.7),
                  ResponsiveHelper.hp(context, 1.5),
                  ResponsiveHelper.wp(context, 3.7),
                  ResponsiveHelper.hp(context, 1.7),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Total Pembayaran',
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11),
                              color: Colors.grey.shade500,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                          Text(
                            _formatRupiah(pesanan.totalHarga),
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 16),
                              fontWeight: FontWeight.w800,
                              color: primaryGreen,
                            ),
                          ),
                          if (pesanan.firstProductQty > 0) ...[
                            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                            Container(
                              padding: EdgeInsets.symmetric(
                                horizontal: ResponsiveHelper.wp(context, 2.1),
                                vertical: ResponsiveHelper.hp(context, 0.4),
                              ),
                              decoration: BoxDecoration(
                                color: Colors.grey.shade100,
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                'Jumlah: x${pesanan.firstProductQty}',
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 10.5),
                                  fontWeight: FontWeight.w600,
                                  color: Colors.grey.shade600,
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                    _buildActionButtons(pesanan),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ── Tombol aksi per status ─────────────────────────────────────────────────
  Widget _buildActionButtons(PesananModel pesanan) {
    switch (pesanan.status) {
      case 'pending':
        return Row(
          children: [
            _primaryButton('Bayar Sekarang', Icons.payment_rounded, () async {
              final result = await Navigator.push<bool?>(
                context,
                MaterialPageRoute(
                  builder: (_) => BayarSekarangScreen(pesanan: pesanan),
                ),
              );
              if (result == true) {
                await _fetchPesanans();
              }
            }),
            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
            _cancelButton(pesanan),
          ],
        );

      case 'diproses':
        return Row(
          children: [
            _outlineButton('Lihat Detail', () async {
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
                builder: (_) => Center(child: CircularProgressIndicator()),
              );
              try {
                final data = await PesananService.getPesananDetail(
                  token,
                  pesanan.id,
                );
                if (!mounted) return;
                navigator.pop();
                if (!mounted) return;
                final fullPesanan = PesananModel.fromJson(data);
                await navigator.push(
                  MaterialPageRoute(
                    builder: (_) => DetailPesananScreen(pesanan: fullPesanan),
                  ),
                );
              } catch (e) {
                if (mounted) Navigator.of(context).pop();
                NotificationHelper.showError(
                  'Gagal mengambil detail pesanan: $e',
                );
              }
            }),
            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
            _cancelButton(pesanan),
          ],
        );

      case 'dikirim':
        return _outlineButton('Lacak Pesanan', () {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => LacakPesananScreen(pesanan: pesanan),
            ),
          );
        });

      case 'tiba':
        return _outlineButton('Lacak Pesanan', () {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => LacakPesananScreen(pesanan: pesanan),
            ),
          );
        });

      case 'selesai':
        return FutureBuilder<bool>(
          future: _isOrderReviewed(pesanan.id),
          builder: (context, snapshot) {
            final isLoading =
                snapshot.connectionState == ConnectionState.waiting;
            final isReviewed = snapshot.data == true;
            final buttonLabel = isLoading
                ? 'Memuat...'
                : (isReviewed ? 'Detail Pesanan' : 'Beri Ulasan');

            return Row(
              children: [
                _outlineButton('Beli Lagi', () async {
                  if (pesanan.firstProductId == null) {
                    CustomerHomeScreen.bottomNavIndex.value = 1;
                    return;
                  }
                  try {
                    final detail = await BarangService.getBarangDetail(
                      _token,
                      pesanan.firstProductId!,
                    );
                    if (detail.isNotEmpty && mounted) {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => DetailBarangScreen(
                            barang: BarangModel.fromJson(
                              Map<String, dynamic>.from(detail),
                            ),
                          ),
                        ),
                      );
                    } else {
                      CustomerHomeScreen.bottomNavIndex.value = 1;
                    }
                  } catch (e) {
                    CustomerHomeScreen.bottomNavIndex.value = 1;
                  }
                }),
                SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                _outlineButton(buttonLabel, () async {
                  if (isLoading) return;
                  if (isReviewed) {
                    _showPesananDetail(pesanan);
                    return;
                  }

                  // Cek dulu berapa item yang belum diulas.
                  showDialog(
                    context: context,
                    barrierDismissible: false,
                    builder: (_) =>
                        const Center(child: CircularProgressIndicator()),
                  );

                  try {
                    final result = await UlasanService.getItemsForReview(
                      _token,
                      pesanan.id,
                    );
                    if (!mounted) return;
                    Navigator.of(context, rootNavigator: true).pop();

                    if (result['success'] != true) {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => RatingUlasanPage(pesanan: pesanan),
                        ),
                      );
                      return;
                    }

                    final items = (result['items'] as List<dynamic>)
                        .map((e) => Map<String, dynamic>.from(e as Map))
                        .toList();
                    final belumDiulas = items
                        .where((item) => item['sudah_diulas'] != true)
                        .toList();

                    if (belumDiulas.length == 1) {
                      // Cuma 1 item belum diulas -> langsung ke halaman Tulis Ulasan.
                      final user = context.read<UserProvider>().user;
                      final userId =
                          int.tryParse(user?['id']?.toString() ?? '0') ?? 0;
                      final item = belumDiulas.first;

                      if (!mounted) return;
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => UlasanScreen(
                            barangId: item['barang_id'] as int,
                            pesananId: pesanan.id,
                            userId: userId,
                            barangName: item['nama']?.toString(),
                          ),
                        ),
                      );
                    } else {
                      // Lebih dari 1 item belum diulas -> tetap ke halaman pilih produk.
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => RatingUlasanPage(pesanan: pesanan),
                        ),
                      );
                    }
                  } catch (e) {
                    if (mounted)
                      Navigator.of(context, rootNavigator: true).pop();
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => RatingUlasanPage(pesanan: pesanan),
                      ),
                    );
                  }
                }),
              ],
            );
          },
        );

      case 'dibatalkan':
        return _outlineButton('Lihat Detail', () async {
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
            builder: (_) => Center(child: CircularProgressIndicator()),
          );
          try {
            final data = await PesananService.getPesananDetail(
              token,
              pesanan.id,
            );
            if (!mounted) return;
            navigator.pop();
            if (!mounted) return;
            final fullPesanan = PesananModel.fromJson(data);
            await navigator.push(
              MaterialPageRoute(
                builder: (_) => DetailPesananScreen(pesanan: fullPesanan),
              ),
            );
          } catch (e) {
            if (mounted) Navigator.of(context).pop();
            NotificationHelper.showError('Gagal mengambil detail pesanan: $e');
          }
        });

      default:
        return _outlineButton('Lihat Detail', () async {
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
            builder: (_) => Center(child: CircularProgressIndicator()),
          );
          try {
            final data = await PesananService.getPesananDetail(
              token,
              pesanan.id,
            );
            if (!mounted) return;
            navigator.pop();
            if (!mounted) return;
            final fullPesanan = PesananModel.fromJson(data);
            await navigator.push(
              MaterialPageRoute(
                builder: (_) => DetailPesananScreen(pesanan: fullPesanan),
              ),
            );
          } catch (e) {
            if (mounted) Navigator.of(context).pop();
            NotificationHelper.showError('Gagal mengambil detail pesanan: $e');
          }
        });
    }
  }

  Widget _primaryButton(String label, IconData? icon, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 3.7),
          vertical: ResponsiveHelper.hp(context, 1.1),
        ),
        decoration: BoxDecoration(
          color: primaryGreen,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) ...[
              Icon(
                icon,
                size: ResponsiveHelper.sp(context, 14),
                color: Colors.white,
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.3)),
            ],
            Text(
              label,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 12),
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _outlineButton(String label, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 3.7),
          vertical: ResponsiveHelper.hp(context, 1.1),
        ),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: primaryGreen, width: 1.5),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 12),
            fontWeight: FontWeight.w700,
            color: primaryGreen,
          ),
        ),
      ),
    );
  }

  Widget _cancelButton(PesananModel pesanan) {
    return GestureDetector(
      onTap: () async {
        final alasan = await showAlasanPembatalanSheet(context);
        if (alasan == null || !mounted) return;

        final confirmed = await showDialog<bool>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            backgroundColor: Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            titlePadding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.hp(context, 2.5),
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.hp(context, 0.0),
            ),
            contentPadding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.hp(context, 1.5),
              ResponsiveHelper.wp(context, 5.3),
              ResponsiveHelper.hp(context, 1.0),
            ),
            actionsPadding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4.3),
              ResponsiveHelper.hp(context, 0.0),
              ResponsiveHelper.wp(context, 4.3),
              ResponsiveHelper.hp(context, 2.0),
            ),
            title: Row(
              children: [
                Container(
                  width: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
                  height: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
                  decoration: BoxDecoration(
                    color: Colors.red.withOpacity(0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    Icons.warning_amber_rounded,
                    color: Colors.red,
                    size: ResponsiveHelper.sp(context, 18),
                  ),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                Expanded(
                  child: Text(
                    'Yakin ingin membatalkan pesanan ini?',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 16),
                      fontWeight: FontWeight.w800,
                    ),
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            content: Text(
              'Tindakan ini akan membatalkan pesanan yang sedang berlangsung. Anda tetap bisa melihat statusnya di riwayat pesanan.',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.black54,
                height: 1.45,
              ),
            ),
            actions: [
              Flexible(
                child: TextButton(
                  onPressed: () => Navigator.of(dialogContext).pop(false),
                  style: TextButton.styleFrom(
                    foregroundColor: Colors.grey.shade700,
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 4.3),
                      vertical: ResponsiveHelper.hp(context, 1.2),
                    ),
                  ),
                  child: Text(
                    'Batal',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
              Flexible(
                child: ElevatedButton(
                  onPressed: () => Navigator.of(dialogContext).pop(true),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.red,
                    elevation: 0,
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 4.8),
                      vertical: ResponsiveHelper.hp(context, 1.2),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Text(
                    'Ya, Batalkan',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ],
          ),
        );

        if (confirmed != true || !mounted) return;

        try {
          await PesananService.cancelPesanan(_token, pesanan.id, alasan);
          if (!mounted) return;
          await _fetchPesanans();
        } catch (e) {
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
          );
        }
      },
      child: Container(
        padding: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 3.7),
          vertical: ResponsiveHelper.hp(context, 1.1),
        ),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: Colors.red, width: 1.5),
        ),
        child: Text(
          'Batalkan',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 12),
            fontWeight: FontWeight.w700,
            color: Colors.red,
          ),
        ),
      ),
    );
  }
}
