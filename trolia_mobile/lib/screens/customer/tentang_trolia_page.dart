import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'package:trolia_mobile/utils/app_version_helper.dart';

class TentangTroliaPage extends StatelessWidget {
  const TentangTroliaPage({Key? key}) : super(key: key);

  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  @override
  Widget build(BuildContext context) {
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
          'Tentang Trolia',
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
          child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: double.infinity,
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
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
              child: Text(
                'Melalui Trolia kamu bisa:\n'
                '1. Berbelanja & Melakukan pembayaran online\n'
                '2. Barang belanjaanmu bisa dikirim ke rumah\n'
                '3. Cek katalog promo terbaru setiap harinya',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  color: Color(0xFF1E1E1E),
                  height: 1.7,
                ),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Container(
              width: double.infinity,
              padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3), vertical: ResponsiveHelper.hp(context, 1.7)),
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
              child: Row(
                children: [
                  Text(
                    'Versi aplikasi',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  Spacer(),
                  FutureBuilder<String>(
                    future: AppVersionHelper.getVersion(),
                    builder: (context, snapshot) {
                      final text = snapshot.connectionState == ConnectionState.done && snapshot.data != null
                          ? 'V ${snapshot.data}'
                          : 'V ...';
                      return Text(
                        text,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13),
                          color: Colors.grey.shade500,
                        ),
                      );
                    },
                  ),
                ],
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

}