import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'alamat_saya_page.dart';
import 'ganti_kata_sandi_page.dart';

class PengaturanAkunPage extends StatelessWidget {
  const PengaturanAkunPage({Key? key}) : super(key: key);

  static Color primaryGreen = Color(0xFF2A8A26);
  static Color lightGreenBg = Color(0xFFE8F5E9);
  static Color kBgGrey = Color(0xFFF5F5F5);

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
          constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
          child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        child: Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.05),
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
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3), vertical: ResponsiveHelper.hp(context, 1.7)),
                      child: Row(
                        children: [
                          Container(
                            width: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
              height: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
                            decoration: BoxDecoration(
                              color: lightGreenBg,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Icon(item.icon, color: primaryGreen, size: ResponsiveHelper.sp(context, 18)),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(item.label,
                                    style: TextStyle(
                                        fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w600)),
                                SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                                Text(item.subtitle,
                                    style: TextStyle(
                                        fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade500)),
                              ],
                            ),
                          ),
                          Icon(Icons.chevron_right_rounded,
                              color: Colors.grey.shade400, size: ResponsiveHelper.sp(context, 20)),
                        ],
                      ),
                    ),
                  ),
                  if (!isLast)
                    Divider(
                        height: 1,
                        indent: ResponsiveHelper.wp(context, 17.6),
                        endIndent: ResponsiveHelper.wp(context, 4.3),
                        color: Colors.grey.shade100),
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
  _SettingItem({
    required this.icon,
    required this.label,
    required this.subtitle,
    required this.onTap,
  });
}