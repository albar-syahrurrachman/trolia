import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../helpers/responsive_helper.dart';
import '../../services/profile_service.dart';
import '../../services/storage_service.dart';
import '../../providers/user_provider.dart';
import '../auth/login_screen.dart';
import '../customer/customer_service_page.dart';
import '../customer/perizinan_aplikasi_page.dart';
import '../customer/tentang_aplikasi_page.dart';
import 'pengaturan_akun_kurir_page.dart';
import 'profil_saya_kurir_screen.dart';

class AkunKurirScreen extends StatefulWidget {
  const AkunKurirScreen({Key? key}) : super(key: key);

  @override
  State<AkunKurirScreen> createState() => _AkunKurirScreenState();
}

class _AkunKurirScreenState extends State<AkunKurirScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();

  String _userName = 'Kurir';
  String _email = '-';
  Map? _profileData;
  bool _isLoading = true;
  int _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;

  @override
  void initState() {
    super.initState();
    _loadUserData();
  }

  Future<void> _loadUserData() async {
    try {
      final userName = await _storageService.getUsername();
      final email = await _storageService.getEmail();

      String localName = userName ?? 'Kurir';
      String localEmail = email ?? '-';
      Map? profile;

      final token = await _storageService.getToken();
      if (token != null && token.isNotEmpty) {
        final result = await ProfileService().getProfile(token);
        if (result['statusCode'] == 200 && result['data'] != null) {
          profile = result['data'] as Map;
          localName = profile['name']?.toString() ?? localName;
          localEmail = profile['email']?.toString() ?? localEmail;
        }
      }

      if (!mounted) return;
      setState(() {
        _userName = localName;
        _email = localEmail;
        _profileData = profile;
        _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _userName = 'Kurir';
        _email = '-';
        _isLoading = false;
      });
    }
  }

  String _getInitials(String name) {
    final parts = name.trim().split(RegExp(r'\s+'));
    if (parts.isEmpty) return 'K';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
  }

  Future<void> _logout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        titlePadding: const EdgeInsets.fromLTRB(20, 20, 20, 0),
        contentPadding: const EdgeInsets.fromLTRB(20, 12, 20, 8),
        actionsPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        title: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.logout_rounded, color: primaryGreen, size: 18),
            ),
            const SizedBox(width: 12),
            Text(
              'Keluar',
              style: TextStyle(fontSize: ResponsiveHelper.sp(dialogContext, 16), fontWeight: FontWeight.w800),
            ),
          ],
        ),
        content: Text(
          'Apakah kamu yakin ingin keluar dari akun ini?',
          style: TextStyle(fontSize: ResponsiveHelper.sp(dialogContext, 13), color: Colors.grey.shade600),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            ),
            child: Text('Batal', style: TextStyle(fontSize: ResponsiveHelper.sp(dialogContext, 13), fontWeight: FontWeight.w700)),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryGreen,
              elevation: 0,
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            child: Text(
              'Keluar',
              style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(dialogContext, 13), fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );

    if (confirm == true) {
      await context.read<UserProvider>().clearUser();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const LoginScreen()),
        (route) => false,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    // Header dibuat proporsional terhadap tinggi layar (bukan angka fixed),
    // supaya tetap enak dilihat di HP kecil maupun tablet.
    final headerHeight = ResponsiveHelper.hp(context, 13).clamp(90.0, 140.0);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: kBgGrey,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: kBgGrey,
        body: CustomScrollView(
        // FIX: sebelumnya NeverScrollableScrollPhysics() mengunci scroll.
        // Di HP kecil / dengan system font besar, konten (profile card +
        // 4 menu item + tombol keluar) bisa lebih tinggi dari layar dan
        // jadi TIDAK BISA DIAKSES sama sekali. Physics default sudah benar.
        slivers: [
          SliverAppBar(
            backgroundColor: primaryGreen,
            expandedHeight: headerHeight,
            floating: false,
            pinned: true,
            automaticallyImplyLeading: false,
            systemOverlayStyle: const SystemUiOverlayStyle(
              statusBarColor: Colors.transparent,
              statusBarIconBrightness: Brightness.light,
            ),
            title: Text(
              'Akun',
              style: TextStyle(
                color: Colors.white,
                fontSize: ResponsiveHelper.sp(context, 17),
                fontWeight: FontWeight.w800,
              ),
            ),
            flexibleSpace: FlexibleSpaceBar(
              background: Container(
                decoration: const BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      Color(0xFF2A8A26),
                      Color(0xFF3DAA35),
                      Color(0xFFB8DDB6),
                      Color(0xFFF5F5F5),
                    ],
                    stops: [0.0, 0.50, 0.78, 1.0],
                  ),
                ),
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                4,
                ResponsiveHelper.wp(context, 4.3),
                // Tambah bottom padding aman untuk gesture nav / tombol nav
                // supaya tombol Keluar tidak mepet ke tepi layar.
                32 + ResponsiveHelper.bottomSafeAreaPadding(context),
              ),
              child: _isLoading
                  ? Padding(
                      padding: const EdgeInsets.only(top: 60),
                      child: Center(child: CircularProgressIndicator(color: primaryGreen)),
                    )
                  : Column(
                      children: [
                        _buildProfileCard(),
                        const SizedBox(height: 12),
                        _buildMenuSection(),
                        const SizedBox(height: 12),
                        _buildLogoutButton(),
                      ],
                    ),
            ),
          ),
        ],
        ),
      ),
    );
  }

  Widget _buildProfileCard() {
    return InkWell(
      onTap: () {
        Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => const ProfilSayaKurirScreen()),
        ).then((_) => _loadUserData());
      },
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.04),
              blurRadius: 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Row(
          children: [
            CircleAvatar(
              radius: 26,
              backgroundColor: primaryGreen.withOpacity(0.1),
              child: ClipOval(
                child: _profileData?['photo_url'] != null
                    ? CachedNetworkImage(
                        imageUrl: _profileData!['photo_url'],
                      cacheKey:
                        '${_profileData!['photo_url']}_$_photoCacheVersion',
                        width: 52,
                        height: 52,
                        fit: BoxFit.cover,
                        placeholder: (context, url) => Container(color: Colors.grey.shade200),
                        errorWidget: (context, url, error) => Center(
                          child: Text(
                            _getInitials(_userName),
                            style: TextStyle(
                              color: primaryGreen,
                              fontWeight: FontWeight.w800,
                              fontSize: ResponsiveHelper.sp(context, 16),
                            ),
                          ),
                        ),
                      )
                    : Center(
                        child: Text(
                          _getInitials(_userName),
                          style: TextStyle(
                            color: primaryGreen,
                            fontWeight: FontWeight.w800,
                            fontSize: ResponsiveHelper.sp(context, 16),
                          ),
                        ),
                      ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _userName,
                    style: TextStyle(
                      color: const Color(0xFF1E1E1E),
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w700,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 3),
                  Text(
                    _email,
                    style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade600),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: Colors.grey, size: 20),
          ],
        ),
      ),
    );
  }

  Widget _buildMenuSection() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        children: [
          _buildMenuItem(
            icon: Icons.settings_rounded,
            title: 'Pengaturan Akun',
            subtitle: 'Ubah Kata Sandi',
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const PengaturanAkunKurirPage()),
              );
            },
          ),
          const Divider(height: 1, thickness: 0.8, color: Color(0xFFF0F0F0)),
          _buildMenuItem(
            icon: Icons.notifications_none_rounded,
            title: 'Perizinan Aplikasi',
            subtitle: 'Kelola Notifikasi & Akses Lokasi',
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const PerizinanAplikasiPage()),
              );
            },
          ),
          const Divider(height: 1, thickness: 0.8, color: Color(0xFFF0F0F0)),
          _buildMenuItem(
            icon: Icons.info_outline_rounded,
            title: 'Tentang Aplikasi',
            subtitle: 'Syarat Ketentuan & Kebijakan Privasi',
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const TentangAplikasiPage()),
              );
            },
          ),
          const Divider(height: 1, thickness: 0.8, color: Color(0xFFF0F0F0)),
          _buildMenuItem(
            icon: Icons.headset_mic_rounded,
            title: 'Customer Service',
            subtitle: 'Hubungi tim support Trolia',
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const CustomerServicePage()),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildMenuItem({
    required IconData icon,
    required String title,
    String? subtitle,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: Row(
          children: [
            Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.1),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, color: primaryGreen, size: 20),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 14),
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF1E1E1E),
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (subtitle != null) ...[
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: Colors.grey, size: 20),
          ],
        ),
      ),
    );
  }

  Widget _buildLogoutButton() {
    return InkWell(
      onTap: _logout,
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(vertical: 14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.04),
              blurRadius: 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.logout_rounded, color: Colors.red, size: 20),
            const SizedBox(width: 8),
            Text(
              'Keluar',
              style: TextStyle(
                color: Colors.red,
                fontSize: ResponsiveHelper.sp(context, 14),
                fontWeight: FontWeight.w800,
              ),
            ),
          ],
        ),
      ),
    );
  }
}