import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:trolia_mobile/helpers/error_message_helper.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/pesanan_model.dart';
import '../../services/pesanan_service.dart';
import '../../services/storage_service.dart';
import '../../helpers/pesanan_format_helper.dart';
import '../../helpers/notification_helper.dart';

class LacakPesananScreen extends StatefulWidget {
  final PesananModel pesanan;

  const LacakPesananScreen({Key? key, required this.pesanan}) : super(key: key);

  @override
  State<LacakPesananScreen> createState() => _LacakPesananScreenState();
}

class _LacakPesananScreenState extends State<LacakPesananScreen> with WidgetsBindingObserver {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();
  Timer? _pollingTimer;

  String _currentStatus = '';
  List<Map<String, dynamic>> _trackings = [];
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _currentStatus = widget.pesanan.status;
    _loadTracking();
    _startPolling();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pollingTimer?.cancel();
    super.dispose();
  }

  bool get _isStatusFinal => _currentStatus == 'selesai' || _currentStatus == 'dibatalkan';

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      if (!_isStatusFinal) {
        _loadTracking(silent: true);
        _startPolling();
      }
    } else if (state == AppLifecycleState.paused) {
      _pollingTimer?.cancel();
    }
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    if (_isStatusFinal) return;
    _pollingTimer = Timer.periodic(Duration(seconds: 10), (_) {
      _loadTracking(silent: true);
    });
  }

  Future<void> _loadTracking({bool silent = false}) async {
    try {
      if (!silent) setState(() => _isLoading = true);
      final token = await _storageService.getToken() ?? '';
      if (token.isEmpty) return;

      final data = await PesananService.getTracking(token, widget.pesanan.id);
      if (!mounted) return;

      final newStatus = data['status'] as String? ?? _currentStatus;
      final rawTrackings = data['trackings'] as List<dynamic>? ?? [];
      final trackings = rawTrackings
          .map((e) => e as Map<String, dynamic>)
          .toList();

      if (newStatus != _currentStatus && silent) {
        _showStatusUpdateSnackBar(newStatus);
      }

      setState(() {
        _currentStatus = newStatus;
        _trackings = trackings;
        _isLoading = false;
        _errorMessage = null;
      });

      if (_isStatusFinal) {
        _pollingTimer?.cancel();
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = friendlyErrorMessage(e);
      });
    }
  }

  void _showStatusUpdateSnackBar(String status) {
    NotificationHelper.showSuccess('Status diperbarui: ${_getLabelForStatus(status)}');
  }

  final List<Map<String, dynamic>> _timelineSteps = [
    {
      'status': 'pending',
      'label': 'Pesanan Dibuat',
      'icon': Icons.receipt_long_rounded,
    },
    {
      'status': 'diproses',
      'label': 'Pesanan Diproses',
      'icon': Icons.inventory_2_rounded,
    },
    {
      'status': 'dikirim',
      'label': 'Pesanan Dikirim',
      'icon': Icons.local_shipping_rounded,
    },
    {
      'status': 'tiba',
      'label': 'Kurir Tiba di Lokasi',
      'icon': Icons.location_on_rounded,
    },
    {
      'status': 'selesai',
      'label': 'Pesanan Selesai',
      'icon': Icons.check_circle_rounded,
    },
  ];

  String _getLabelForStatus(String status) {
    final step = _timelineSteps.firstWhere(
      (s) => s['status'] == status,
      orElse: () => {'label': status},
    );
    return step['label'] as String;
  }

  int get _currentStepIndex {
    if (_currentStatus == 'dibatalkan') return -1;
    final idx = _timelineSteps.indexWhere((s) => s['status'] == _currentStatus);
    return idx < 0 ? 0 : idx;
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  String _formatDateTime(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      final wibDate = utcDate.add(Duration(hours: 7));
      final months = [
        '', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
      ];
      return '${wibDate.day} ${months[wibDate.month]} ${wibDate.year} • ${wibDate.hour.toString().padLeft(2, '0')}:${wibDate.minute.toString().padLeft(2, '0')}';
    } catch (_) {
      return dateString;
    }
  }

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
            constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
            child: _isLoading
                ? Center(child: CircularProgressIndicator(color: primaryGreen))
                : _errorMessage != null
                    ? _buildError()
                    : RefreshIndicator(
                        color: primaryGreen,
                        onRefresh: () => _loadTracking(),
                        child: SingleChildScrollView(
                          physics: AlwaysScrollableScrollPhysics(),
                          // FIX: tambah safe-area bawah supaya card terakhir
                          // (_buildRealTimeInfo) tidak mepet ke gesture-nav bar,
                          // sama seperti fix di DetailPesananScreen & PesananScreen.
                          padding: EdgeInsets.fromLTRB(
                            ResponsiveHelper.wp(context, 3.7),
                            ResponsiveHelper.wp(context, 3.7),
                            ResponsiveHelper.wp(context, 3.7),
                            ResponsiveHelper.wp(context, 3.7) + ResponsiveHelper.bottomSafeAreaPadding(context),
                          ),
                          child: Column(
                            children: [
                              _buildInfoCard(),
                              SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                              if (_currentStatus == 'dibatalkan')
                                _buildDibatalkanCard()
                              else
                                _buildTimeline(),
                              SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                              _buildRealTimeInfo(),
                            ],
                          ),
                        ),
                      ),
          ),
        ),
      ),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    return AppBar(
      backgroundColor: primaryGreen,
      elevation: 0,
      leading: IconButton(
        icon: Icon(Icons.arrow_back_rounded, color: Colors.white),
        onPressed: () => Navigator.pop(context),
      ),
      title: Row(
        children: [
          Text(
            'Lacak Pesanan',
            style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 17), fontWeight: FontWeight.w800),
          ),
          if (!_isStatusFinal) ...[
            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
            const _LiveIndicator(),
          ],
        ],
      ),
      actions: [
        IconButton(
          icon: Icon(Icons.refresh_rounded, color: Colors.white),
          onPressed: () => _loadTracking(),
          tooltip: 'Refresh',
        ),
      ],
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 6.4)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.error_outline_rounded, size: ResponsiveHelper.sp(context, 60), color: Colors.red.shade300),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            Text(_errorMessage!,
                textAlign: TextAlign.center,
                style: TextStyle(color: Colors.red)),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            ElevatedButton(
              onPressed: () => _loadTracking(),
              style: ElevatedButton.styleFrom(
                  backgroundColor: primaryGreen, elevation: 0),
              child: Text('Coba Lagi',
                  style: TextStyle(color: Colors.white)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoCard() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 8, offset: Offset(0, 2)),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 1.9)),
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(Icons.local_shipping_rounded, size: ResponsiveHelper.sp(context, 18), color: primaryGreen),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pesanan ${PesananFormatHelper.formatNomorTransaksi(widget.pesanan.id, widget.pesanan.createdAt)}',
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w800, color: Color(0xFF1E1E1E)),
                    ),
                    Text(
                      _getLabelForStatus(_currentStatus),
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: primaryGreen, fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          Divider(height: 1),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          Row(
            children: [
              Icon(Icons.location_on_outlined, size: ResponsiveHelper.sp(context, 14), color: Colors.grey.shade500),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Expanded(
                child: Text(
                  LocationHelper.removePlusCodes(
                    widget.pesanan.alamatPengiriman,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600, height: 1.4),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Total Pembayaran', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade500)),
              Text(
                _formatRupiah(widget.pesanan.totalHarga),
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w800, color: primaryGreen),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildDibatalkanCard() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.red.shade50,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.red.shade200),
      ),
      child: Row(
        children: [
          Icon(Icons.cancel_rounded, color: Colors.red.shade400, size: ResponsiveHelper.sp(context, 40)),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Pesanan Dibatalkan',
                    style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w800, color: Colors.red.shade700)),
                SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                Text('Pesanan ini telah dibatalkan.',
                    style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.red.shade400, height: 1.4)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTimeline() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 8, offset: Offset(0, 2)),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Status Pengiriman',
              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w800, color: Color(0xFF1E1E1E))),
          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
          ...List.generate(_timelineSteps.length, (i) {
            final step = _timelineSteps[i];
            final isDone = i <= _currentStepIndex;
            final isCurrent = i == _currentStepIndex;
            final isLast = i == _timelineSteps.length - 1;

            final trackingData = _trackings.where((t) => t['status'] == step['status']).lastOrNull;
            final timeStr = trackingData != null
                ? _formatDateTime(trackingData['created_at'] as String)
                : null;
            final keterangan = trackingData != null
                ? trackingData['keterangan'] as String? ?? ''
                : '';

            final connectorColor = isDone ? primaryGreen : Colors.grey.shade200;

            return ConstrainedBox(
              constraints: BoxConstraints(minHeight: 76),
              child: IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    SizedBox(
                      width: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 46.0),
                      child: Column(
                        children: [
                          AnimatedContainer(
                            duration: Duration(milliseconds: 400),
                            width: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
              height: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
                            decoration: BoxDecoration(
                              color: isDone ? primaryGreen : Colors.grey.shade200,
                              shape: BoxShape.circle,
                              boxShadow: isCurrent
                                  ? [BoxShadow(color: primaryGreen.withOpacity(0.3), blurRadius: 8, spreadRadius: 2)]
                                  : [],
                            ),
                            child: Icon(step['icon'] as IconData,
                                color: isDone ? Colors.white : Colors.grey.shade400, size: ResponsiveHelper.sp(context, 18)),
                          ),
                          if (!isLast)
                            Expanded(
                              child: Container(
                                width: 2,
                                margin: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.7)),
                                color: connectorColor,
                              ),
                            ),
                        ],
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                    Expanded(
                      child: Padding(
                        padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.5), bottom: isLast ? 0 : 12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Text(
                                  step['label'] as String,
                                  style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 13),
                                    fontWeight: isCurrent ? FontWeight.w800 : FontWeight.w600,
                                    color: isDone ? Color(0xFF1E1E1E) : Colors.grey.shade400,
                                  ),
                                ),
                                if (isCurrent) ...[
                                  SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                                  Container(
                                    padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 1.9), vertical: ResponsiveHelper.hp(context, 0.2)),
                                    decoration: BoxDecoration(
                                      color: primaryGreen,
                                      borderRadius: BorderRadius.circular(10),
                                    ),
                                    child: Text('Sekarang',
                                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 9), fontWeight: FontWeight.w700, color: Colors.white)),
                                  ),
                                ],
                              ],
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                            if (isDone && keterangan.isNotEmpty)
                              Text(keterangan,
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11.5), color: Colors.grey.shade600, height: 1.4)),
                            if (isDone && timeStr != null) ...[
                              SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                              Text(timeStr,
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 10.5), color: Colors.grey.shade400)),
                            ],
                            if (!isDone)
                              Text('Menunggu...',
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11.5), color: Colors.grey.shade400)),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            );
          }),
        ],
      ),
    );
  }


  Widget _buildRealTimeInfo() {
    if (_isStatusFinal) {
      final isSelesai = _currentStatus == 'selesai';
      return Container(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
        decoration: BoxDecoration(
          color: (isSelesai ? primaryGreen : Colors.red).withOpacity(0.06),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: (isSelesai ? primaryGreen : Colors.red).withOpacity(0.2)),
        ),
        child: Row(
          children: [
            Icon(
              isSelesai ? Icons.check_circle_outline_rounded : Icons.cancel_outlined,
              color: isSelesai ? primaryGreen : Colors.red,
              size: ResponsiveHelper.sp(context, 18),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
            Expanded(
              child: Text(
                isSelesai
                    ? 'Pesanan ini telah selesai. Tracking tidak lagi diperbarui.'
                    : 'Pesanan ini telah dibatalkan. Tracking tidak lagi diperbarui.',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11.5), color: Colors.grey.shade700, height: 1.5),
              ),
            ),
          ],
        ),
      );
    }
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: primaryGreen.withOpacity(0.06),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: primaryGreen.withOpacity(0.2)),
      ),
      child: Row(
        children: [
          Icon(Icons.info_outline_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 18)),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: Text(
              'Status pesanan diperbarui otomatis setiap 10 detik. Kamu juga bisa tarik ke bawah atau tekan ikon refresh untuk memperbarui.',
              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11.5), color: Colors.grey.shade700, height: 1.5),
            ),
          ),
        ],
      ),
    );
  }
}

class _LiveIndicator extends StatefulWidget {
  const _LiveIndicator();

  @override
  State<_LiveIndicator> createState() => _LiveIndicatorState();
}

class _LiveIndicatorState extends State<_LiveIndicator> with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: Duration(milliseconds: 900),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return FadeTransition(
      opacity: Tween(begin: 0.3, end: 1.0).animate(_controller),
      child: Container(
        padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 1.9), vertical: ResponsiveHelper.hp(context, 0.4)),
        decoration: BoxDecoration(
          color: Colors.white.withOpacity(0.2),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.circle, size: ResponsiveHelper.sp(context, 7), color: Colors.white),
            SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
            Text('LIVE', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 9.5), fontWeight: FontWeight.w800, color: Colors.white)),
          ],
        ),
      ),
    );
  }
}