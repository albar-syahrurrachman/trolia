import 'package:flutter/material.dart';
import 'package:flutter/services.dart'; // FIX: dibutuhkan untuk SystemUiOverlayStyle
import 'package:flutter/gestures.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'dart:convert';

import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../utils/constants.dart';
import 'otp_verification_screen.dart';

class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({Key? key}) : super(key: key);

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color darkGreen    = Color(0xFF1B5E20);
  static const Color lightGreen   = Color(0xFF3DAA35);

  final _emailCtrl = TextEditingController();
  bool _isLoading  = false;

  @override
  void initState() {
    super.initState();
    // FIX: konsisten dengan screen lain — pastikan mode edge-to-edge aktif
    // supaya warna status bar / nav bar sistem bisa dikontrol penuh.
    SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    super.dispose();
  }

  Future<void> _kirimOtp() async {
    if (_emailCtrl.text.trim().isEmpty) {
      NotificationHelper.showError('Email tidak boleh kosong');
      return;
    }
    setState(() => _isLoading = true);
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/forgot-password/send-otp'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({'email': _emailCtrl.text.trim()}),
      );
      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        if (!mounted) return;
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => OtpVerificationScreen(
              email: _emailCtrl.text.trim(),
            ),
          ),
        );
        setState(() => _isLoading = false);
      } else {
        final message =
            data['message']?.toString() ?? 'Gagal mengirim OTP. Coba lagi.';
        setState(() => _isLoading = false);
        NotificationHelper.showError(message);
      }
    } catch (e) {
      setState(() => _isLoading = false);
      NotificationHelper.showError('Terjadi kesalahan: $e');
    }
  }

  Future<void> _hubungiCS() async {
    const phone   = '6281990608817';
    const message =
        'Halo Customer Service Trolia, saya tidak menerima kode OTP untuk reset kata sandi. Mohon bantuannya. Terima kasih.';
    final encodedMsg  = Uri.encodeComponent(message);
    final whatsappUri = Uri.parse('whatsapp://send?phone=$phone&text=$encodedMsg');
    final webUri      = Uri.parse('https://wa.me/$phone?text=$encodedMsg');

    try {
      bool launched = await launchUrl(
        whatsappUri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched) {
        launched = await launchUrl(
          webUri,
          mode: LaunchMode.externalApplication,
        );
      }
      if (!launched) {
        NotificationHelper.showError('Tidak dapat membuka WhatsApp');
      }
    } catch (e) {
      try {
        await launchUrl(webUri, mode: LaunchMode.externalApplication);
      } catch (_) {
        NotificationHelper.showError('Tidak dapat membuka WhatsApp');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    // FIX: MediaQuery.sizeOf() lebih efisien daripada .of(context).size
    final size = MediaQuery.sizeOf(context);
    // FIX: dipakai supaya card bisa scroll ekstra saat keyboard muncul
    final keyboardHeight = MediaQuery.viewInsetsOf(context).bottom;
    final topPadding = ResponsiveHelper.topSafeAreaPadding(context);

    final double greenHeight = size.height * 0.40;   // ← 50% layar
    final double kurirTop    = topPadding + size.height * 0.12;
    final double kurirHeight = greenHeight - kurirTop + size.height * 0.08;
    // FIX: curveHeight clipper dan posisi card sekarang berasal dari satu
    // nilai yang sama (sebelumnya "35" di clipper dan "30" di posisi card
    // adalah dua angka terpisah yang rawan tidak sinkron).
    final double curveHeight = ResponsiveHelper.hp(context, 4.3);
    final double cardTop     = greenHeight - curveHeight;

    // FIX: kontrol warna status bar (atas, hijau -> ikon terang) dan
    // navigation bar sistem (bawah, konten putih -> ikon gelap).
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Colors.white,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: Colors.white,
        resizeToAvoidBottomInset: false,
        body: Stack(
          children: [

            // ══════════════════════════════════════
            // LAYER 1 — Background hijau gradient (~50% atas)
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
                      primaryGreen,
                      Color(0xFF3DAA35),
                    ],
                    stops: [0.0, 0.5, 1.0],
                  ),
                ),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 2 — Tombol back
            // FIX: tambah topSafeAreaPadding supaya tidak nabrak
            // status bar / notch / dynamic island.
            // ══════════════════════════════════════
            Positioned(
              top: topPadding + ResponsiveHelper.hp(context, 1.5),
              left: ResponsiveHelper.wp(context, 4.3),
              child: GestureDetector(
                onTap: () => Navigator.pop(context),
                child: Container(
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(Icons.arrow_back,
                      color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                ),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 3 — Logo Trolia
            // FIX: tambah topSafeAreaPadding
            // ══════════════════════════════════════
            Positioned(
              top: topPadding + size.height * 0.020,
              left: 0, right: 0,
              child: Center(
                child: Image.asset(
                  'assets/icon/icon.png',
                  width: size.width * 0.38,
                ),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 4 — Kurir image
            // ══════════════════════════════════════
            Positioned(
              top: kurirTop,
              left: 0, right: 0,
              height: kurirHeight,
              child: Image.asset(
                'assets/icon/kurir.png',
                fit: BoxFit.contain,
                alignment: Alignment.bottomCenter,
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 5 — Curved white background
            // ══════════════════════════════════════
            Positioned(
              top: cardTop,
              left: 0, right: 0, bottom: 0,
              child: ClipPath(
                clipper: _CurvedTopClipper(curveHeight: curveHeight),
                child: Container(color: Colors.white),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 6 — Card floating
            // FIX PENTING: sebelumnya card ini tidak punya batas bawah
            // dan tidak bisa di-scroll. Sekarang diberi "bottom: 0" +
            // dibungkus SingleChildScrollView dengan padding bawah dinamis
            // (safe area nav bar + tinggi keyboard), supaya field email,
            // box CS, dan tombol "Kirim Kode OTP" selalu bisa dijangkau.
            // ══════════════════════════════════════
            Positioned(
              top: cardTop,
              left: ResponsiveHelper.cardHorizontalMargin(context),
              right: ResponsiveHelper.cardHorizontalMargin(context),
              // FIX: bukan "bottom: 0" lagi — card sekarang melayang dengan
              // jarak dari tepi bawah layar, supaya sudut membulatnya
              // kelihatan (konsisten dengan Login).
              bottom: ResponsiveHelper.hp(context, 2.2) +
                  ResponsiveHelper.bottomSafeAreaPadding(context),
              child: SingleChildScrollView(
                // FIX: SingleChildScrollView sekarang di LUAR, Container
                // (kotak putih + shadow) di DALAM — supaya card menyusut
                // mengikuti tinggi konten asli, bukan dipaksa penuh mengisi
                // ruang yang tersedia. Tetap bisa di-scroll kalau konten
                // lebih tinggi dari ruang tersedia (keyboard muncul).
                physics: const BouncingScrollPhysics(),
                child: Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(24),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.15),
                        blurRadius: 20,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: Padding(
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 2.5),
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 2.5) + keyboardHeight,
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [

                      // Icon lock reset
                      Center(
                        child: Container(
                          padding: EdgeInsets.all(
                              ResponsiveHelper.wp(context, 3.5)),
                          decoration: BoxDecoration(
                            color: primaryGreen.withOpacity(0.1),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            Icons.lock_reset,
                            size: ResponsiveHelper.sp(context, 36),
                            color: primaryGreen,
                          ),
                        ),
                      ),

                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                      // Judul
                      Center(
                        child: RichText(
                          text: TextSpan(
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 21),
                              fontWeight: FontWeight.bold,
                              fontFamily: Theme.of(context)
                                  .textTheme
                                  .bodyMedium
                                  ?.fontFamily,
                            ),
                            children: const [
                              TextSpan(
                                text: 'Lupa ',
                                style: TextStyle(color: Color(0xFF1A1A1A)),
                              ),
                              TextSpan(
                                text: 'Kata Sandi',
                                style: TextStyle(color: primaryGreen),
                              ),
                            ],
                          ),
                        ),
                      ),

                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),

                      // Deskripsi
                      Center(
                        child: Text(
                          'Masukkan email terdaftar pada akun Trolia Anda. '
                          'Kami akan mengirimkan kode OTP untuk mengatur ulang kata sandi Anda.',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            color: Colors.grey.shade600,
                            fontSize: ResponsiveHelper.sp(context, 12),
                            height: 1.4,
                          ),
                        ),
                      ),

                      SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                      // Label Email
                      Text(
                        'Email',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13),
                          fontWeight: FontWeight.w600,
                          color: const Color(0xFF444444),
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),

                      // Input Email
                      TextField(
                        controller: _emailCtrl,
                        keyboardType: TextInputType.emailAddress,
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14)),
                        decoration: InputDecoration(
                          hintText: 'Masukkan email Anda',
                          hintStyle: TextStyle(
                              color: Colors.grey,
                              fontSize: ResponsiveHelper.sp(context, 14)),
                          prefixIcon: Icon(
                            Icons.email_outlined,
                            color: primaryGreen,
                            size: ResponsiveHelper.sp(context, 22),
                          ),
                          filled: true,
                          fillColor: Colors.grey.shade50,
                          contentPadding: EdgeInsets.symmetric(
                              horizontal: ResponsiveHelper.wp(context, 4.3),
                              vertical: ResponsiveHelper.hp(context, 1.7)),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide:
                                BorderSide(color: Colors.grey.shade200),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide:
                                BorderSide(color: Colors.grey.shade200),
                          ),
                          focusedBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: const BorderSide(
                                color: primaryGreen, width: 1.5),
                          ),
                        ),
                      ),

                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                      // Box CS
                      Container(
                        padding: EdgeInsets.symmetric(
                          horizontal: ResponsiveHelper.wp(context, 3),
                          vertical: ResponsiveHelper.hp(context, 1),
                        ),
                        decoration: BoxDecoration(
                          color: Colors.grey.shade50,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.grey.shade200),
                        ),
                        child: Row(
                          children: [
                            ClipOval(
                              child: Image.asset(
                                'assets/icon/cstrolia.png',
                                width: ResponsiveHelper.wp(context, 7.5),
                                height: ResponsiveHelper.wp(context, 7.5),
                                fit: BoxFit.cover,
                              ),
                            ),
                            SizedBox(width: ResponsiveHelper.wp(context, 3)),
                            Expanded(
                              child: RichText(
                                text: TextSpan(
                                  style: TextStyle(
                                    fontSize:
                                        ResponsiveHelper.sp(context, 11.5),
                                    color: Colors.grey.shade700,
                                    height: 1.35,
                                  ),
                                  children: [
                                    const TextSpan(
                                      text:
                                          'Mengalami kendala? Hubungi Customer Service kami ',
                                    ),
                                    TextSpan(
                                      text: 'disini.',
                                      style: const TextStyle(
                                        color: primaryGreen,
                                        fontWeight: FontWeight.bold,
                                        decoration: TextDecoration.underline,
                                      ),
                                      recognizer: TapGestureRecognizer()
                                        ..onTap = _hubungiCS,
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),

                      SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

                      // Tombol Kirim Kode OTP
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: _isLoading ? null : _kirimOtp,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: primaryGreen,
                            disabledBackgroundColor: Colors.grey.shade300,
                            padding: EdgeInsets.symmetric(
                                vertical: ResponsiveHelper.hp(context, 1.6)),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            elevation: 2,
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
                                  'Kirim Kode OTP',
                                  style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 15),
                                    fontWeight: FontWeight.bold,
                                    color: Colors.white,
                                  ),
                                ),
                        ),
                      ),

                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                      // Footer
                      Center(
                        child: Text(
                          '© 2026 Trolia. Hak Cipta Dilindungi.',
                          style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11),
                              color: Colors.grey),
                        ),
                      ),
                      ],
                    ),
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

// ── Curved top clipper
// FIX: curveHeight sekarang parameter (bukan konstanta hardcoded terpisah
// dari posisi card di build()), supaya keduanya selalu sinkron.
class _CurvedTopClipper extends CustomClipper<Path> {
  final double curveHeight;
  const _CurvedTopClipper({required this.curveHeight});

  @override
  Path getClip(Size size) {
    final path = Path();
    path.moveTo(0, curveHeight);
    path.quadraticBezierTo(size.width / 2, 0, size.width, curveHeight);
    path.lineTo(size.width, size.height);
    path.lineTo(0, size.height);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(covariant _CurvedTopClipper oldClipper) =>
      oldClipper.curveHeight != curveHeight;
}