import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:flutter/services.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../providers/user_provider.dart';
import '../../services/profile_service.dart';
import '../auth/login_screen.dart';
import 'alamat_saya_page.dart';
import 'ganti_kata_sandi_page.dart';
import 'perangkat_terhubung_page.dart';

class PengaturanAkunPage extends StatefulWidget {
  const PengaturanAkunPage({super.key});

  @override
  State<PengaturanAkunPage> createState() => _PengaturanAkunPageState();
}

class _PengaturanAkunPageState extends State<PengaturanAkunPage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color lightGreenBg = Color(0xFFE8F5E9);
  static Color kBgGrey = Color(0xFFF5F5F5);

  Future<void> _showDeleteAccountDialog() async {
    final passwordController = TextEditingController();
    var obscurePassword = true;
    var isDeleting = false;
    String? errorMessage;

    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => StatefulBuilder(
        builder: (dialogContext, setDialogState) => AlertDialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: Row(
            children: [
              Container(
                width: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
                height: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
                decoration: BoxDecoration(
                  color: Colors.red.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  Icons.warning_amber_rounded,
                  color: Colors.red,
                  size: ResponsiveHelper.sp(context, 19),
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
              Text(
                'Hapus Akun',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Akun Anda akan dihapus secara permanen dari Trolia dan CUKON. Tindakan ini tidak dapat dibatalkan.',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    color: Colors.grey.shade600,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2)),
                TextField(
                  controller: passwordController,
                  obscureText: obscurePassword,
                  enabled: !isDeleting,
                  autofocus: true,
                  decoration: InputDecoration(
                    labelText: 'Kata sandi',
                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                    suffixIcon: IconButton(
                      onPressed: () {
                        setDialogState(() {
                          obscurePassword = !obscurePassword;
                        });
                      },
                      icon: Icon(
                        obscurePassword
                            ? Icons.visibility_outlined
                            : Icons.visibility_off_outlined,
                      ),
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),
                if (errorMessage != null) ...[
                  SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                  Text(
                    errorMessage!,
                    style: TextStyle(
                      color: Colors.red.shade700,
                      fontSize: ResponsiveHelper.sp(context, 12),
                    ),
                  ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: isDeleting
                  ? null
                  : () => Navigator.of(dialogContext).pop(),
              child: const Text('Batal'),
            ),
            ElevatedButton(
              onPressed: isDeleting
                  ? null
                  : () async {
                      final password = passwordController.text;
                      if (password.isEmpty) {
                        setDialogState(() {
                          errorMessage =
                              'Kata sandi wajib diisi untuk menghapus akun.';
                        });
                        return;
                      }

                      final userProvider = context.read<UserProvider>();
                      final token = userProvider.token;
                      if (token == null || token.isEmpty) {
                        setDialogState(() {
                          errorMessage =
                              'Sesi Anda telah berakhir. Silakan masuk kembali.';
                        });
                        return;
                      }

                      setDialogState(() {
                        isDeleting = true;
                        errorMessage = null;
                      });

                      final result = await ProfileService().deleteAccount(
                        token,
                        password: password,
                      );
                      if (!dialogContext.mounted) return;

                      if (result['success'] == true) {
                        Navigator.of(dialogContext).pop();
                        await userProvider.clearUser();
                        if (!mounted) return;
                        NotificationHelper.showSuccess(
                          'Akun Anda berhasil dihapus.',
                        );
                        Navigator.of(context).pushAndRemoveUntil(
                          MaterialPageRoute(builder: (_) => LoginScreen()),
                          (route) => false,
                        );
                        return;
                      }

                      setDialogState(() {
                        isDeleting = false;
                        errorMessage =
                            result['message']?.toString() ??
                            'Gagal menghapus akun.';
                      });
                    },
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red,
                foregroundColor: Colors.white,
                disabledBackgroundColor: Colors.red.shade200,
              ),
              child: isDeleting
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('Hapus Akun'),
            ),
          ],
        ),
      ),
    );

    passwordController.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final items = [
      _SettingItem(
        icon: Icons.lock_outline_rounded,
        label: 'Ubah Kata Sandi',
        subtitle: 'Perbarui kata sandi akun kamu secara berkala',
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => GantiKataSandiPage()),
          );
        },
      ),
      _SettingItem(
        icon: Icons.location_on_rounded,
        label: 'Daftar Alamat',
        subtitle: 'Kelola alamat pengiriman kamu',
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => AlamatSayaPage()),
          );
        },
      ),
      _SettingItem(
        icon: Icons.devices_rounded,
        label: 'Perangkat Terhubung',
        subtitle: 'Lihat perangkat yang sedang login & kelola sesi',
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const PerangkatTerhubungPage()),
          );
        },
      ),
      _SettingItem(
        icon: Icons.delete_outline_rounded,
        label: 'Hapus Akun',
        subtitle: 'Hapus akun dan seluruh data kamu secara permanen',
        onTap: _showDeleteAccountDialog,
        iconColor: Colors.red.shade700,
        iconBgColor: Colors.red.shade50,
        labelColor: Colors.red.shade700,
      ),
    ];

    // FIX: nav bar sistem sekarang menyesuaikan warna background halaman
    // ini (kBgGrey), bukan abu-abu default OS.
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
        appBar: AppBar(
          elevation: 0,
          backgroundColor: primaryGreen,
          title: Text(
            'Pengaturan Akun',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
          leading: IconButton(
            icon: Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => Navigator.pop(context),
          ),
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: Padding(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
              child: Container(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.05),
                      blurRadius: 8,
                      offset: Offset(0, 2),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: List.generate(items.length, (i) {
                    final item = items[i];
                    final isLast = i == items.length - 1;
                    return Column(
                      children: [
                        InkWell(
                          onTap: item.onTap,
                          borderRadius: BorderRadius.vertical(
                            top: i == 0 ? Radius.circular(14) : Radius.zero,
                            bottom: isLast ? Radius.circular(14) : Radius.zero,
                          ),
                          child: Padding(
                            padding: EdgeInsets.symmetric(
                              horizontal: ResponsiveHelper.wp(context, 4.3),
                              vertical: ResponsiveHelper.hp(context, 1.7),
                            ),
                            child: Row(
                              children: [
                                Container(
                                  width: ResponsiveHelper.wp(
                                    context,
                                    9.6,
                                  ).clamp(30.0, 44.0),
                                  height: ResponsiveHelper.wp(
                                    context,
                                    9.6,
                                  ).clamp(30.0, 44.0),
                                  decoration: BoxDecoration(
                                    color: item.iconBgColor ?? lightGreenBg,
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Icon(
                                    item.icon,
                                    color: item.iconColor ?? primaryGreen,
                                    size: ResponsiveHelper.sp(context, 18),
                                  ),
                                ),
                                SizedBox(
                                  width: ResponsiveHelper.wp(context, 3.7),
                                ),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item.label,
                                        style: TextStyle(
                                          fontSize: ResponsiveHelper.sp(
                                            context,
                                            13,
                                          ),
                                          fontWeight: FontWeight.w600,
                                          color: item.labelColor,
                                        ),
                                      ),
                                      SizedBox(
                                        height: ResponsiveHelper.hp(
                                          context,
                                          0.2,
                                        ),
                                      ),
                                      Text(
                                        item.subtitle,
                                        style: TextStyle(
                                          fontSize: ResponsiveHelper.sp(
                                            context,
                                            11,
                                          ),
                                          color: Colors.grey.shade500,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Icon(
                                  Icons.chevron_right_rounded,
                                  color: Colors.grey.shade400,
                                  size: ResponsiveHelper.sp(context, 20),
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (!isLast)
                          Divider(
                            height: 1,
                            indent: ResponsiveHelper.wp(context, 17.6),
                            endIndent: ResponsiveHelper.wp(context, 4.3),
                            color: Colors.grey.shade100,
                          ),
                      ],
                    );
                  }),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _SettingItem {
  final IconData icon;
  final String label;
  final String subtitle;
  final VoidCallback onTap;
  final Color? iconColor;
  final Color? iconBgColor;
  final Color? labelColor;
  _SettingItem({
    required this.icon,
    required this.label,
    required this.subtitle,
    required this.onTap,
    this.iconColor,
    this.iconBgColor,
    this.labelColor,
  });
}
