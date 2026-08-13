import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';

class PerizinanAplikasiPage extends StatefulWidget {
  const PerizinanAplikasiPage({Key? key}) : super(key: key);

  @override
  State<PerizinanAplikasiPage> createState() => _PerizinanAplikasiPageState();
}

class _PerizinanAplikasiPageState extends State<PerizinanAplikasiPage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  bool _notifikasiEnabled = true;
  bool _lokasiEnabled = true;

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
          'Perizinan Aplikasi',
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
          // FIX: dibungkus SingleChildScrollView — jaga-jaga kalau user
          // set font sistem besar, 2 card ini bisa lebih tinggi dari
          // layar HP kecil dan overflow tanpa scroll.
          child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        child: Column(
          children: [
            _buildPermissionCard(
              icon: Icons.notifications_rounded,
              iconColor: Colors.orange,
              title: 'Notifikasi',
              subtitle: 'Izinkan Trolia untuk memberitahumu tentang.',
              isEnabled: _notifikasiEnabled,
              onChanged: (val) => setState(() => _notifikasiEnabled = val),
              children: [
                _buildSubItem(
                  icon: Icons.chat_rounded,
                  iconColor: Colors.blue,
                  label: 'Update dari toko terkait pesanan via Aplikasi Trolia',
                ),
                _buildSubItem(
                  icon: Icons.delivery_dining_rounded,
                  iconColor: Colors.red,
                  label: 'Proses pengiriman pesananmu',
                ),
                _buildSubItem(
                  icon: Icons.local_offer_rounded,
                  iconColor: Colors.orange,
                  label: 'Info promo dan diskon terbaru',
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildPermissionCard(
              icon: Icons.location_on_rounded,
              iconColor: Colors.red,
              title: 'Lokasi',
              subtitle:
                  'Izinkan Trolia untuk menentukan titik pengantaran pesananmu.',
              isEnabled: _lokasiEnabled,
              onChanged: (val) => setState(() => _lokasiEnabled = val),
              children: [],
            ),
          ],
        ),
      ),
          ),
        ),
      ),
    );
  }

  Widget _buildPermissionCard({
    required IconData icon,
    required Color iconColor,
    required String title,
    required String subtitle,
    required bool isEnabled,
    required ValueChanged<bool> onChanged,
    required List<Widget> children,
  }) {
    return Container(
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
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(icon, color: iconColor, size: ResponsiveHelper.sp(context, 24)),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(title,
                          style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w700)),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                      Text(subtitle,
                          style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade500)),
                    ],
                  ),
                ),
                Icon(
                  isEnabled ? Icons.check_rounded : Icons.close_rounded,
                  color: isEnabled ? primaryGreen : Colors.grey.shade400,
                  size: ResponsiveHelper.sp(context, 22),
                ),
              ],
            ),
            if (children.isNotEmpty) ...[
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              ...children,
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildSubItem({
    required IconData icon,
    required Color iconColor,
    required String label,
  }) {
    return Padding(
      padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.2)),
      child: Row(
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 8.5).clamp(26.0, 40.0),
              height: ResponsiveHelper.wp(context, 8.5).clamp(26.0, 40.0),
            decoration: BoxDecoration(
              color: iconColor.withOpacity(0.1),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(icon, color: iconColor, size: ResponsiveHelper.sp(context, 16)),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Text(label,
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600)),
          ),
        ],
      ),
    );
  }
}