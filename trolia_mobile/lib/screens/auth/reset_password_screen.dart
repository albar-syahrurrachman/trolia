import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';

import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../utils/constants.dart';

class ResetPasswordScreen extends StatefulWidget {
  final String email;
  final String token;

  const ResetPasswordScreen({
    Key? key,
    required this.email,
    required this.token,
  }) : super(key: key);

  @override
  State<ResetPasswordScreen> createState() => _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends State<ResetPasswordScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);

  final _passwordCtrl     = TextEditingController();
  final _konfirmasiCtrl   = TextEditingController();
  bool _isLoading         = false;
  bool _obscurePassword   = true;
  bool _obscureKonfirmasi = true;
  String _passwordStrength = '';
  Color _strengthColor    = Colors.transparent;
  double _strengthValue   = 0;

  @override
  void initState() {
    super.initState();
    _passwordCtrl.addListener(_checkStrength);
  }

  @override
  void dispose() {
    _passwordCtrl.removeListener(_checkStrength);
    _passwordCtrl.dispose();
    _konfirmasiCtrl.dispose();
    super.dispose();
  }

  void _checkStrength() {
    final p = _passwordCtrl.text;
    if (p.isEmpty) {
      setState(() {
        _passwordStrength = '';
        _strengthValue    = 0;
        _strengthColor    = Colors.transparent;
      });
      return;
    }
    int score = 0;
    if (p.length >= 8) score++;
    if (RegExp(r'[A-Z]').hasMatch(p)) score++;
    if (RegExp(r'[0-9]').hasMatch(p)) score++;
    if (RegExp(r'[!@#\$&*~]').hasMatch(p)) score++;

    setState(() {
      if (score <= 1) {
        _passwordStrength = 'Lemah';
        _strengthColor    = Colors.red;
        _strengthValue    = 0.25;
      } else if (score == 2) {
        _passwordStrength = 'Sedang';
        _strengthColor    = const Color(0xFFFF6B00);
        _strengthValue    = 0.5;
      } else if (score == 3) {
        _passwordStrength = 'Kuat';
        _strengthColor    = Colors.lightGreen;
        _strengthValue    = 0.75;
      } else {
        _passwordStrength = 'Sangat Kuat';
        _strengthColor    = primaryGreen;
        _strengthValue    = 1.0;
      }
    });
  }

  Future<void> _resetPassword() async {
    if (_passwordCtrl.text.trim().isEmpty ||
        _konfirmasiCtrl.text.trim().isEmpty) {
      NotificationHelper.showError('Semua kolom harus diisi');
      return;
    }
    if (_passwordCtrl.text.length < 6) {
      NotificationHelper.showError('Kata sandi minimal 6 karakter');
      return;
    }
    if (_passwordCtrl.text != _konfirmasiCtrl.text) {
      NotificationHelper.showError('Kata sandi dan konfirmasi tidak cocok');
      return;
    }
    setState(() => _isLoading = true);
    try {
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/forgot-password/reset-password'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({
          'email': widget.email,
          'token': widget.token,
          'password': _passwordCtrl.text,
        }),
      );
      final data = jsonDecode(response.body);
      if (response.statusCode == 200) {
        setState(() => _isLoading = false);
        NotificationHelper.showSuccess('Kata sandi berhasil diubah!');
        if (!mounted) return;
        Navigator.of(context).popUntil((route) => route.isFirst);
      } else {
        final message =
            data['message']?.toString() ?? 'Gagal mengubah kata sandi.';
        setState(() => _isLoading = false);
        NotificationHelper.showError(message);
      }
    } catch (e) {
      setState(() => _isLoading = false);
      NotificationHelper.showError('Terjadi kesalahan: $e');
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
          // LAYER 6 — Card floating (ngikut konten)
          // ══════════════════════════════════════
          Positioned(
            top: cardTop,
            left: 16, right: 16, // ← bottom dihapus, card ngikut konten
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
                padding: const EdgeInsets.symmetric(
                    horizontal: 24, vertical: 20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [

                    // Icon gembok
                    Center(
                      child: Container(
                        padding: EdgeInsets.all(
                            ResponsiveHelper.wp(context, 4)),
                        decoration: BoxDecoration(
                          color: primaryGreen.withOpacity(0.1),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.lock_outline,
                          size: 38,
                          color: primaryGreen,
                        ),
                      ),
                    ),

                    const SizedBox(height: 12),

                    // Judul split color
                    Center(
                      child: RichText(
                        text: TextSpan(
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 20),
                            fontWeight: FontWeight.w900,
                            color: Colors.black87,
                          ),
                          children: const [
                            TextSpan(text: 'Buat '),
                            TextSpan(
                              text: 'Kata Sandi Baru',
                              style: TextStyle(color: primaryGreen),
                            ),
                          ],
                        ),
                      ),
                    ),

                    const SizedBox(height: 6),

                    Center(
                      child: Text(
                        'Kata sandi baru Anda harus berbeda\ndari kata sandi sebelumnya.',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: Colors.grey,
                          fontSize: ResponsiveHelper.sp(context, 12),
                          height: 1.4,
                        ),
                      ),
                    ),

                    const SizedBox(height: 16),

                    // Label Kata Sandi Baru
                    Text(
                      'Kata Sandi Baru',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFF444444),
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      controller: _passwordCtrl,
                      obscureText: _obscurePassword,
                      decoration: InputDecoration(
                        hintText: 'Masukkan kata sandi baru',
                        hintStyle: const TextStyle(
                            color: Colors.grey, fontSize: 14),
                        prefixIcon: const Icon(Icons.lock_outline,
                            color: primaryGreen),
                        suffixIcon: IconButton(
                          icon: Icon(
                            _obscurePassword
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                            color: Colors.grey,
                          ),
                          onPressed: () => setState(
                              () => _obscurePassword = !_obscurePassword),
                        ),
                        filled: true,
                        fillColor: Colors.white,
                        contentPadding: const EdgeInsets.symmetric(
                            horizontal: 16, vertical: 12),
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

                    // Password strength indicator
                    if (_passwordStrength.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          Text(
                            'Kekuatan Password: ',
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11),
                              color: Colors.grey,
                            ),
                          ),
                          Text(
                            _passwordStrength,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11),
                              fontWeight: FontWeight.bold,
                              color: _strengthColor,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(4),
                        child: LinearProgressIndicator(
                          value: _strengthValue,
                          backgroundColor: Colors.grey.shade200,
                          valueColor:
                              AlwaysStoppedAnimation(_strengthColor),
                          minHeight: 4,
                        ),
                      ),
                    ],

                    const SizedBox(height: 12),

                    // Label Konfirmasi
                    Text(
                      'Konfirmasi Kata Sandi',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFF444444),
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      controller: _konfirmasiCtrl,
                      obscureText: _obscureKonfirmasi,
                      decoration: InputDecoration(
                        hintText: 'Masukkan ulang kata sandi baru',
                        hintStyle: const TextStyle(
                            color: Colors.grey, fontSize: 14),
                        prefixIcon: const Icon(Icons.lock_outline,
                            color: primaryGreen),
                        suffixIcon: IconButton(
                          icon: Icon(
                            _obscureKonfirmasi
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                            color: Colors.grey,
                          ),
                          onPressed: () => setState(() =>
                              _obscureKonfirmasi = !_obscureKonfirmasi),
                        ),
                        filled: true,
                        fillColor: Colors.white,
                        contentPadding: const EdgeInsets.symmetric(
                            horizontal: 16, vertical: 12),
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

                    const SizedBox(height: 20),

                    // Tombol Simpan
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: _isLoading ? null : _resetPassword,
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
                                'Simpan Kata Sandi Baru',
                                style: TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.bold,
                                  color: Colors.white,
                                ),
                              ),
                      ),
                    ),

                    const SizedBox(height: 12),

                    SizedBox(
                      height: ResponsiveHelper.bottomSafeAreaPadding(context) +
                          ResponsiveHelper.hp(context, 2.0),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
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