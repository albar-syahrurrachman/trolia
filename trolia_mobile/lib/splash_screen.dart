import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart'; // FIX: dibutuhkan untuk SystemUiOverlayStyle
import 'package:package_info_plus/package_info_plus.dart';
import 'package:trolia_mobile/helpers/responsive_helper.dart';
import 'package:trolia_mobile/helpers/fcm_helper.dart';
import 'package:trolia_mobile/screens/auth/login_screen.dart';
import 'package:trolia_mobile/screens/customer/customer_home_screen.dart';
import 'package:trolia_mobile/screens/force_update_screen.dart';
import 'package:trolia_mobile/screens/kurir/kurir_home_screen.dart';
import 'package:trolia_mobile/services/storage_service.dart';
import 'package:trolia_mobile/services/update_info_service.dart';
import 'package:trolia_mobile/utils/force_update_state.dart';
import 'package:trolia_mobile/utils/version_helper.dart';

// FIX: warna hijau splash disatukan jadi satu konstanta biar gampang dijaga
// konsistensinya antara background, Scaffold, dan system nav bar.
const Color _kSplashGreen = Color(0xFF2A8A26);

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with TickerProviderStateMixin {
  final StorageService _storageService = StorageService();

  static const int _splashSeconds = 5; // ganti di sini kalau mau ubah durasi

  late final AnimationController _fadeController;
  late final Animation<double> _fadeAnim;
  late final Animation<double> _scaleAnim;

  Widget? _destination; // simpan hasil resolve
  Timer? _navTimer;     // timer utama untuk navigate

  @override
  void initState() {
    super.initState();

    // FIX: pastikan mode edge-to-edge aktif, supaya background app bisa
    // benar-benar full-bleed sampai ke belakang status bar & nav bar sistem
    // di semua versi Android (termasuk Android 15+ yang mewajibkan
    // edge-to-edge).
    SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);

    // ── Animasi fade & scale masuk
    _fadeController = AnimationController(
      duration: const Duration(milliseconds: 1000),
      vsync: this,
    );
    _fadeAnim = CurvedAnimation(
      parent: _fadeController,
      curve: Curves.easeOut,
    );
    _scaleAnim = Tween<double>(begin: 0.88, end: 1.0).animate(
      CurvedAnimation(parent: _fadeController, curve: Curves.easeOutBack),
    );

    // Mulai animasi
    _fadeController.forward();

    // ── Preload destinasi di background (1 kali saja)
    _resolveDestination().then((dest) {
      _destination = dest;
    });

    // ── Timer utama: navigate tepat setelah _splashSeconds detik
    _navTimer = Timer(Duration(seconds: _splashSeconds), _navigate);
  }

  void _navigate() async {
    // Kalau destinasi belum siap (jarang terjadi), tunggu sebentar
    _destination ??= await _resolveDestination();
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(
        settings: _destination is ForceUpdateScreen
            ? const RouteSettings(name: '/force-update')
            : null,
        builder: (_) => _destination!,
      ),
    );
  }

  @override
  void dispose() {
    _navTimer?.cancel();
    _fadeController.dispose();
    super.dispose();
  }

  Future<Widget> _resolveDestination() async {
    try {
      final packageInfo = await PackageInfo.fromPlatform();
      final installedVersion = packageInfo.version;
      final updateInfo = await UpdateInfoService.getPublicLatestUpdate();

      if (updateInfo.hasUpdate &&
          updateInfo.versiAplikasi != null &&
          isVersionOutdated(installedVersion, updateInfo.versiAplikasi!)) {
        ForceUpdateState.isShown = true;
        return ForceUpdateScreen(
          title: updateInfo.title ?? 'Update Tersedia',
          message: updateInfo.message ?? 'Silakan update aplikasi ke versi terbaru.',
          linkDownload: updateInfo.linkDownload ?? '',
        );
      }
    } catch (_) {
      // ignore, lanjutkan ke alur normal jika update check gagal
    }

    final token = await _storageService.getToken();
    if (token == null) return const LoginScreen();

    FcmHelper.sendTokenToBackend();

    final user = await _storageService.getUser();
    String? role;
    if (user != null) {
      if (user['role'] is String) {
        role = user['role'] as String;
      } else if (user['roles'] is List &&
          (user['roles'] as List).isNotEmpty) {
        final first = (user['roles'] as List).first;
        if (first is String) {
          role = first;
        } else if (first is Map && first['name'] is String) {
          role = first['name'] as String;
        }
      }
    }

    switch (role) {
      case 'mitra':
        return const CustomerHomeScreen();
      case 'kurir':
        return const KurirHomeScreen();
      case 'customer':
      default:
        return const CustomerHomeScreen();
    }
  }

  @override
  Widget build(BuildContext context) {
    // FIX: pakai MediaQuery.sizeOf() bukan MediaQuery.of(context).size,
    // konsisten dengan optimasi di ResponsiveHelper (rebuild lebih terarah).
    final size = MediaQuery.sizeOf(context);
    final shouldScroll = size.height < 720 || size.width < 360;

    // FIX: AnnotatedRegion mengontrol warna status bar & navigation bar
    // sistem (Android/iOS) supaya nyambung dengan tema hijau Trolia,
    // bukan default putih/hitam dari sistem.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        // Status bar (atas): transparan, ikon terang karena background hijau tua
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light, // Android
        statusBarBrightness: Brightness.dark,       // iOS
        // Navigation bar (bawah): disamakan dengan warna hijau splash
        systemNavigationBarColor: _kSplashGreen,
        systemNavigationBarIconBrightness: Brightness.light,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        // FIX: fallback warna Scaffold, jaga-jaga di device yang tetap
        // menampilkan sedikit area scaffold sebelum Stack ter-render.
        backgroundColor: _kSplashGreen,
        body: Stack(
          fit: StackFit.expand,
          children: [
            // ── LAYER 1: Background hijau solid — FULL-BLEED (di luar SafeArea)
            Container(color: _kSplashGreen),

            // ── LAYER 2: toko.png besar di atas, gradasi smooth ke bawah
            Positioned(
              top: 0,
              left: 0,
              right: 0,
              height: ResponsiveHelper.hp(context, 65),
              child: ShaderMask(
                shaderCallback: (bounds) => const LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Colors.white, Colors.white, Colors.transparent],
                  stops: [0.0, 0.50, 1.0],
                ).createShader(bounds),
                blendMode: BlendMode.dstIn,
                child: Opacity(
                  opacity: 0.22,
                  child: Image.asset(
                    'assets/icon/toko.png',
                    fit: BoxFit.cover,
                    alignment: Alignment.topCenter,
                  ),
                ),
              ),
            ),

            // ── LAYER 3: Light streak diagonal
            CustomPaint(
              size: Size(
                ResponsiveHelper.screenWidth(context),
                ResponsiveHelper.screenHeight(context),
              ),
              painter: _LightStreakPainter(),
            ),

            // ── LAYER 4: Konten — SafeArea HANYA di sini, bukan di seluruh Stack.
            // Ini yang memastikan background (layer 1–3) full-bleed sampai
            // tepi layar, sementara konten (logo, teks, icon) tetap aman
            // dari status bar / nav bar / notch.
            SafeArea(
              child: Center(
                child: ConstrainedBox(
                  // FIX: cegah konten melebar berlebihan di tablet/layar besar —
                  // dibatasi maxContentWidth() dari ResponsiveHelper, di-center.
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: shouldScroll
                  ? SingleChildScrollView(
                      physics: const BouncingScrollPhysics(),
                      child: Padding(
                        padding: EdgeInsets.only(
                          top: ResponsiveHelper.hp(context, 5.5),
                          bottom: ResponsiveHelper.hp(context, 2),
                        ),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          crossAxisAlignment: CrossAxisAlignment.center,
                          children: [
                            // Logo
                            FadeTransition(
                              opacity: _fadeAnim,
                              child: ScaleTransition(
                                scale: _scaleAnim,
                                child: Image.asset(
                                  'assets/icon/icon.png',
                                  width: ResponsiveHelper.wp(context, 46),
                                ),
                              ),
                            ),

                            SizedBox(height: ResponsiveHelper.hp(context, 3.8)),

                            // Kurir
                            FadeTransition(
                              opacity: _fadeAnim,
                              child: SizedBox(
                                width: double.infinity,
                                child: Image.asset(
                                  'assets/icon/kurir.png',
                                  fit: BoxFit.contain,
                                  alignment: Alignment.bottomCenter,
                                ),
                              ),
                            ),

                            SizedBox(height: ResponsiveHelper.hp(context, 2.2)),

                            // 3 icon fitur
                            FadeTransition(
                              opacity: _fadeAnim,
                              child: Padding(
                                padding: EdgeInsets.symmetric(
                                  horizontal: ResponsiveHelper.wp(context, 3.2),
                                ),
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                                  children: const [
                                    _FeatureItem(
                                      icon: Icons.shopping_cart_outlined,
                                      title: 'Lengkap',
                                      subtitle: 'Pilihan Produk',
                                    ),
                                    _FeatureItem(
                                      icon: Icons.verified_outlined,
                                      title: 'Terpercaya',
                                      subtitle: 'Kualitas Terjamin',
                                    ),
                                    _FeatureItem(
                                      icon: Icons.local_shipping_outlined,
                                      title: 'Cepat',
                                      subtitle: 'Pengiriman',
                                    ),
                                  ],
                                ),
                              ),
                            ),

                            SizedBox(height: ResponsiveHelper.hp(context, 2.2)),

                            // ── Loading indicator
                            SizedBox(
                              width: ResponsiveHelper.wp(context, 9.6),
                              height: ResponsiveHelper.wp(context, 9.6),
                              child: const CircularProgressIndicator(
                                valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                strokeWidth: 3.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                    )
                  : Column(
                      children: [
                        SizedBox(height: ResponsiveHelper.hp(context, 5.5)),

                        // Logo
                        FadeTransition(
                          opacity: _fadeAnim,
                          child: ScaleTransition(
                            scale: _scaleAnim,
                            child: Image.asset(
                              'assets/icon/icon.png',
                              width: ResponsiveHelper.wp(context, 46),
                            ),
                          ),
                        ),

                        // Kurir
                        Expanded(
                          child: ConstrainedBox(
                            constraints: BoxConstraints(
                              maxHeight: ResponsiveHelper.hp(context, 45),
                            ),
                            child: FadeTransition(
                              opacity: _fadeAnim,
                              child: Image.asset(
                                'assets/icon/kurir.png',
                                width: double.infinity,
                                fit: BoxFit.contain,
                                alignment: Alignment.bottomCenter,
                              ),
                            ),
                          ),
                        ),

                        // 3 icon fitur
                        FadeTransition(
                          opacity: _fadeAnim,
                          child: Padding(
                            padding: EdgeInsets.symmetric(
                              horizontal: ResponsiveHelper.wp(context, 3.2),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                              children: const [
                                _FeatureItem(
                                  icon: Icons.shopping_cart_outlined,
                                  title: 'Lengkap',
                                  subtitle: 'Pilihan Produk',
                                ),
                                _FeatureItem(
                                  icon: Icons.verified_outlined,
                                  title: 'Terpercaya',
                                  subtitle: 'Kualitas Terjamin',
                                ),
                                _FeatureItem(
                                  icon: Icons.local_shipping_outlined,
                                  title: 'Cepat',
                                  subtitle: 'Pengiriman',
                                ),
                              ],
                            ),
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 2.2)),

                        // ── Loading indicator
                        Padding(
                          padding: EdgeInsets.only(
                            bottom: ResponsiveHelper.hp(context, 2),
                          ),
                          child: SizedBox(
                            width: ResponsiveHelper.wp(context, 9.6),
                            height: ResponsiveHelper.wp(context, 9.6),
                            child: const CircularProgressIndicator(
                              valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                              strokeWidth: 3.5,
                            ),
                          ),
                        ),
                      ],
                    ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ── Light streak diagonal
class _LightStreakPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    _drawStreak(canvas, size,
      startX: -size.width * 0.1, startY: size.height * 0.85,
      endX: size.width * 1.1,   endY: size.height * 0.2,
      width: size.width * 0.55, opacity: 0.10,
    );
    _drawStreak(canvas, size,
      startX: size.width * 0.2, startY: size.height * 1.0,
      endX: size.width * 1.2,   endY: size.height * 0.1,
      width: size.width * 0.22, opacity: 0.07,
    );

    final wheelGlow = Paint()
      ..shader = RadialGradient(
        colors: [
          const Color(0xFFFFD600).withOpacity(0.40),
          const Color(0xFFFF9800).withOpacity(0.15),
          Colors.transparent,
        ],
        stops: const [0.0, 0.4, 1.0],
      ).createShader(Rect.fromCircle(
        center: Offset(size.width * 0.72, size.height * 0.60),
        radius: size.width * 0.35,
      ));
    canvas.drawCircle(
      Offset(size.width * 0.72, size.height * 0.60),
      size.width * 0.35,
      wheelGlow,
    );
  }

  void _drawStreak(Canvas canvas, Size size, {
    required double startX, required double startY,
    required double endX,   required double endY,
    required double width,  required double opacity,
  }) {
    final angle = math.atan2(endY - startY, endX - startX);
    final perpAngle = angle + math.pi / 2;
    final dx = math.cos(perpAngle) * width / 2;
    final dy = math.sin(perpAngle) * width / 2;

    final path = Path()
      ..moveTo(startX + dx, startY + dy)
      ..lineTo(endX + dx, endY + dy)
      ..lineTo(endX - dx, endY - dy)
      ..lineTo(startX - dx, startY - dy)
      ..close();

    final paint = Paint()
      ..shader = LinearGradient(
        begin: Alignment.centerLeft,
        end: Alignment.centerRight,
        colors: [
          Colors.white.withOpacity(0),
          Colors.white.withOpacity(opacity),
          Colors.white.withOpacity(0),
        ],
        stops: const [0.0, 0.5, 1.0],
      ).createShader(
        Rect.fromPoints(Offset(startX, startY), Offset(endX, endY)),
      );

    canvas.drawPath(path, paint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

// ── Widget fitur bawah
class _FeatureItem extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;

  const _FeatureItem({
    required this.icon,
    required this.title,
    required this.subtitle,
  });

  @override
  Widget build(BuildContext context) {
    final circleSize = ResponsiveHelper.wp(context, 13.9);

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: circleSize,
          height: circleSize,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            border: Border.all(color: Colors.white, width: 2),
          ),
          child: Icon(
            icon,
            color: Colors.white,
            size: ResponsiveHelper.wp(context, 6.9),
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
        Text(
          title,
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.bold,
            fontSize: ResponsiveHelper.sp(context, 13),
          ),
        ),
        Text(
          subtitle,
          style: TextStyle(
            color: Colors.white70,
            fontSize: ResponsiveHelper.sp(context, 10),
          ),
        ),
      ],
    );
  }
}