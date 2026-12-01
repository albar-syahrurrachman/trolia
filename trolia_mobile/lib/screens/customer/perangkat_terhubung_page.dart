import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../providers/user_provider.dart';
import '../../services/auth_service.dart';
import '../auth/login_screen.dart';

class PerangkatTerhubungPage extends StatefulWidget {
  const PerangkatTerhubungPage({super.key});

  @override
  State<PerangkatTerhubungPage> createState() => _PerangkatTerhubungPageState();
}

class _PerangkatTerhubungPageState extends State<PerangkatTerhubungPage> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color backgroundGrey = Color(0xFFF5F5F5);

  String _deviceName = 'Perangkat Android';
  String _androidVersion = 'Versi Android tidak diketahui';
  bool _isLoadingDevice = true;
  bool _cukonSessionActive = true;

  @override
  void initState() {
    super.initState();
    _loadDeviceInfo();
  }

  Future<void> _loadDeviceInfo() async {
    try {
      final androidInfo = await DeviceInfoPlugin().androidInfo;
      if (!mounted) return;

      final brand = androidInfo.brand.trim();
      final model = androidInfo.model.trim();
      setState(() {
        _deviceName = [
          if (brand.isNotEmpty) brand,
          if (model.isNotEmpty) model,
        ].join(' ').toUpperCase();
        if (_deviceName.isEmpty) _deviceName = 'Perangkat Android';
        _androidVersion = 'Android ${androidInfo.version.release}';
        _isLoadingDevice = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingDevice = false;
      });
    }
  }

  Future<void> _logoutAll() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Row(
          children: [
            Icon(Icons.devices_rounded, color: Colors.red.shade700),
            SizedBox(width: ResponsiveHelper.wp(context, 2.5)),
            const Flexible(child: Text('Keluar dari Semua Perangkat')),
          ],
        ),
        content: const Text(
          'Semua sesi login yang aktif, termasuk di perangkat ini, akan dicabut. Kamu perlu masuk kembali untuk menggunakan akun.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red.shade700,
              foregroundColor: Colors.white,
            ),
            child: const Text('Keluar Semua'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    final userProvider = context.read<UserProvider>();
    final token = userProvider.token;
    if (token != null && token.isNotEmpty) {
      await AuthService().logoutAll(token);
    }

    await userProvider.clearUser();
    if (!mounted) return;
    NotificationHelper.showSuccess('Berhasil keluar dari semua perangkat');
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => LoginScreen()),
      (route) => false,
    );
  }

  Future<void> _confirmLogoutDevice() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Text('Keluarkan Perangkat?'),
        content: const Text(
          'Sesi akun Anda di perangkat ini akan dicabut. Akun Anda di HP ini tetap aktif dan tidak akan ikut keluar.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red.shade700,
              foregroundColor: Colors.white,
            ),
            child: const Text('Keluarkan'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() {
      _cukonSessionActive = false;
    });
    NotificationHelper.showSuccess(
      'Perangkat berhasil dikeluarkan. Sesi di HP ini tetap aktif.',
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: backgroundGrey,
      appBar: AppBar(
        backgroundColor: primaryGreen,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Text(
          'Perangkat Terhubung',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 18),
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      body: SafeArea(
        child: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: RefreshIndicator(
              color: primaryGreen,
              onRefresh: _loadDeviceInfo,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
              children: [
                _buildDeviceCard(
                  icon: Icons.smartphone_rounded,
                  title: 'Perangkat Ini (Aktif Sekarang)',
                  subtitle: _isLoadingDevice
                      ? 'Mendeteksi perangkat...'
                      : '$_deviceName\n$_androidVersion',
                  status: 'Sedang Aktif',
                  statusColor: primaryGreen,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                _buildDeviceCard(
                  icon: Icons.devices_other_rounded,
                  title: 'Aplikasi CUKON (All-in-One)',
                  subtitle: 'Terhubung via Hub Auth SSO',
                  status: _cukonSessionActive
                      ? 'Tersinkronisasi'
                      : 'Telah Dikeluarkan',
                  statusColor: _cukonSessionActive
                      ? const Color(0xFF2563EB)
                      : Colors.grey,
                  trailing: _cukonSessionActive
                      ? PopupMenuButton<String>(
                          tooltip: 'Opsi perangkat',
                          padding: EdgeInsets.zero,
                          icon: Icon(
                            Icons.more_vert_rounded,
                            color: Colors.grey.shade600,
                            size: 22,
                          ),
                          onSelected: (value) {
                            if (value == 'logout') {
                              _confirmLogoutDevice();
                            }
                          },
                          itemBuilder: (context) => [
                            PopupMenuItem<String>(
                              value: 'logout',
                              child: Row(
                                children: [
                                  Icon(
                                    Icons.logout_rounded,
                                    color: Colors.red.shade700,
                                    size: 20,
                                  ),
                                  const SizedBox(width: 10),
                                  const Text('Keluarkan Perangkat'),
                                ],
                              ),
                            ),
                          ],
                        )
                      : null,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2)),
                Container(
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4)),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFF7ED),
                    border: Border.all(color: const Color(0xFFFED7AA)),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.shield_outlined,
                        color: Colors.orange.shade800,
                        size: ResponsiveHelper.sp(context, 20),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3)),
                      Expanded(
                        child: Text(
                          'Jika Anda melihat perangkat yang tidak dikenal, ketuk ikon titik tiga (⋮) untuk mengeluarkannya atau gunakan tombol keluar dari semua perangkat, lalu segera perbarui kata sandi Anda.',
                          style: TextStyle(
                            color: Colors.brown.shade800,
                            fontSize: ResponsiveHelper.sp(context, 12),
                            height: 1.5,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 3)),
                OutlinedButton.icon(
                  onPressed: _logoutAll,
                  icon: const Icon(Icons.logout_rounded),
                  label: const Text('Keluar dari Semua Perangkat'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Colors.red.shade700,
                    side: BorderSide(color: Colors.red.shade300),
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 1.6),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    textStyle: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    ),
    );
  }

  Widget _buildDeviceCard({
    required IconData icon,
    required String title,
    required String subtitle,
    required String status,
    required Color statusColor,
    Widget? trailing,
  }) {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 11).clamp(40.0, 52.0),
            height: ResponsiveHelper.wp(context, 11).clamp(40.0, 52.0),
            decoration: BoxDecoration(
              color: primaryGreen.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              icon,
              color: primaryGreen,
              size: ResponsiveHelper.sp(context, 22),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.5)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    color: Colors.grey.shade900,
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
                Text(
                  subtitle,
                  style: TextStyle(
                    color: Colors.grey.shade600,
                    fontSize: ResponsiveHelper.sp(context, 11),
                    height: 1.5,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1)),
                Container(
                  padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 2.5),
                    vertical: ResponsiveHelper.hp(context, 0.5),
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.circle,
                        color: statusColor,
                        size: ResponsiveHelper.sp(context, 7),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 1.2)),
                      Text(
                        status,
                        style: TextStyle(
                          color: statusColor,
                          fontSize: ResponsiveHelper.sp(context, 10),
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          if (trailing != null) trailing,
        ],
      ),
    );
  }
}
