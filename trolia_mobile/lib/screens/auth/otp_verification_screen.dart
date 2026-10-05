import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'dart:async';
import 'dart:convert';

import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../utils/constants.dart';
import 'reset_password_screen.dart';

class OtpVerificationScreen extends StatefulWidget {
  final String email;

  const OtpVerificationScreen({Key? key, required this.email})
      : super(key: key);

  @override
  State<OtpVerificationScreen> createState() => _OtpVerificationScreenState();
}

class _OtpVerificationScreenState extends State<OtpVerificationScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color darkGreen    = Color(0xFF1B5E20);
  static const Color whiteColor   = Colors.white;

  final List<TextEditingController> _otpControllers =
      List.generate(6, (_) => TextEditingController());
  final List<FocusNode> _focusNodes = List.generate(6, (_) => FocusNode());

  bool _isLoading = false;
  bool _isResending = false;
  int _secondsLeft = 120;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _startTimer();
  }

  @override
  void dispose() {
    _timer?.cancel();
    for (var c in _otpControllers) c.dispose();
    for (var f in _focusNodes) f.dispose();
    super.dispose();
  }

  void _startTimer() {
    _timer?.cancel();
    setState(() => _secondsLeft = 120);
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_secondsLeft == 0) {
        timer.cancel();
      } else {
        setState(() => _secondsLeft--);
      }
    });
  }

  String get _timerText {
    final m = (_secondsLeft ~/ 60).toString().padLeft(2, '0');
    final s = (_secondsLeft % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  String get _otpValue => _otpControllers.map((c) => c.text).join();

  Future<void> _verifikasiOtp() async {
    if (_otpValue.length < 6) {
      NotificationHelper.showOtpError('Masukkan 6 digit kode OTP');
      return;
    }
    if (_secondsLeft == 0) {
      NotificationHelper.showOtpError('Kode OTP sudah kadaluarsa. Kirim ulang.');
      return;
    }
    setState(() => _isLoading = true);
    try {
      final url = '${Constants.baseUrl}/v1/verify-otp/email';
      print('URL Request: $url');
      final response = await http.post(
        Uri.parse(url),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({'email': widget.email, 'otp': _otpValue}),
      );
      final decoded = jsonDecode(response.body);
      final data = decoded is Map<String, dynamic> ? decoded : <String, dynamic>{};

      if (response.statusCode != 200 || data['success'] != true) {
        final message = data['message']?.toString() ?? 'Kode OTP tidak valid.';
        if (!mounted) return;
        NotificationHelper.showOtpError(message);
        return;
      }

      if (!mounted) return;
      await Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) => ResetPasswordScreen(
            email: widget.email,
            token: _otpValue,
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      NotificationHelper.showOtpError(
        'Terjadi kesalahan saat memverifikasi OTP.',
      );
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _kirimUlangOtp() async {
    setState(() => _isResending = true);
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/forgot-password/send-otp'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({'email': widget.email}),
      );
      if (response.statusCode == 200) {
        for (var c in _otpControllers) c.clear();
        _focusNodes[0].requestFocus();
        _startTimer();
      } else {
        final data = jsonDecode(response.body);
        setState(() => _isResending = false);
        NotificationHelper.showOtpError(
            data['message']?.toString() ?? 'Gagal mengirim ulang OTP.');
        return;
      }
    } catch (e) {
      NotificationHelper.showOtpError('Terjadi kesalahan: $e');
    } finally {
      setState(() => _isResending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.of(context).size;

    final double greenHeight = size.height * 0.50;
    final double kurirTop    = size.height * 0.12;
    final double kurirHeight = greenHeight - kurirTop + size.height * 0.08;
    final double cardTop     = greenHeight - size.height * 0.14;

    return Scaffold(
      backgroundColor: Colors.white,
      resizeToAvoidBottomInset: false,
      body: Stack(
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
          // ══════════════════════════════════════
          Positioned(
            top: ResponsiveHelper.hp(context, 4.5),
            left: 16,
            child: GestureDetector(
              onTap: () => Navigator.pop(context),
              child: Container(
                padding: const EdgeInsets.all(8),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.arrow_back,
                    color: primaryGreen, size: 20),
              ),
            ),
          ),

          // ══════════════════════════════════════
          // LAYER 3 — Logo Trolia
          // ══════════════════════════════════════
          Positioned(
            top: size.height * 0.035,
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
            top: greenHeight - 30,
            left: 0, right: 0, bottom: 0,
            child: ClipPath(
              clipper: _CurvedTopClipper(),
              child: Container(color: Colors.white),
            ),
          ),

          // ══════════════════════════════════════
          // LAYER 6 — Card floating
          // ══════════════════════════════════════
          Positioned(
            top: cardTop,
            left: 16, right: 16,
            bottom: 16 + ResponsiveHelper.bottomSafeAreaPadding(context),
            child: SingleChildScrollView(
              child: Container(
                decoration: BoxDecoration(
                  color: whiteColor,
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
                  padding: const EdgeInsets.symmetric(
                      horizontal: 24, vertical: 20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [

                      // Ilustrasi envelope + lock badge
                      Center(
                        child: Stack(
                          clipBehavior: Clip.none,
                          children: [
                            Container(
                              padding: EdgeInsets.all(
                                  ResponsiveHelper.wp(context, 4)),
                              decoration: BoxDecoration(
                                color: primaryGreen.withOpacity(0.1),
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(
                                Icons.mark_email_unread_outlined,
                                size: 38,
                                color: primaryGreen,
                              ),
                            ),
                            Positioned(
                              right: -4,
                              bottom: -4,
                              child: Container(
                                padding: const EdgeInsets.all(6),
                                decoration: const BoxDecoration(
                                  color: primaryGreen,
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(Icons.lock,
                                    size: 12, color: Colors.white),
                              ),
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 12),

                      // Judul
                      Center(
                        child: RichText(
                          text: TextSpan(
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 20),
                              fontWeight: FontWeight.w900,
                              color: Colors.black87,
                            ),
                            children: const [
                              TextSpan(text: 'Verifikasi '),
                              TextSpan(
                                text: 'Kode OTP',
                                style: TextStyle(color: primaryGreen),
                              ),
                            ],
                          ),
                        ),
                      ),

                      const SizedBox(height: 6),

                      Center(
                        child: RichText(
                          textAlign: TextAlign.center,
                          text: TextSpan(
                            style: TextStyle(
                              color: Colors.grey,
                              fontSize: ResponsiveHelper.sp(context, 12),
                              height: 1.4,
                            ),
                            children: [
                              const TextSpan(
                                  text:
                                      'Masukkan 6 digit kode OTP yang telah dikirim ke\n'),
                              TextSpan(
                                text: widget.email,
                                style: const TextStyle(
                                  color: Color(0xFF444444),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),

                      const SizedBox(height: 16),

                      // OTP boxes
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: List.generate(
                            6, (index) => _buildOtpBox(index)),
                      ),

                      if (_secondsLeft > 0) ...[
                        const SizedBox(height: 12),

                        // Timer
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          decoration: BoxDecoration(
                            color: primaryGreen.withOpacity(0.06),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Center(
                            child: RichText(
                              text: TextSpan(
                                style: const TextStyle(
                                    fontSize: 12, color: Colors.grey),
                                children: [
                                  const WidgetSpan(
                                    alignment:
                                        PlaceholderAlignment.middle,
                                    child: Icon(Icons.timer_outlined,
                                        size: 13, color: primaryGreen),
                                  ),
                                  const TextSpan(
                                      text: '  Kode berlaku selama '),
                                  TextSpan(
                                    text: _timerText,
                                    style: const TextStyle(
                                      color: Color(0xFFFF6B00),
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ],

                      const SizedBox(height: 16),

                      // Tombol Verifikasi
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: _isLoading ? null : _verifikasiOtp,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: primaryGreen,
                            disabledBackgroundColor: Colors.grey.shade300,
                            padding:
                                const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            elevation: 3,
                          ),
                          child: _isLoading
                              ? const SizedBox(
                                  height: 20,
                                  width: 20,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    valueColor: AlwaysStoppedAnimation(
                                        Colors.white),
                                  ),
                                )
                              : const Text(
                                  'Verifikasi OTP',
                                  style: TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.bold,
                                    color: Colors.white,
                                  ),
                                ),
                        ),
                      ),

                      const SizedBox(height: 10),

                      const Center(
                        child: Text(
                          'Belum menerima kode?',
                          style: TextStyle(
                            fontSize: 12,
                            color: Colors.grey,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),

                      const SizedBox(height: 8),

                      // Kirim ulang
                      SizedBox(
                        width: double.infinity,
                        child: OutlinedButton(
                          onPressed:
                              _secondsLeft == 0 ? _kirimUlangOtp : null,
                          style: OutlinedButton.styleFrom(
                            padding:
                                const EdgeInsets.symmetric(vertical: 10),
                            side: BorderSide(
                              color: _secondsLeft == 0
                                  ? primaryGreen
                                  : Colors.grey.shade300,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: _isResending
                              ? const SizedBox(
                                  height: 16,
                                  width: 16,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    valueColor: AlwaysStoppedAnimation(
                                        primaryGreen),
                                  ),
                                )
                              : Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(Icons.refresh,
                                        size: 15,
                                        color: _secondsLeft == 0
                                            ? primaryGreen
                                            : Colors.grey),
                                    const SizedBox(width: 6),
                                    Text(
                                      _secondsLeft == 0
                                          ? 'Kirim ulang kode OTP'
                                          : 'Kirim ulang kode OTP ($_timerText)',
                                      style: TextStyle(
                                        color: _secondsLeft == 0
                                            ? primaryGreen
                                            : Colors.grey,
                                        fontSize: 12,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                        ),
                      ),

                      const SizedBox(height: 14),

                      const Center(
                        child: Text(
                          '© 2026 Trolia. Hak Cipta Dilindungi.',
                          style:
                              TextStyle(fontSize: 11, color: Colors.grey),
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
    );
  }

  Widget _buildOtpBox(int index) {
    return SizedBox(
      width: ResponsiveHelper.wp(context, 11),
      height: ResponsiveHelper.wp(context, 11),
      child: TextField(
        controller: _otpControllers[index],
        focusNode: _focusNodes[index],
        keyboardType: TextInputType.number,
        textAlign: TextAlign.center,
        maxLength: 1,
        autocorrect: false,                    // ← FIX: matikan autocorrect
        enableSuggestions: false,              // ← FIX: matikan suggestions
        autofillHints: null,                   // ← FIX: matikan autofill
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        style: const TextStyle(
          fontSize: 20,
          fontWeight: FontWeight.bold,
          color: Colors.black87,
        ),
        decoration: InputDecoration(
          counterText: '',
          hintText: '',                        // ← FIX: kosongkan hint
          filled: true,
          fillColor: Colors.white,
          contentPadding: EdgeInsets.zero,     // ← FIX: padding nol biar center
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: primaryGreen, width: 2),
          ),
        ),
        onChanged: (value) {
          if (value.isNotEmpty && index < 5) {
            _focusNodes[index + 1].requestFocus();
          } else if (value.isEmpty && index > 0) {
            _focusNodes[index - 1].requestFocus();
          }
        },
      ),
    );
  }
}

// ── Curved top clipper
class _CurvedTopClipper extends CustomClipper<Path> {
  @override
  Path getClip(Size size) {
    final path = Path();
    const curveHeight = 35.0;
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