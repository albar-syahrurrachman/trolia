import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../services/storage_service.dart';
import '../../services/profile_service.dart';
import '../../services/auth_service.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../providers/user_provider.dart';
import '../../helpers/notification_helper.dart';
import '../auth/login_screen.dart';
import 'profile_detail_screen.dart';
import 'pengaturan_akun_page.dart';
import 'perizinan_aplikasi_page.dart';
import 'tentang_aplikasi_page.dart';
import 'customer_service_page.dart';
import 'member_detail_screen.dart';
import 'package:trolia_mobile/screens/customer/customer_home_screen.dart';
import '../../utils/member_tier.dart';
import '../../utils/verification_status.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({Key? key}) : super(key: key);

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();
  final ProfileService _profileService = ProfileService();

  String _userName = '';
  String _email = '';
  String _role = '';
  dynamic _memberSince;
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
      final role = await _storageService.getRole();
      final token = await _storageService.getToken();
      if (!mounted) return;

      final userProvider = context.read<UserProvider>();
      final savedUser = userProvider.user;
      Map? profileData = savedUser;
      if (token != null) {
        final result = await _profileService.getProfile(token);
        if (result['statusCode'] == 200 && result['data'] != null) {
          await userProvider.setUser(
            Map<String, dynamic>.from(result['data'] as Map),
          );
          profileData = result['data'] as Map;
          _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
        }
      }

      if (!mounted) return;
      setState(() {
        _userName = profileData?['name']?.toString() ?? userName ?? 'User';
        _email =
            profileData?['email']?.toString() ?? email ?? 'email@example.com';
        _role = profileData?['role']?.toString() ?? role ?? 'customer';
        _profileData = profileData;
        _memberSince = profileData?['created_at'] ?? savedUser?['created_at'];
        _isLoading = false;
      });
    } catch (e) {
      print('Error loading user data: $e');
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _handleMenuItemTap(BuildContext ctx, int index) {
    switch (index) {
      case 0:
        // Pengaturan Akun
        Navigator.push(
          ctx,
          MaterialPageRoute(builder: (_) => PengaturanAkunPage()),
        );
        break;
      case 1:
        // Perizinan Aplikasi
        Navigator.push(
          ctx,
          MaterialPageRoute(builder: (_) => PerizinanAplikasiPage()),
        );
        break;
      case 2:
        // Tentang Aplikasi
        Navigator.push(
          ctx,
          MaterialPageRoute(builder: (_) => TentangAplikasiPage()),
        );
        break;
      case 3:
        // Customer Service
        Navigator.push(
          ctx,
          MaterialPageRoute(builder: (_) => CustomerServicePage()),
        );
        break;
      case 4:
        // Panduan Pengguna
        break;
    }
  }

  Future<void> _logout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        titlePadding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 2.5),
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 0.0),
        ),
        contentPadding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 1.5),
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 1.0),
        ),
        actionsPadding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 0.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
        ),
        title: Row(
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
              height: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                Icons.logout_rounded,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            Text(
              'Keluar',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w800,
              ),
            ),
          ],
        ),
        content: Text(
          'Apakah kamu yakin ingin keluar dari akun ini?',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 13),
            color: Colors.grey.shade600,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.3),
                vertical: ResponsiveHelper.hp(context, 1.2),
              ),
            ),
            child: Text(
              'Batal',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryGreen,
              elevation: 0,
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.8),
                vertical: ResponsiveHelper.hp(context, 1.2),
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            child: Text(
              'Keluar',
              style: TextStyle(
                color: Colors.white,
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
    if (confirm == true) {
      await context.read<UserProvider>().clearUser();
      CustomerHomeScreen.bottomNavIndex.value = 2;
      if (mounted) {
        Navigator.of(context).pushAndRemoveUntil(
          MaterialPageRoute(builder: (_) => LoginScreen()),
          (route) => false,
        );
      }
    }
  }

  String _getInitials() {
    if (_userName.isEmpty) return 'U';
    return _userName.split(' ').map((e) => e[0]).take(2).join('').toUpperCase();
  }

  /// Hitung jumlah field profil yang sudah lengkap (dari 5 kriteria)
  int _calculateCompletedFields() {
    int completed = 0;

    if (_profileData == null) return completed;

    // 1. Tanggal lahir terisi
    if (_profileData!['tanggal_lahir'] != null &&
        _profileData!['tanggal_lahir'].toString().isNotEmpty) {
      completed++;
    }

    // 2. Jenis kelamin terisi
    if (_profileData!['jenis_kelamin'] != null &&
        _profileData!['jenis_kelamin'].toString().isNotEmpty) {
      completed++;
    }

    // 3. Status pernikahan terisi
    if (_profileData!['status_pernikahan'] != null &&
        _profileData!['status_pernikahan'].toString().isNotEmpty) {
      completed++;
    }

    // 4. Email terverifikasi
    if (isEmailVerified(_profileData)) {
      completed++;
    }

    // 5. Nama terisi
    final name = _profileData!['name'];
    if (name != null && name.toString().isNotEmpty) {
      completed++;
    }

    return completed;
  }

  /// Generate pesan profil berdasarkan field yang belum lengkap (urutan prioritas)
  String _getProfileCompletionMessage() {
    if (_profileData == null) {
      return 'Lengkapi profil kamu dulu, yuk!';
    }

    // 1. Prioritas: Tanggal lahir
    if (_profileData!['tanggal_lahir'] == null ||
        _profileData!['tanggal_lahir'].toString().isEmpty) {
      return 'Lengkapi tanggal lahir kamu';
    }

    // 2. Prioritas: Jenis kelamin
    if (_profileData!['jenis_kelamin'] == null ||
        _profileData!['jenis_kelamin'].toString().isEmpty) {
      return 'Pilih jenis kelamin kamu';
    }

    // 3. Prioritas: Status pernikahan
    if (_profileData!['status_pernikahan'] == null ||
        _profileData!['status_pernikahan'].toString().isEmpty) {
      return 'Pilih status pernikahan kamu';
    }

    // 4. Prioritas: Verifikasi email
    final verificationMessage = pendingVerificationMessage(_profileData);
    if (verificationMessage != null) {
      return verificationMessage;
    }

    // 5. Prioritas: Nama lengkap
    final name = _profileData!['name'];
    if (name == null || name.toString().isEmpty) {
      return 'Lengkapi nama kamu';
    }

    // Semua lengkap
    return 'Profil kamu sudah lengkap!';
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah Android) sekarang ikut diatur lewat
    // AnnotatedRegion yang sama (bukan cuma status bar via SystemChrome
    // langsung), konsisten dengan pola di halaman-halaman lain.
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
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: _isLoading
                ? Center(child: CircularProgressIndicator(color: primaryGreen))
                : _buildBody(),
          ),
        ),
      ),
    );
  }

  Widget _buildBody() {
    return RefreshIndicator(
      onRefresh: _loadUserData,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        // FIX BUG: sebelumnya NeverScrollableScrollPhysics() mengunci scroll.
        // Kalau konten (profile card + progress card + menu + tombol keluar)
        // lebih tinggi dari layar (HP kecil, atau system font besar), konten
        // jadi TIDAK BISA DIAKSES sama sekali. Physics default sudah benar —
        // ini bug yang sama persis yang sudah kita perbaiki di
        // AkunKurirScreen sebelumnya.
        slivers: [
          SliverAppBar(
            backgroundColor: Color(0xFF2A8A26),
            expandedHeight: ResponsiveHelper.hp(context, 13).clamp(90.0, 140.0),
            floating: false,
            pinned: true,
            automaticallyImplyLeading: false,
            systemOverlayStyle: SystemUiOverlayStyle(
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
                decoration: BoxDecoration(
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
                ResponsiveHelper.hp(context, 0.5),
                ResponsiveHelper.wp(context, 4.3),
                // Tambah safe-area bawah supaya tombol Keluar tidak mepet
                // ke gesture-nav bar.
                ResponsiveHelper.hp(context, 3.9) +
                    ResponsiveHelper.bottomSafeAreaPadding(context),
              ),
              child: Column(
                children: [
                  _buildProfileCard(),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  _buildMemberTierCard(),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  _buildProgressCard(),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  _buildMenuSection(),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  ContainerInfo(
                    title: 'Catatan Sinkronisasi Akun All-in-One',
                    message:
                        'Anda menggunakan Satu Akun Ekosistem (All-in-One Account) yang terhubung secara terpadu di aplikasi Trolia dan CUKON. Apabila Anda memperbarui data profil melalui salah satu aplikasi ekosistem, Anda diwajibkan untuk keluar (logout) dan masuk kembali agar data terbaru tersinkronisasi. Tanpa melakukan logout, sistem akan tetap menampilkan data versi sebelumnya.',
                    action: _buildCukonSsoButton(),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  _buildLogoutButton(),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                  _buildLogoutAllButton(),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                  _buildDeleteAccountButton(),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProfileCard() {
    return GestureDetector(
      onTap: () {
        Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => ProfileDetailScreen()),
        ).then((_) => _loadUserData());
      },
      child: _card(
        child: Row(
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 13.9).clamp(46.0, 60.0),
              height: ResponsiveHelper.wp(context, 13.9).clamp(46.0, 60.0),
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: primaryGreen.withOpacity(0.1),
              ),
              child: ClipOval(
                child: _profileData?['photo_url'] != null
                    ? CachedNetworkImage(
                        imageUrl: _profileData!['photo_url'],
                        cacheKey:
                            '${_profileData!['photo_url']}_$_photoCacheVersion',
                        fit: BoxFit.cover,
                        placeholder: (context, url) =>
                            Container(color: Colors.grey.shade200),
                        errorWidget: (context, url, error) => Center(
                          child: Text(
                            _getInitials(),
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 20),
                              fontWeight: FontWeight.bold,
                              color: primaryGreen,
                            ),
                          ),
                        ),
                      )
                    : Center(
                        child: Text(
                          _getInitials(),
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 20),
                            fontWeight: FontWeight.bold,
                            color: primaryGreen,
                          ),
                        ),
                      ),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _userName,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                  Text(
                    _email,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      color: Colors.grey.shade500,
                    ),
                  ),
                ],
              ),
            ),
            Icon(
              Icons.chevron_right_rounded,
              color: Colors.grey.shade400,
              size: ResponsiveHelper.sp(context, 22),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMemberTierCard() {
    final tier = context.watch<UserProvider>().memberTier;
    final theme = getMemberTierTheme(tier);
    final themeText = theme['text'] as Color;
    final themeStart = theme['bgStart'] as Color;
    final themeEnd = theme['bgEnd'] as Color;

    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.1)),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [themeStart, themeEnd],
          transform: const GradientRotation(135 * 3.141592653589793 / 180),
        ),
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.07),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.18),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(Icons.emoji_events_rounded, color: themeText, size: 17),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Member ${getMemberTierLabel(tier)}',
                  style: TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    color: themeText,
                  ),
                ),
                const SizedBox(height: 2),
                Row(
                  children: [
                    Text(
                      'Harga spesial di setiap produk',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: themeText.withOpacity(0.8),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          GestureDetector(
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => MemberDetailScreen(
                    memberTier: tier,
                    userName: _userName,
                    email: _email,
                    memberSince: _memberSince,
                  ),
                ),
              );
            },
            child: Padding(
              padding: const EdgeInsets.only(left: 8),
              child: Text(
                'Lihat manfaat',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: themeText,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProgressCard() {
    final int completed = _calculateCompletedFields();
    int total = 5;
    final double progress = completed / total;
    final String completionMessage = _getProfileCompletionMessage();

    return GestureDetector(
      onTap: () {
        Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => ProfileDetailScreen()),
        ).then((_) => _loadUserData());
      },
      child: _card(
        child: Row(
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 11.7).clamp(38.0, 52.0),
              height: ResponsiveHelper.wp(context, 11.7).clamp(38.0, 52.0),
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.1),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                Icons.person_rounded,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 24),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Lengkapi profil kamu dulu, yuk!',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: LinearProgressIndicator(
                      value: progress,
                      backgroundColor: Colors.grey.shade200,
                      valueColor: AlwaysStoppedAnimation<Color>(primaryGreen),
                      minHeight: 6,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                  Text(
                    completionMessage,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11),
                      color: Colors.grey.shade700,
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
            Text(
              '$completed/$total',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w800,
                color: primaryGreen,
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
            Icon(
              Icons.chevron_right_rounded,
              color: Colors.grey.shade400,
              size: ResponsiveHelper.sp(context, 20),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMenuSection() {
    final menuItems = [
      _MenuItem(
        icon: Icons.settings_rounded,
        label: 'Pengaturan Akun',
        subtitle: 'Ubah Kata Sandi & Kelola Alamat Pengiriman',
      ),
      _MenuItem(
        icon: Icons.notifications_none_rounded,
        label: 'Perizinan Aplikasi',
        subtitle: 'Kelola Notifikasi & Akses Lokasi',
      ),
      _MenuItem(
        icon: Icons.info_outline_rounded,
        label: 'Tentang Aplikasi',
        subtitle: 'Syarat Ketentuan & Kebijakan Privasi',
      ),
      _MenuItem(
        icon: Icons.headset_mic_rounded,
        label: 'Customer Service',
        subtitle: 'Hubungi tim support Trolia',
      ),
    ];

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
      child: Column(
        children: List.generate(menuItems.length, (i) {
          final item = menuItems[i];
          final isLast = i == menuItems.length - 1;
          return Column(
            children: [
              InkWell(
                onTap: () => _handleMenuItemTap(context, i),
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
                          color: primaryGreen.withOpacity(0.08),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(
                          item.icon,
                          color: primaryGreen,
                          size: ResponsiveHelper.sp(context, 18),
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.label,
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            if (item.subtitle != null) ...[
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 0.2),
                              ),
                              Text(
                                item.subtitle!,
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 11),
                                  color: Colors.grey.shade500,
                                ),
                              ),
                            ],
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
                  indent: 66,
                  endIndent: 16,
                  color: Colors.grey.shade100,
                ),
            ],
          );
        }),
      ),
    );
  }

  Widget _buildLogoutButton() {
    return GestureDetector(
      onTap: _logout,
      child: Container(
        padding: EdgeInsets.symmetric(
          vertical: ResponsiveHelper.hp(context, 2.0),
        ),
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
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.logout_rounded,
              color: Colors.red,
              size: ResponsiveHelper.sp(context, 18),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
            Text(
              'Keluar',
              style: TextStyle(
                color: Colors.red,
                fontSize: ResponsiveHelper.sp(context, 14),
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _logoutAll() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        titlePadding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 2.5),
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 0),
        ),
        contentPadding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 1.5),
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 1),
        ),
        actionsPadding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2),
        ),
        title: Row(
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
              height: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
              decoration: BoxDecoration(
                color: primaryGreen.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                Icons.devices_other_rounded,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            Flexible(
              child: Text(
                'Keluar Semua Perangkat',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ],
        ),
        content: Text(
          'Apakah kamu yakin ingin keluar dari seluruh perangkat? Sesi login di perangkat ini beserta perangkat lain yang sedang aktif akan dicabut.',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 13),
            color: Colors.grey.shade600,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.3),
                vertical: ResponsiveHelper.hp(context, 1.2),
              ),
            ),
            child: Text(
              'Batal',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryGreen,
              elevation: 0,
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.8),
                vertical: ResponsiveHelper.hp(context, 1.2),
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            child: Text(
              'Keluar Semua',
              style: TextStyle(
                color: Colors.white,
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );

    if (confirm == true) {
      if (!mounted) return;
      final userProvider = context.read<UserProvider>();
      final token = userProvider.token ?? '';
      if (token.isNotEmpty) {
        try {
          await AuthService().logoutAll(token);
        } catch (_) {
          // Local logout should still proceed if the server cannot be reached.
        }
      }

      await userProvider.clearUser();
      CustomerHomeScreen.bottomNavIndex.value = 2;
      if (!mounted) return;

      NotificationHelper.showSuccess('Berhasil keluar dari semua perangkat');
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => LoginScreen()),
        (route) => false,
      );
    }
  }

  Widget _buildLogoutAllButton() {
    return GestureDetector(
      onTap: _logoutAll,
      child: Container(
        padding: EdgeInsets.symmetric(
          vertical: ResponsiveHelper.hp(context, 1.6),
        ),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: primaryGreen.withValues(alpha: 0.25)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.devices_other_rounded,
              color: primaryGreen,
              size: ResponsiveHelper.sp(context, 17),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
            Text(
              'Keluar dari Semua Perangkat',
              style: TextStyle(
                color: primaryGreen,
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDeleteAccountButton() {
    return GestureDetector(
      onTap: _showDeleteAccountDialog,
      child: Container(
        padding: EdgeInsets.symmetric(
          vertical: ResponsiveHelper.hp(context, 1.2),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.delete_outline_rounded,
              color: Colors.grey.shade500,
              size: ResponsiveHelper.sp(context, 16),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 1.5)),
            Text(
              'Hapus Akun',
              style: TextStyle(
                color: Colors.grey.shade500,
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCukonSsoButton() {
    return SizedBox(
      width: double.infinity,
      child: OutlinedButton.icon(
        onPressed: _openCukonWithSso,
        icon: Icon(
          Icons.open_in_new_rounded,
          size: ResponsiveHelper.sp(context, 16),
        ),
        label: Text(
          'Buka CUKON dengan Akun Ini (SSO)',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 12),
            fontWeight: FontWeight.w700,
          ),
        ),
        style: OutlinedButton.styleFrom(
          foregroundColor: const Color(0xFF059669),
          side: const BorderSide(color: Color(0xFF10B981)),
          padding: EdgeInsets.symmetric(
            vertical: ResponsiveHelper.hp(context, 1.2),
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
        ),
      ),
    );
  }

  Future<void> _openCukonWithSso() async {
    final token = context.read<UserProvider>().token;
    if (token == null || token.isEmpty) {
      NotificationHelper.showError('Sesi Anda berakhir. Silakan masuk kembali.');
      return;
    }

    var loadingDialogOpen = true;
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(
        child: CircularProgressIndicator(color: Color(0xFF10B981)),
      ),
    );

    try {
      final response = await AuthService().createSsoTicket(token);
      if (!mounted) return;
      Navigator.of(context, rootNavigator: true).pop();
      loadingDialogOpen = false;

      final ticket = response['ticket'];
      if (response['success'] != true || ticket == null) {
        NotificationHelper.showError(
          response['message']?.toString() ?? 'Gagal membuat tiket SSO.',
        );
        return;
      }

      final cukonUri = Uri(
        scheme: 'cukon',
        host: 'sso-login',
        queryParameters: {'ticket': ticket.toString()},
      );
      final canLaunch = await canLaunchUrl(cukonUri);
      if (canLaunch) {
        final launched = await launchUrl(
          cukonUri,
          mode: LaunchMode.externalApplication,
        );
        if (launched) return;
      }

      final webUri = Uri.parse('https://cukon.cgn.my.id');
      final launched = await launchUrl(
        webUri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched) {
        NotificationHelper.showError('Tidak dapat membuka CUKON.');
      }
    } catch (e) {
      if (mounted) {
        if (loadingDialogOpen) {
          Navigator.of(context, rootNavigator: true).pop();
        }
        NotificationHelper.showError(
          'Gagal menghubungkan ke CUKON. Silakan coba lagi.',
        );
      }
    }
  }

  Future<void> _showDeleteAccountDialog() async {
    final passwordController = TextEditingController();
    var obscurePassword = true;
    var isDeleting = false;
    String? errorMessage;

    await showDialog<void>(
      context: context,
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
                  color: Colors.red.withOpacity(0.1),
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
          actionsPadding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 0),
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 2),
          ),
          actions: [
            TextButton(
              onPressed: isDeleting
                  ? null
                  : () => Navigator.of(dialogContext).pop(),
              style: TextButton.styleFrom(
                foregroundColor: Colors.grey.shade700,
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 4.3),
                  vertical: ResponsiveHelper.hp(context, 1.2),
                ),
              ),
              child: Text(
                'Batal',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                ),
              ),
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

                      setDialogState(() {
                        isDeleting = true;
                        errorMessage = null;
                      });

                      try {
                        final token = await _storageService.getToken();
                        if (token == null || token.isEmpty) {
                          if (!dialogContext.mounted) return;
                          setDialogState(() {
                            isDeleting = false;
                            errorMessage =
                                'Sesi Anda telah berakhir. Silakan masuk kembali.';
                          });
                          return;
                        }

                        final result = await _profileService.deleteAccount(
                          token,
                          password: password,
                        );

                        if (!dialogContext.mounted) return;
                        if (result['success'] == true) {
                          Navigator.of(dialogContext).pop();
                          if (!mounted) return;
                          await context.read<UserProvider>().clearUser();
                          NotificationHelper.showSuccess(
                            'Akun Anda berhasil dihapus.',
                          );
                          CustomerHomeScreen.bottomNavIndex.value = 2;
                          if (mounted) {
                            Navigator.of(context).pushAndRemoveUntil(
                              MaterialPageRoute(builder: (_) => LoginScreen()),
                              (route) => false,
                            );
                          }
                          return;
                        }

                        setDialogState(() {
                          isDeleting = false;
                          errorMessage =
                              result['message']?.toString() ??
                              'Gagal menghapus akun.';
                        });
                      } catch (e) {
                        if (!dialogContext.mounted) return;
                        setDialogState(() {
                          isDeleting = false;
                          errorMessage = 'Gagal menghapus akun. Coba lagi.';
                        });
                      }
                    },
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red,
                disabledBackgroundColor: Colors.red.shade200,
                elevation: 0,
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 4.8),
                  vertical: ResponsiveHelper.hp(context, 1.2),
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              child: isDeleting
                  ? SizedBox(
                      width: ResponsiveHelper.sp(context, 14),
                      height: ResponsiveHelper.sp(context, 14),
                      child: const CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : Text(
                      'Hapus Akun',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w700,
                      ),
                    ),
            ),
          ],
        ),
      ),
    );

    passwordController.dispose();
  }

  Widget _card({required Widget child}) {
    return Container(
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
      child: child,
    );
  }
}

class ContainerInfo extends StatelessWidget {
  const ContainerInfo({
    required this.title,
    required this.message,
    this.action,
    super.key,
  });

  final String title;
  final String message;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    const accentGreen = Color(0xFF2A8A26);

    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: const Color(0xFFF0F8EF),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: accentGreen.withOpacity(0.14)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: accentGreen.withOpacity(0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.shield_outlined,
              color: accentGreen,
              size: 20,
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    color: accentGreen,
                    fontSize: ResponsiveHelper.sp(context, 14),
                    fontWeight: FontWeight.w700,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.8)),
                Text(
                  message,
                  style: TextStyle(
                    color: Colors.grey.shade700,
                    fontSize: ResponsiveHelper.sp(context, 12),
                    height: 1.45,
                  ),
                ),
                if (action != null) ...[
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  action!,
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _MenuItem {
  final IconData icon;
  final String label;
  final String? subtitle;
  _MenuItem({required this.icon, required this.label, this.subtitle});
}
