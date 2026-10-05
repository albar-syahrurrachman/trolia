import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'package:trolia_mobile/utils/app_version_helper.dart';
import '../auth/terms_conditions_screen.dart';
import '../auth/privacy_policy_screen.dart';
import 'tentang_trolia_page.dart';

class TentangAplikasiPage extends StatelessWidget {
  const TentangAplikasiPage({Key? key}) : super(key: key);

  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  @override
  Widget build(BuildContext context) {
    final items = [
      _TentangItem(
        icon: Icons.article_outlined,
        label: 'Syarat & Ketentuan',
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => TermsConditionsScreen()),
        ),
      ),
      _TentangItem(
        icon: Icons.shield_outlined,
        label: 'Kebijakan Privasi',
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => PrivacyPolicyScreen()),
        ),
      ),
      _TentangItem(
        icon: Icons.info_outline_rounded,
        label: 'Tentang Trolia',
        trailing: 'V 1.0.0',
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => TentangTroliaPage()),
        ),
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
          'Tentang Aplikasi',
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
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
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
                              color: primaryGreen.withOpacity(0.08),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Icon(item.icon,
                                color: primaryGreen, size: ResponsiveHelper.sp(context, 18)),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
                          Expanded(
                            child: Text(item.label,
                                style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 13),
                                    fontWeight: FontWeight.w600)),
                          ),
                          if (item.trailing != null)
                            FutureBuilder<String>(
                              future: item.label == 'Tentang Trolia'
                                  ? AppVersionHelper.getVersion()
                                  : null,
                              builder: (context, snapshot) {
                                final text = snapshot.connectionState == ConnectionState.done && snapshot.data != null
                                    ? 'V ${snapshot.data}'
                                    : 'V ...';
                                return Text(
                                  text,
                                  style: TextStyle(
                                      fontSize: ResponsiveHelper.sp(context, 12),
                                      color: Colors.grey.shade500),
                                );
                              },
                            ),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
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
            ],
          ),
        ),
      ),
          ),
        ),
      ),
    );
  }
}

class _TentangItem {
  final IconData icon;
  final String label;
  final String? trailing;
  final VoidCallback onTap;
  _TentangItem({
    required this.icon,
    required this.label,
    this.trailing,
    required this.onTap,
  });
}