import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import '../../services/storage_service.dart';
import 'package:url_launcher/url_launcher.dart';
import 'faq_page.dart';
import 'email_customer_service_page.dart';

class CustomerServicePage extends StatefulWidget {
  const CustomerServicePage({Key? key}) : super(key: key);

  @override
  State<CustomerServicePage> createState() => _CustomerServicePageState();
}

class _CustomerServicePageState extends State<CustomerServicePage> {
  String _displayName = 'Sahabat';

  @override
  void initState() {
    super.initState();
    _loadUsername();
  }

  Future<void> _loadUsername() async {
    final username = await StorageService().getUsername();
    if (username != null && username.isNotEmpty && mounted) {
      setState(() {
        _displayName = username.split(' ').first;
      });
    }
  }

  static Color primaryGreen = Color(0xFF2A8A26);
  static Color lightGreenBg = Color(0xFFE8F5E9);
  static Color kBgGrey = Color(0xFFF5F5F5);

  Future<void> _launchUrl(String url) async {
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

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
          'Customer Service',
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
      // FIX: gunakan Align(topCenter), bukan Center — supaya konten yang
      // pendek (kayak halaman ini) tetap nempel di atas, bukan malah
      // ngambang di tengah layar.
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
          // Safe-area bawah, otomatis menyesuaikan jenis navigasi device.
          ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Hero Banner
            Container(
              width: double.infinity,
              padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3), vertical: ResponsiveHelper.hp(context, 3.0)),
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
                children: [
                  Container(
                    width: ResponsiveHelper.wp(context, 19.2).clamp(66.0, 80.0),
              height: ResponsiveHelper.wp(context, 19.2).clamp(66.0, 80.0),
                    decoration: BoxDecoration(
                      color: lightGreenBg,
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.headset_mic_rounded,
                      color: primaryGreen,
                      size: ResponsiveHelper.sp(context, 36),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                  Text(
                    'Hai $_displayName, ada yang bisa kami bantu?',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                  Text(
                    'Silakan pilih salah satu layanan yang pas untuk solusi kebutuhanmu',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12),
                      color: Colors.grey.shade500,
                    ),
                  ),
                ],
              ),
            ),

            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

            // Layanan Menu List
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
                children: [
                  // FAQ
                  _buildMenuItem(
                    context: context,
                    icon: Icons.help_outline_rounded,
                    label: 'FAQ',
                    subtitle: 'Pertanyaan yang sering ditanyakan',
                    isFirst: true,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => FaqPage()),
                      );
                    },
                  ),
                  _divider(context),

                  // Email
                  _buildMenuItem(
                    context: context,
                    icon: Icons.email_outlined,
                    label: 'Email',
                    subtitle: 'coglinetech@gmail.com',
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => EmailCustomerServicePage()),
                      );
                    },
                  ),
                  _divider(context),

                  // Chat
                  _buildMenuItem(
                    context: context,
                    icon: Icons.chat_bubble_outline_rounded,
                    label: 'Chat',
                    subtitle: 'Chat dengan Customer Service kami',
                    onTap: () async {
                      final message = Uri.encodeComponent(
                        'Halo, saya ingin menghubungi Customer Service Trolia. Mohon bantuannya. 🙏',
                      );
                      final waUri = Uri.parse('whatsapp://send?phone=6281990608817&text=$message');
                      final waWebUri = Uri.parse('https://api.whatsapp.com/send?phone=6281990608817&text=$message');
                      
                      if (await canLaunchUrl(waUri)) {
                        await launchUrl(waUri);
                      } else if (await canLaunchUrl(waWebUri)) {
                        await launchUrl(waWebUri, mode: LaunchMode.externalApplication);
                      }
                    },
                    isLast: true,
                  ),
                ],
              ),
            ),

            SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
          ],
        ),
      ),
          ),
        ),
      ),
    );
  }

  Widget _buildMenuItem({
    required BuildContext context,
    required IconData icon,
    required String label,
    required String subtitle,
    required VoidCallback onTap,
    bool isFirst = false,
    bool isLast = false,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.vertical(
        top: isFirst ? Radius.circular(14) : Radius.zero,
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
              child: Icon(icon, color: primaryGreen, size: ResponsiveHelper.sp(context, 18)),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(label,
                      style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w600)),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                  Text(subtitle,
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
    );
  }

  Widget _divider(BuildContext context) {
    return Divider(
        height: 1, indent: ResponsiveHelper.wp(context, 17.6), endIndent: ResponsiveHelper.wp(context, 4.3), color: Colors.grey.shade100);
  }
}