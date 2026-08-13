import 'package:flutter/material.dart';
import 'package:flutter/services.dart'; // FIX: dibutuhkan untuk SystemUiOverlayStyle
import 'package:url_launcher/url_launcher.dart';
import 'dart:math' as math;
import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/fcm_helper.dart';
import '../../services/auth_service.dart';
import '../../services/storage_service.dart';
import '../customer/customer_home_screen.dart';
import '../kurir/kurir_home_screen.dart';
import 'register_screen.dart';
import 'forgot_password_screen.dart';
import 'privacy_policy_screen.dart';
import 'package:trolia_mobile/utils/app_version_helper.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({Key? key}) : super(key: key);

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen>
    with SingleTickerProviderStateMixin {
  static const Color primaryGreen  = Color(0xFF2A8A26);
  static const Color darkGreen     = Color(0xFF1B5E20);
  static const Color primaryOrange = Color(0xFFFF6B00);
  static const Color whiteColor    = Colors.white;

  final _emailCtrl      = TextEditingController();
  final _passwordCtrl   = TextEditingController();
  final _authService    = AuthService();
  final _storageService = StorageService();

  bool    _isLoading    = false;
  bool    _showPassword = false;
  String? _errorMessage;

  late AnimationController _animController;
  late Animation<double>   _fadeAnimation;

  @override
  void initState() {
    super.initState();

    // FIX: pastikan mode edge-to-edge aktif, konsisten dengan splash screen,
    // supaya kita bisa kontrol penuh warna status bar & nav bar sistem.
    SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);

    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 800),
    );
    _fadeAnimation = CurvedAnimation(
      parent: _animController,
      curve: Curves.easeIn,
    );
    _animController.forward();
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _passwordCtrl.dispose();
    _animController.dispose();
    super.dispose();
  }

  Future<void> _handleLogin() async {
    if (_emailCtrl.text.trim().isEmpty || _passwordCtrl.text.isEmpty) {
      NotificationHelper.showError('Email dan kata sandi tidak boleh kosong');
      return;
    }
    setState(() { _isLoading = true; _errorMessage = null; });
    try {
      final response = await _authService.login(
        _emailCtrl.text.trim(),
        _passwordCtrl.text,
      );
      final statusCode = response['statusCode'] as int?;
      if (statusCode != null) {
        if (statusCode == 404) {
          NotificationHelper.showError('Email tidak ditemukan');
          setState(() => _isLoading = false);
          return;
        } else if (statusCode == 401) {
          NotificationHelper.showError('Kata sandi salah');
          setState(() => _isLoading = false);
          return;
        } else if (statusCode >= 400) {
          NotificationHelper.showError('Akun tidak ditemukan, silakan daftar terlebih dahulu');
          setState(() => _isLoading = false);
          return;
        }
      }
      if (response.containsKey('error')) {
        setState(() { _errorMessage = response['error']; _isLoading = false; });
        return;
      }
      if (!response.containsKey('access_token')) {
        setState(() {
          _errorMessage = response['message']?.toString() ?? 'Login gagal. Silakan coba lagi.';
          _isLoading = false;
        });
        return;
      }
      await _storageService.saveToken(response['access_token']);
      FcmHelper.sendTokenToBackend();
      if (response.containsKey('user')) {
        final user = Map<String, dynamic>.from(response['user'] as Map);
        if (response.containsKey('roles')) {
          user['roles'] = (response['roles'] as List)
              .map((r) => {'name': r.toString()})
              .toList();
        }
        await _storageService.saveUser(user);
      }
      String? role;
      if (response['roles'] is List && (response['roles'] as List).isNotEmpty) {
        role = (response['roles'] as List).first.toString();
      }
      if (!mounted) return;
      if (role == 'mitra') {
        Navigator.of(context).pushReplacement(
            MaterialPageRoute(builder: (_) => const CustomerHomeScreen()));
      } else if (role == 'kurir') {
        Navigator.of(context).pushReplacement(
            MaterialPageRoute(builder: (_) => const KurirHomeScreen()));
      } else {
        Navigator.of(context).pushReplacement(
            MaterialPageRoute(builder: (_) => const CustomerHomeScreen()));
      }
    } catch (e) {
      setState(() { _errorMessage = 'Terjadi kesalahan: $e'; _isLoading = false; });
    }
  }

  void _openWhatsAppCS() async {
    const phoneNumber = '6281122856500';
    const message    = 'Halo Customer Service Trolia, saya ingin bertanya...';
    final waScheme   = 'whatsapp://send?phone=$phoneNumber&text=${Uri.encodeComponent(message)}';
    final waWeb      = 'https://wa.me/$phoneNumber?text=${Uri.encodeComponent(message)}';
    try {
      final launched = await launchUrl(
        Uri.parse(waScheme),
        mode: LaunchMode.externalApplication,
      );
      if (!launched) await launchUrl(Uri.parse(waWeb), mode: LaunchMode.externalApplication);
    } catch (_) {
      await launchUrl(Uri.parse(waWeb), mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    // FIX: MediaQuery.sizeOf() lebih efisien daripada .of(context).size
    final size          = MediaQuery.sizeOf(context);
    // FIX: dipakai untuk memberi ruang ekstra di card saat keyboard muncul
    final keyboardHeight = MediaQuery.viewInsetsOf(context).bottom;
    final double greenHeight = size.height * 0.48;
    final double cardTop     = greenHeight * 0.82;

    // FIX: kontrol warna status bar (atas, area hijau -> ikon terang) dan
    // navigation bar sistem (bawah, area putih/card -> ikon gelap), supaya
    // menyatu dengan desain, bukan default OS.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light, // Android, bg hijau
        statusBarBrightness: Brightness.dark,       // iOS, bg hijau
        systemNavigationBarColor: Colors.white,     // bg card di bawah putih
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        // ✅ FALSE — supaya layout tidak di-push ketika keyboard muncul
        resizeToAvoidBottomInset: false,
        backgroundColor: Colors.white,
        body: FadeTransition(
          opacity: _fadeAnimation,
          child: Stack(
            children: [

              // ══════════════════════════════════════
              // LAYER 1 — Background hijau gradient
              // ══════════════════════════════════════
              Positioned(
                top: 0, left: 0, right: 0,
                height: greenHeight + 30,
                child: Container(
                  decoration: const BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      colors: [
                        Color(0xFF1A6B17),
                        Color(0xFF2A8A26),
                        Color(0xFF3DAA35),
                      ],
                      stops: [0.0, 0.5, 1.0],
                    ),
                  ),
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 2 — Light streak diagonal
              // ══════════════════════════════════════
              Positioned(
                top: 0, left: 0, right: 0,
                height: greenHeight + 30,
                child: CustomPaint(
                  painter: _StreakPainter(),
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 3 — Dot pattern kiri (dekoratif)
              // ══════════════════════════════════════
              Positioned(
                top: 0, left: 0,
                width: size.width * 0.28,
                height: greenHeight * 0.7,
                child: Opacity(
                  opacity: 0.18,
                  child: CustomPaint(painter: _DotPainter()),
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 4 — Logo Trolia
              // FIX: tambah topSafeAreaPadding supaya tidak nabrak
              // status bar / notch / dynamic island di device tertentu.
              // ══════════════════════════════════════
              Positioned(
                top: ResponsiveHelper.topSafeAreaPadding(context) +
                    size.height * 0.020,
                left: 0, right: 0,
                child: Center(
                  child: Image.asset(
                    'assets/icon/icon.png',
                    width: size.width * 0.32,
                  ),
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 5 — Kurir image
              // ══════════════════════════════════════
              Positioned(
                top: size.height * 0.105,
                left: 0, right: 0,
                height: greenHeight - size.height * 0.04,
                child: Image.asset(
                  'assets/icon/kurir.png',
                  fit: BoxFit.contain,
                  alignment: Alignment.bottomCenter,
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 6 — Curved white background
              // ══════════════════════════════════════
              Positioned(
                top: greenHeight - 40,
                left: 0, right: 0, bottom: 0,
                child: ClipPath(
                  clipper: _CurvedTopClipper(),
                  child: Container(color: Colors.white),
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 7 — Card putih (bottom sheet)
              // FIX: sekarang dibungkus SingleChildScrollView dan
              // "bottom: 0" (bukan cuma auto-size), sehingga:
              // - kalau konten lebih tinggi dari ruang yang tersedia
              //   (HP layar pendek), konten bisa di-scroll, tidak
              //   overflow/terpotong.
              // - kalau keyboard muncul, padding bawah otomatis
              //   nambah sebesar tinggi keyboard, jadi field & tombol
              //   "Masuk" tetap bisa dijangkau dengan scroll — sesuai
              //   niat awal komentar "user cukup scroll", yang di versi
              //   sebelumnya belum benar-benar diimplementasikan.
              // ══════════════════════════════════════
              Positioned(
                top: cardTop,
                left: ResponsiveHelper.cardHorizontalMargin(context),
                right: ResponsiveHelper.cardHorizontalMargin(context),
                bottom: 0,
                child: Container(
                  decoration: BoxDecoration(
                    color: whiteColor,
                    borderRadius: const BorderRadius.vertical(
                      top: Radius.circular(24),
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.15),
                        blurRadius: 20,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    padding: EdgeInsets.only(
                      left: ResponsiveHelper.wp(context, 6.4),
                      right: ResponsiveHelper.wp(context, 6.4),
                      top: ResponsiveHelper.hp(context, 1.5),
                      // FIX: padding bawah dinamis = jarak aman nav bar
                      // sistem + tinggi keyboard (kalau sedang muncul).
                      bottom: ResponsiveHelper.hp(context, 2.5) +
                          ResponsiveHelper.bottomSafeAreaPadding(context) +
                          keyboardHeight,
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [

                        // Judul
                        RichText(
                          text: TextSpan(
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 26),
                              fontWeight: FontWeight.w900,
                              color: Colors.black87,
                            ),
                            children: const [
                              TextSpan(text: 'Selamat '),
                              TextSpan(
                                text: 'Datang!',
                                style: TextStyle(color: primaryGreen),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                        Text(
                          'Masuk untuk melanjutkan belanja hemat di Trolia',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            color: Colors.grey,
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 1.7)),

                        // ── Email
                        Text('Email',
                            style: TextStyle(
                                fontWeight: FontWeight.w700,
                                fontSize: ResponsiveHelper.sp(context, 14),
                                color: Colors.black87)),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        TextField(
                          controller: _emailCtrl,
                          keyboardType: TextInputType.emailAddress,
                          cursorColor: const Color(0xFF2DB523),
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14)),
                          decoration: _fieldDecoration(
                            context: context,
                            hint: 'Masukkan email Anda',
                            icon: Icons.email_outlined,
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                        // ── Kata Sandi
                        Text('Kata Sandi',
                            style: TextStyle(
                                fontWeight: FontWeight.w700,
                                fontSize: ResponsiveHelper.sp(context, 14),
                                color: Colors.black87)),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        TextField(
                          controller: _passwordCtrl,
                          obscureText: !_showPassword,
                          cursorColor: const Color(0xFF2DB523),
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14)),
                          decoration: _fieldDecoration(
                            context: context,
                            hint: 'Masukkan kata sandi',
                            icon: Icons.lock_outline,
                            suffix: GestureDetector(
                              onTap: () => setState(
                                  () => _showPassword = !_showPassword),
                              child: Icon(
                                _showPassword
                                    ? Icons.visibility_off_outlined
                                    : Icons.visibility_outlined,
                                color: primaryGreen,
                                size: ResponsiveHelper.sp(context, 22),
                              ),
                            ),
                          ),
                        ),

                        // Lupa kata sandi
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Align(
                          alignment: Alignment.centerRight,
                          child: GestureDetector(
                            onTap: () => Navigator.push(
                              context,
                              MaterialPageRoute(
                                  builder: (_) => const ForgotPasswordScreen()),
                            ),
                            child: Text(
                              'Lupa kata sandi?',
                              style: TextStyle(
                                color: primaryGreen,
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ),

                        // Error message
                        if (_errorMessage != null) ...[
                          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                          Container(
                            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.7)),
                            decoration: BoxDecoration(
                              color: Colors.red.shade50,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: Colors.red.shade200),
                            ),
                            child: Row(
                              children: [
                                Icon(Icons.error_outline,
                                    color: Colors.red.shade700,
                                    size: ResponsiveHelper.sp(context, 18)),
                                SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                                Expanded(
                                  child: Text(_errorMessage!,
                                      style: TextStyle(
                                          color: Colors.red.shade700,
                                          fontSize: ResponsiveHelper.sp(context, 13))),
                                ),
                              ],
                            ),
                          ),
                        ],

                        SizedBox(height: ResponsiveHelper.hp(context, 1.7)),

                        // ── Tombol Masuk
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton(
                            onPressed: _isLoading ? null : _handleLogin,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: primaryGreen,
                              disabledBackgroundColor: Colors.grey.shade300,
                              padding: EdgeInsets.symmetric(
                                  vertical: ResponsiveHelper.hp(context, 1.8)),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              elevation: 3,
                            ),
                            child: _isLoading
                                ? SizedBox(
                                    height: ResponsiveHelper.sp(context, 20),
                                    width: ResponsiveHelper.sp(context, 20),
                                    child: const CircularProgressIndicator(
                                      strokeWidth: 2,
                                      valueColor: AlwaysStoppedAnimation(
                                          Colors.white),
                                    ),
                                  )
                                : Text(
                                    'Masuk',
                                    style: TextStyle(
                                      color: whiteColor,
                                      fontSize: ResponsiveHelper.sp(context, 16),
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                        // ── Belum punya akun?
                        Center(
                          child: GestureDetector(
                            onTap: () => Navigator.push(
                              context,
                              MaterialPageRoute(
                                  builder: (_) => const RegisterScreen()),
                            ),
                            child: RichText(
                              text: TextSpan(
                                style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 12),
                                    color: Colors.black54),
                                children: const [
                                  TextSpan(text: 'Belum punya akun? '),
                                  TextSpan(
                                    text: 'Daftar sekarang',
                                    style: TextStyle(
                                      color: primaryGreen,
                                      fontWeight: FontWeight.bold,
                                      decoration: TextDecoration.underline,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                        Center(
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              GestureDetector(
                                onTap: () => Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                      builder: (_) => const PrivacyPolicyScreen()),
                                ),
                                child: Row(
                                  children: [
                                    Icon(Icons.verified_user,
                                        color: primaryGreen,
                                        size: ResponsiveHelper.sp(context, 14)),
                                    SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                                    Text('Privasi',
                                        style: TextStyle(
                                            color: primaryGreen,
                                            fontSize: ResponsiveHelper.sp(context, 12),
                                            fontWeight: FontWeight.w600)),
                                  ],
                                ),
                              ),
                              Container(
                                margin: EdgeInsets.symmetric(
                                    horizontal: ResponsiveHelper.wp(context, 2.7)),
                                width: 1,
                                height: ResponsiveHelper.sp(context, 14),
                                color: Colors.grey,
                              ),
                              FutureBuilder<String>(
                                future: AppVersionHelper.getVersion(),
                                builder: (context, snapshot) {
                                  final versionText = snapshot.data != null
                                      ? 'Versi ${snapshot.data}'
                                      : 'Versi ...';
                                  return Text(
                                    versionText,
                                    style: TextStyle(
                                        color: Colors.grey,
                                        fontSize: ResponsiveHelper.sp(context, 12)),
                                  );
                                },
                              ),
                            ],
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 2.2)),

                        // Footer copyright (di dalam card)
                        Center(
                          child: Text(
                            '© 2026 Trolia. Hak Cipta Dilindungi.',
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11),
                              color: Colors.grey.shade400,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),

                        SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                      ],
                    ),
                  ),
                ),
              ),

              // ══════════════════════════════════════
              // LAYER 8 — CS Button (pojok kanan atas)
              // FIX: tambah topSafeAreaPadding + ukuran responsif.
              // ══════════════════════════════════════
              Positioned(
                top: ResponsiveHelper.topSafeAreaPadding(context) +
                    size.height * 0.028,
                right: 12,
                child: GestureDetector(
                  onTap: _openWhatsAppCS,
                  child: Image.asset(
                    'assets/icon/cstrolia.png',
                    width: ResponsiveHelper.wp(context, 13.8),
                    height: ResponsiveHelper.wp(context, 13.8),
                    fit: BoxFit.contain,
                  ),
                ),
              ),

              // ── Loading overlay
              if (_isLoading)
                Container(
                  color: Colors.black54,
                  child: const Center(
                    child: CircularProgressIndicator(color: Colors.white),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  InputDecoration _fieldDecoration({
    required BuildContext context,
    required String hint,
    required IconData icon,
    Widget? suffix,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: TextStyle(
          color: Colors.grey.shade400,
          fontSize: ResponsiveHelper.sp(context, 14)),
      prefixIcon: Icon(icon, color: primaryGreen, size: ResponsiveHelper.sp(context, 22)),
      suffixIcon: suffix,
      filled: true,
      fillColor: Colors.grey.shade50,
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: Colors.grey.shade300),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: primaryGreen, width: 1.5),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: Colors.red.shade300),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: Colors.red.shade400),
      ),
      contentPadding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
        vertical: ResponsiveHelper.hp(context, 1.7),
      ),
    );
  }
}

// ── Curved top clipper
class _CurvedTopClipper extends CustomClipper<Path> {
  @override
  Path getClip(Size size) {
    final path = Path();
    const curveHeight = 60.0;
    path.moveTo(0, curveHeight);
    path.quadraticBezierTo(size.width / 2, 0, size.width, curveHeight);
    path.lineTo(size.width, size.height);
    path.lineTo(0, size.height);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(CustomClipper<Path> oldClipper) => false;
}

// ── Light streak painter
class _StreakPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    _draw(canvas, size,
        sx: -size.width * 0.1, sy: size.height * 0.9,
        ex:  size.width * 1.1, ey: size.height * 0.15,
        w: size.width * 0.5,   op: 0.13);
    _draw(canvas, size,
        sx:  size.width * 0.3, sy: size.height * 1.0,
        ex:  size.width * 1.2, ey: size.height * 0.05,
        w: size.width * 0.2,   op: 0.08);

    final glow = Paint()
      ..shader = RadialGradient(
        colors: [
          const Color(0xFFFFD600).withOpacity(0.45),
          const Color(0xFFFF9800).withOpacity(0.18),
          Colors.transparent,
        ],
        stops: const [0.0, 0.4, 1.0],
      ).createShader(Rect.fromCircle(
        center: Offset(size.width * 0.75, size.height * 0.65),
        radius: size.width * 0.32,
      ));
    canvas.drawCircle(
      Offset(size.width * 0.75, size.height * 0.65),
      size.width * 0.32,
      glow,
    );
  }

  void _draw(Canvas canvas, Size size, {
    required double sx, required double sy,
    required double ex, required double ey,
    required double w,  required double op,
  }) {
    final angle = math.atan2(ey - sy, ex - sx);
    final pa    = angle + math.pi / 2;
    final dx    = math.cos(pa) * w / 2;
    final dy    = math.sin(pa) * w / 2;

    final path = Path()
      ..moveTo(sx + dx, sy + dy)
      ..lineTo(ex + dx, ey + dy)
      ..lineTo(ex - dx, ey - dy)
      ..lineTo(sx - dx, sy - dy)
      ..close();

    canvas.drawPath(path, Paint()
      ..shader = LinearGradient(
        colors: [
          Colors.white.withOpacity(0),
          Colors.white.withOpacity(op),
          Colors.white.withOpacity(0),
        ],
        stops: const [0.0, 0.5, 1.0],
      ).createShader(Rect.fromPoints(Offset(sx, sy), Offset(ex, ey))));
  }

  @override
  bool shouldRepaint(covariant CustomPainter old) => false;
}

// ── Dot pattern painter
class _DotPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final random = math.Random(42);
    for (double x = 0; x < size.width; x += 18) {
      for (double y = 0; y < size.height; y += 18) {
        final radius  = 1.0 + random.nextDouble() * 2.0;
        final opacity = 0.1 + random.nextDouble() * 0.25;
        canvas.drawCircle(
          Offset(x + random.nextDouble() * 6, y + random.nextDouble() * 6),
          radius,
          Paint()..color = Colors.white.withOpacity(opacity),
        );
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter old) => false;
}