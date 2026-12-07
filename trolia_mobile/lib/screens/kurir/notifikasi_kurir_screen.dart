import 'dart:async';

import 'package:flutter/material.dart';
import 'package:trolia_mobile/helpers/error_message_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../services/notification_service.dart';
import '../../services/storage_service.dart';
import 'package:trolia_mobile/services/pesanan_service.dart';
import 'package:trolia_mobile/models/kurir_pengiriman_model.dart';
import 'package:trolia_mobile/screens/kurir/detail_pengiriman_screen.dart';

class NotifikasiKurirScreen extends StatefulWidget {
  const NotifikasiKurirScreen({super.key});

  @override
  State<NotifikasiKurirScreen> createState() => _NotifikasiKurirScreenState();
}

class _NotifikasiKurirScreenState extends State<NotifikasiKurirScreen> with WidgetsBindingObserver {
  static const Color primaryGreen = Color(0xFF2A8A26);

  bool _isLoading = true;
  bool _hasError = false;
  String _errorMessage = '';
  List<dynamic> _notifications = [];
  Timer? _pollingTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadNotifications();
    _startPolling();
  }

  Future<void> _loadNotifications({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _isLoading = true;
        _hasError = false;
        _errorMessage = '';
      });
    }

    try {
      final token = await StorageService().getToken() ?? '';
      final results = await NotificationService.getNotifications(token);
      if (!mounted) return;
      setState(() {
        _notifications = results;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      if (!silent) {
        setState(() {
          _hasError = true;
          _errorMessage = friendlyErrorMessage(e);
          _isLoading = false;
        });
      }
    }
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      _loadNotifications(silent: true);
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startPolling();
      _loadNotifications(silent: true);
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

  Future<void> _onTapNotification(Map<String, dynamic> notif) async {
    if (notif['is_read'] != true) {
      try {
        final token = await StorageService().getToken() ?? '';
        final id = notif['id'] as int;
        await NotificationService.markAsRead(token, id);
        if (!mounted) return;
        setState(() {
          notif['is_read'] = true;
        });
      } catch (e) {
        // Gagal mark as read, biarkan saja, tidak perlu mengganggu UX.
      }
    }

    final relatedType = notif['related_type'];
    final relatedId = notif['related_id'];

    if (relatedType == 'pesanan' && relatedId != null) {
      NavigatorState? navigator;
      try {
        final token = await StorageService().getToken() ?? '';
        if (token.isEmpty) {
          NotificationHelper.showError('Token tidak ditemukan');
          return;
        }
        final pesananId = int.tryParse(relatedId.toString());
        if (pesananId == null) return;
        final dialogContext = context;
        navigator = Navigator.of(dialogContext); // ignore: use_build_context_synchronously

        showDialog(
          context: dialogContext, // ignore: use_build_context_synchronously
          barrierDismissible: false,
          builder: (_) => const Center(child: CircularProgressIndicator()),
        );

        final dataByPesanan = await PesananService.getPengirimanByPesananId(token, pesananId);
        if (!mounted) return;
        final pengiriman = KurirPengirimanModel.fromJson(dataByPesanan);
        final detailData = await PesananService.getPengirimanDetail(token, pengiriman.id);
        if (!mounted) return;
        navigator.pop();
        if (!mounted) return;

        final detailPengiriman = KurirPengirimanModel.fromJson(detailData);
        await navigator.push(
          MaterialPageRoute(
            builder: (_) => DetailPengirimanScreen(pengiriman: detailPengiriman, token: token),
          ),
        );
      } catch (e) {
        if (navigator != null) navigator.pop();
        NotificationHelper.showError('Gagal mengambil detail pengiriman: $e');
      }
    }
  }

  Future<void> _markAllAsRead() async {
    try {
      final token = await StorageService().getToken() ?? '';
      final unreadCount = _notifications.where((n) => n is Map<String, dynamic> ? n['is_read'] != true : true).length;
      if (unreadCount == 0) return;

      await NotificationService.markAllAsRead(token);
      if (!mounted) return;
      setState(() {
        for (var notif in _notifications) {
          if (notif is Map<String, dynamic>) {
            notif['is_read'] = true;
          }
        }
      });
      NotificationHelper.showSuccess('Semua ditandai sudah dibaca');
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

  @override
  Widget build(BuildContext context) {
    // AppBar bawaan Flutter sudah otomatis menghormati status bar / notch,
    // jadi tidak perlu penyesuaian tambahan di sini. Yang diresponsive-kan
    // adalah ukuran font, spacing, dan icon di dalam body.
    return Scaffold(
      backgroundColor: const Color(0xFFF5F6F8),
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
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator(color: primaryGreen));
    }

    if (_hasError) {
      return Center(
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.error_outline, size: ResponsiveHelper.wp(context, 14.9), color: Colors.red.shade300),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text(
                'Gagal memuat notifikasi',
                style: TextStyle(fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(context, 14)),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              Text(
                _errorMessage,
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
              ElevatedButton(
                onPressed: _loadNotifications,
                style: ElevatedButton.styleFrom(backgroundColor: primaryGreen),
                child: Text('Coba Lagi', style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 14))),
              ),
            ],
          ),
        ),
      );
    }

    if (_notifications.isEmpty) {
      // Dibungkus LayoutBuilder + SingleChildScrollView (bukan Center biasa)
      // supaya tetap konsisten dengan pattern scrollable di screen lain,
      // dan tetap center secara vertikal baik di HP kecil maupun tablet.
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
                      Text(
                        'Belum ada notifikasi',
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.w700),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                      Text(
                        'Update pesananmu akan muncul di sini',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade500),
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

    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: _loadNotifications,
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          ResponsiveHelper.wp(context, 3.2),
          // Tambah safe-area bawah supaya item terakhir tidak mepet ke
          // gesture-nav indicator / tombol nav.
          ResponsiveHelper.wp(context, 3.2) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        itemCount: _notifications.length,
        itemBuilder: (context, index) {
          final notif = _notifications[index] as Map<String, dynamic>;
          final isRead = notif['is_read'] == true;
          final title = notif['title'] as String? ?? '-';
          final message = notif['message'] as String? ?? '';
          final createdAt = notif['created_at'] as String? ?? '';

          return Container(
            margin: const EdgeInsets.only(bottom: 10),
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
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (!isRead)
                      Padding(
                        padding: const EdgeInsets.only(top: 5, right: 8),
                        child: Container(
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(color: primaryGreen, shape: BoxShape.circle),
                        ),
                      )
                    else
                      const SizedBox(width: 16),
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
                          const SizedBox(height: 4),
                          Text(
                            message,
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600, height: 1.4),
                          ),
                          const SizedBox(height: 6),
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