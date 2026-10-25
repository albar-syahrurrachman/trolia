import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:flutter/services.dart';
import 'package:flutter/gestures.dart';
import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../services/auth_service.dart';
import '../../services/storage_service.dart';
import '../../providers/user_provider.dart';
import '../auth/login_screen.dart';
import 'privacy_policy_screen.dart';
import 'terms_conditions_screen.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({Key? key}) : super(key: key);

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen>
    with TickerProviderStateMixin {
  static const Color primaryGreen  = Color(0xFF2A8A26);
  static const Color darkGreen     = Color(0xFF1A6B17);
  static const Color lightGreenBg  = Color(0xFFE8F5E9);
  static const Color inputFill     = Color(0xFFF7FAF7);
  static const Color labelColor    = Color(0xFF1E1E1E);
  static const Color subtitleColor = Color(0xFF8A8A8A);

  final _namaController       = TextEditingController();
  final _whatsappController   = TextEditingController();
  final _emailController      = TextEditingController();
  final _passwordController   = TextEditingController();
  final _konfirmasiController = TextEditingController();
  final _authService          = AuthService();
  final _storageService       = StorageService();
  final _formKey1             = GlobalKey<FormState>();
  final _formKey2             = GlobalKey<FormState>();

  int  _step              = 1;
  bool _isLoading         = false;
  bool _showPassword      = false;
  bool _showKonfirmasi    = false;
  bool _agreeTerms        = false;
  String _selectedRole     = 'pelanggan'; // 'pelanggan' atau 'mitra'
  String _passwordStrength = '';
  Color  _strengthColor    = Colors.transparent;
  double _strengthValue    = 0;

  late AnimationController _slideController;
  late Animation<Offset>   _slideAnimation;
  late Animation<double>   _fadeAnim;

  @override
  void initState() {
    super.initState();

    _passwordController.addListener(_checkStrength);
    _slideController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 420),
    );
    _slideAnimation = Tween<Offset>(
      begin: const Offset(1.0, 0),
      end: Offset.zero,
    ).animate(CurvedAnimation(
      parent: _slideController,
      curve: Curves.easeOutCubic,
    ));
    _fadeAnim = CurvedAnimation(
      parent: _slideController,
      curve: Curves.easeOut,
    );
    _slideController.forward();
    _loadRegisterDraft();
  }

  Future<void> _loadRegisterDraft() async {
    final draft = await _storageService.getRegisterDraft();
    if (draft != null && mounted) {
      setState(() {
        _namaController.text     = draft['nama']     ?? '';
        _whatsappController.text = draft['whatsapp'] ?? '';
      });
    }
  }

  @override
  void dispose() {
    _passwordController.removeListener(_checkStrength);
    _slideController.dispose();
    _namaController.dispose();
    _whatsappController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _konfirmasiController.dispose();
    super.dispose();
  }

  void _checkStrength() {
    final p = _passwordController.text;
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
        _strengthColor    = const Color(0xFFE53935);
        _strengthValue    = 0.25;
      } else if (score == 2) {
        _passwordStrength = 'Sedang';
        _strengthColor    = const Color(0xFFFF8F00);
        _strengthValue    = 0.5;
      } else if (score == 3) {
        _passwordStrength = 'Kuat';
        _strengthColor    = const Color(0xFF66BB6A);
        _strengthValue    = 0.75;
      } else {
        _passwordStrength = 'Sangat Kuat';
        _strengthColor    = primaryGreen;
        _strengthValue    = 1.0;
      }
    });
  }

  Future<void> _goToStep2() async {
    if (!_formKey1.currentState!.validate()) return;
    await _storageService.saveRegisterDraft(
      nama:     _namaController.text.trim(),
      whatsapp: _whatsappController.text.trim(),
    );
    setState(() => _step = 2);
    _slideController.reset();
    _slideController.forward();
  }

  void _backToStep1() {
    setState(() => _step = 1);
    _slideController.reset();
    _slideController.forward();
  }

  Future<void> _handleRegister() async {
    if (!_formKey2.currentState!.validate()) return;
    if (!_agreeTerms) {
      NotificationHelper.showError(
          'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan');
      return;
    }
    setState(() => _isLoading = true);
    try {
      final response = await _authService.register(
        _namaController.text.trim(),
        _whatsappController.text.trim(),
        _emailController.text.trim(),
        _passwordController.text,
        _selectedRole,
      );
      final statusCode = response['statusCode'] as int?;
      if (statusCode == 409) {
        final msg = response['message']?.toString() ??
            'Email atau nomor WhatsApp sudah terdaftar';
        NotificationHelper.showError(msg);
        setState(() => _isLoading = false);
        return;
      }
      if ((response.containsKey('errors') || response.containsKey('message')) &&
          !response.containsKey('access_token')) {
        final msg = response['message']?.toString() ??
            'Registrasi gagal. Silakan coba lagi.';
        NotificationHelper.showError(msg);
        setState(() => _isLoading = false);
      } else if (response.containsKey('access_token')) {
        await _storageService.saveToken(response['access_token']);
        if (response.containsKey('user')) {
          await context.read<UserProvider>().setUser(
                Map<String, dynamic>.from(response['user'] as Map),
              );
        }
        await _storageService.clearRegisterDraft();
        if (mounted) {
          setState(() {
            _isLoading         = false;
          });
          NotificationHelper.showSuccess(
              'Pendaftaran berhasil! Silakan masuk dengan akun Anda.');
          Future.delayed(const Duration(seconds: 2), () {
            if (mounted) {
              Navigator.of(context).pushReplacement(
                  MaterialPageRoute(builder: (_) => const LoginScreen()));
            }
          });
        }
      } else {
        NotificationHelper.showError('Registrasi gagal. Silakan coba lagi.');
        setState(() => _isLoading = false);
      }
    } catch (e) {
      NotificationHelper.showError('Terjadi kesalahan: $e');
      setState(() => _isLoading = false);
    }
  }

  String? _validateNama(String? v) {
    final t = v?.trim() ?? '';
    if (t.isEmpty) return 'Nama lengkap harus diisi';
    if (!RegExp(r'^[A-Za-z ]+$').hasMatch(t)) return 'Nama hanya boleh berisi huruf';
    return null;
  }

  String? _validateWhatsapp(String? v) {
    final t = v?.trim() ?? '';
    if (t.isEmpty) return 'Nomor WhatsApp harus diisi';
    if (!RegExp(r'^08[0-9]{8,11}$').hasMatch(t))
      return 'Format tidak valid (contoh: 08xxxxxxxxxx)';
    return null;
  }

  String? _validateEmail(String? v) {
    final t = v?.trim() ?? '';
    if (t.isEmpty) return 'Email harus diisi';
    if (!RegExp(r'^[a-zA-Z0-9._%+-]+@gmail\.com$').hasMatch(t))
      return 'Email harus menggunakan @gmail.com';
    return null;
  }

  String? _validatePassword(String? v) {
    if (v == null || v.isEmpty) return 'Kata sandi harus diisi';
    if (v.length < 6) return 'Kata sandi minimal 6 karakter';
    return null;
  }

  String? _validateKonfirmasi(String? v) {
    if (v == null || v.isEmpty) return 'Konfirmasi kata sandi harus diisi';
    if (v != _passwordController.text) return 'Kata sandi tidak cocok';
    return null;
  }

  @override
  Widget build(BuildContext context) {
    // FIX: MediaQuery.sizeOf() lebih efisien daripada .of(context).size
    final size = MediaQuery.sizeOf(context);
    // FIX: dipakai untuk menambah ruang scroll saat keyboard muncul
    final keyboardHeight = MediaQuery.viewInsetsOf(context).bottom;
    // FIX: curveHeight dan posisi lengkungan sekarang berasal dari SATU nilai
    // yang sama (sebelumnya "80" di clipper dan "40" di posisi top terpisah,
    // rawan tidak sinkron kalau salah satu diubah).
    final double curveHeight = ResponsiveHelper.hp(context, 9.8);
    final double curveTop = size.height * 0.48 - (curveHeight / 2);

    // FIX: kontrol warna status bar (atas, area hijau -> ikon terang) dan
    // navigation bar sistem (bawah, area putih -> ikon gelap).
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
        resizeToAvoidBottomInset: false,
        body: Stack(
          children: [
            // ── Background hijau penuh
            Container(
              width: size.width,
              height: size.height,
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    Color(0xFF115210),
                    Color(0xFF1E7A1B),
                    Color(0xFF2A8A26),
                    Color(0xFF3CB53A),
                  ],
                  stops: [0.0, 0.3, 0.7, 1.0],
                ),
              ),
            ),

            // ── Lengkungan putih — kurva besar seperti login
            Positioned(
              top: curveTop,
              left: 0,
              right: 0,
              bottom: 0,
              child: ClipPath(
                clipper: _ConvexTopClipper(curveHeight: curveHeight),
                child: Container(color: Colors.white),
              ),
            ),

            // ── Dekorasi lingkaran transparan
            Positioned(
              top: -ResponsiveHelper.wp(context, 16),
              right: -ResponsiveHelper.wp(context, 16),
              child: Container(
                width: ResponsiveHelper.wp(context, 53.3),
                height: ResponsiveHelper.wp(context, 53.3),
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white.withOpacity(0.06),
                ),
              ),
            ),
            Positioned(
              top: ResponsiveHelper.hp(context, 6.2),
              left: -ResponsiveHelper.wp(context, 10.7),
              child: Container(
                width: ResponsiveHelper.wp(context, 34.7),
                height: ResponsiveHelper.wp(context, 34.7),
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white.withOpacity(0.04),
                ),
              ),
            ),

            // ── Konten utama
            SafeArea(
              child: Stack(
                children: [
                  // Tombol back
                  Positioned(
                    top: ResponsiveHelper.hp(context, 1.5),
                    left: ResponsiveHelper.wp(context, 4.3),
                    child: GestureDetector(
                      onTap: _step == 2
                          ? _backToStep1
                          : () => Navigator.pop(context),
                      child: Container(
                        width: ResponsiveHelper.wp(context, 10.7),
                        height: ResponsiveHelper.wp(context, 10.7),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          shape: BoxShape.circle,
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withOpacity(0.12),
                              blurRadius: 8,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        child: Icon(
                          Icons.arrow_back,
                          color: primaryGreen,
                          size: ResponsiveHelper.sp(context, 20),
                        ),
                      ),
                    ),
                  ),

                  // ── Logo icon.png
                  Positioned(
                    top: ResponsiveHelper.hp(context, 0.7),
                    left: 0, right: 0,
                    child: Center(
                      child: Image.asset(
                        'assets/icon/icon.png',
                        height: size.height * 0.13,
                        fit: BoxFit.contain,
                      ),
                    ),
                  ),

                  // ── kurir.png
                  Positioned(
                    top: size.height * 0.07,
                    left: 0, right: 0,
                    child: Center(
                      child: Image.asset(
                        'assets/icon/kurir.png',
                        height: size.height * 0.46,
                        fit: BoxFit.contain,
                      ),
                    ),
                  ),

                  // ── Card form
                  // FIX PENTING: sebelumnya card ini TIDAK bisa di-scroll
                  // ("fixed, tidak bisa di-scroll" — komentar asli). Ini
                  // berbahaya terutama di Step 2 (field lebih banyak): kalau
                  // layar pendek atau keyboard muncul, field bawah & tombol
                  // "Daftar Sekarang" bisa tidak terjangkau sama sekali.
                  // Sekarang Positioned diberi "bottom: 0" (bukan cuma auto-
                  // size dari atas) supaya punya tinggi yang jelas, lalu
                  // konten dibungkus SingleChildScrollView dengan padding
                  // bawah dinamis = tinggi keyboard saat muncul.
                  Positioned(
                    top: size.height * 0.30,
                    left: ResponsiveHelper.cardHorizontalMargin(context, phoneMarginPercent: 3.7),
                    right: ResponsiveHelper.cardHorizontalMargin(context, phoneMarginPercent: 3.7),
                    bottom: 0,
                    child: SlideTransition(
                      position: _slideAnimation,
                      child: FadeTransition(
                        opacity: _fadeAnim,
                        child: Container(
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(28),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withOpacity(0.15),
                                blurRadius: 24,
                                offset: const Offset(0, 8),
                              ),
                            ],
                          ),
                          child: SingleChildScrollView(
                            physics: const BouncingScrollPhysics(),
                            padding: EdgeInsets.fromLTRB(
                              ResponsiveHelper.wp(context, 5.9),
                              ResponsiveHelper.hp(context, 2.5),
                              ResponsiveHelper.wp(context, 5.9),
                              ResponsiveHelper.hp(context, 2.5) + keyboardHeight,
                            ),
                            child: _step == 1
                                ? _buildStep1()
                                : _buildStep2(),
                          ),
                        ),
                      ),
                    ),
                  ),   // ← tutup Positioned card
                ],     // ← tutup children Stack
              ),       // ← tutup Stack
            ),         // ← tutup SafeArea

            // ── Loading overlay
            if (_isLoading)
              Container(
                color: Colors.black.withOpacity(0.35),
                alignment: Alignment.center,
                child: Container(
                  margin: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 12.8)),
                  padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 8.5),
                      vertical: ResponsiveHelper.hp(context, 3.4)),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.15),
                        blurRadius: 24,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const CircularProgressIndicator(
                          color: primaryGreen, strokeWidth: 3),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                      Text('Memproses pendaftaran...',
                          style: TextStyle(
                              color: labelColor,
                              fontSize: ResponsiveHelper.sp(context, 14),
                              fontWeight: FontWeight.w600)),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                      Text('Mohon tunggu sebentar',
                          style: TextStyle(
                              color: subtitleColor,
                              fontSize: ResponsiveHelper.sp(context, 12))),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  // ── STEP 1
  Widget _buildStep1() {
    return Form(
      key: _formKey1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          _cardHeader(
            step: '1 / 2',
            title: 'Data',
            titleGreen: 'Pribadi',
            subtitle: 'Isi informasi dasar akun Trolia Anda.',
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.7)),

          // ── Dropdown: Daftar Sebagai
          _buildLabel('Daftar Sebagai'),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          _buildRoleDropdown(),

          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          _buildLabel(_selectedRole == 'mitra' ? 'Nama Mitra' : 'Nama Lengkap'),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          _buildTextField(
            controller: _namaController,
            hint: _selectedRole == 'mitra'
                ? 'Masukkan nama mitra Anda'
                : 'Masukkan nama lengkap Anda',
            icon: Icons.person_outline_rounded,
            inputFormatters: [
              FilteringTextInputFormatter.allow(RegExp(r'[a-zA-Z ]')),
            ],
            validator: _validateNama,
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          _buildLabel('Nomor WhatsApp'),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          _buildTextField(
            controller: _whatsappController,
            hint: '08xxxxxxxxxx',
            icon: Icons.smartphone_rounded,
            keyboardType: TextInputType.phone,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            validator: _validateWhatsapp,
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 2.2)),
          _buildPrimaryButton(label: 'Lanjut', onTap: _goToStep2),
          SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
          _loginLink(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          _copyright(),
        ],
      ),
    );
  }

  // ── STEP 2
  Widget _buildStep2() {
    return Form(
      key: _formKey2,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          _cardHeader(
            step: '2 / 2',
            title: 'Keamanan',
            titleGreen: 'Akun',
            subtitle: 'Buat email & kata sandi yang kuat.',
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.7)),

          _buildLabel('Email'),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          _buildTextField(
            controller: _emailController,
            hint: 'contoh@gmail.com',
            icon: Icons.alternate_email_rounded,
            keyboardType: TextInputType.emailAddress,
            validator: _validateEmail,
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          _buildLabel('Kata Sandi'),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          _buildTextField(
            controller: _passwordController,
            hint: 'Min. 6 karakter',
            icon: Icons.lock_outline_rounded,
            obscureText: !_showPassword,
            validator: _validatePassword,
            suffix: GestureDetector(
              onTap: () =>
                  setState(() => _showPassword = !_showPassword),
              child: Icon(
                _showPassword
                    ? Icons.visibility_rounded
                    : Icons.visibility_off_rounded,
                color: _showPassword
                    ? primaryGreen
                    : Colors.grey.shade400,
                size: ResponsiveHelper.sp(context, 19),
              ),
            ),
          ),

          if (_passwordStrength.isNotEmpty) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
            Row(
              children: [
                Text('Kekuatan: ',
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        color: Colors.grey.shade500)),
                Text(_passwordStrength,
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        fontWeight: FontWeight.w700,
                        color: _strengthColor)),
                SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                Expanded(
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(6),
                    child: LinearProgressIndicator(
                      value: _strengthValue,
                      backgroundColor: Colors.grey.shade100,
                      valueColor:
                          AlwaysStoppedAnimation(_strengthColor),
                      minHeight: 4,
                    ),
                  ),
                ),
              ],
            ),
          ],

          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          _buildLabel('Konfirmasi Kata Sandi'),
          SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
          _buildTextField(
            controller: _konfirmasiController,
            hint: 'Ulangi kata sandi Anda',
            icon: Icons.lock_outline_rounded,
            obscureText: !_showKonfirmasi,
            validator: _validateKonfirmasi,
            suffix: GestureDetector(
              onTap: () =>
                  setState(() => _showKonfirmasi = !_showKonfirmasi),
              child: Icon(
                _showKonfirmasi
                    ? Icons.visibility_rounded
                    : Icons.visibility_off_rounded,
                color: _showKonfirmasi
                    ? primaryGreen
                    : Colors.grey.shade400,
                size: ResponsiveHelper.sp(context, 19),
              ),
            ),
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          GestureDetector(
            onTap: () =>
                setState(() => _agreeTerms = !_agreeTerms),
            child: Container(
              padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 3.2),
                  vertical: ResponsiveHelper.hp(context, 1.1)),
              decoration: BoxDecoration(
                color: _agreeTerms
                    ? lightGreenBg
                    : const Color(0xFFF8F8F8),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: _agreeTerms
                      ? const Color(0xFFA5D6A7)
                      : Colors.grey.shade200,
                  width: 1,
                ),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  SizedBox(
                    width: ResponsiveHelper.wp(context, 5.3),
                    height: ResponsiveHelper.wp(context, 5.3),
                    child: Checkbox(
                      value: _agreeTerms,
                      activeColor: primaryGreen,
                      materialTapTargetSize:
                          MaterialTapTargetSize.shrinkWrap,
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(5)),
                      side: BorderSide(
                        color: _agreeTerms
                            ? primaryGreen
                            : Colors.grey.shade400,
                        width: 1.5,
                      ),
                      onChanged: (val) => setState(
                          () => _agreeTerms = val ?? false),
                    ),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Expanded(
                    child: RichText(
                      text: TextSpan(
                        style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11),
                            color: Colors.grey.shade700,
                            height: 1.4),
                        children: [
                          const TextSpan(
                              text: 'Saya setuju dengan '),
                          TextSpan(
                            text: 'Kebijakan Privasi',
                            style: const TextStyle(
                              color: primaryGreen,
                              fontWeight: FontWeight.w700,
                              decoration: TextDecoration.underline,
                              decorationColor: primaryGreen,
                            ),
                            recognizer: TapGestureRecognizer()
                              ..onTap = () => Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                      builder: (_) => const PrivacyPolicyScreen())),
                          ),
                          const TextSpan(text: ' dan '),
                          TextSpan(
                            text: 'Syarat & Ketentuan',
                            style: const TextStyle(
                              color: primaryGreen,
                              fontWeight: FontWeight.w700,
                              decoration: TextDecoration.underline,
                              decorationColor: primaryGreen,
                            ),
                            recognizer: TapGestureRecognizer()
                              ..onTap = () => Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                      builder: (_) => const TermsConditionsScreen())),
                          ),
                          const TextSpan(
                              text: ' yang berlaku di Trolia.'),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
          _buildPrimaryButton(
            label: 'Daftar Sekarang',
            onTap: _isLoading ? null : _handleRegister,
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
          _loginLink(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          _copyright(),
        ],
      ),
    );
  }

  // ── Shared widgets

  Widget _cardHeader({
    required String step,
    required String title,
    required String titleGreen,
    required String subtitle,
  }) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Kiri: judul + subtitle
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              RichText(
                text: TextSpan(
                  style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 20),
                      fontWeight: FontWeight.w800,
                      color: labelColor,
                      letterSpacing: -0.3),
                  children: [
                    TextSpan(text: '$title '),
                    TextSpan(
                      text: titleGreen,
                      style: const TextStyle(color: primaryGreen),
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
              Text(subtitle,
                  style: TextStyle(
                      color: subtitleColor,
                      fontSize: ResponsiveHelper.sp(context, 12),
                      height: 1.4)),
            ],
          ),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
        // Kanan: badge "Langkah X/2"
        Container(
          padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 2.7),
              vertical: ResponsiveHelper.hp(context, 0.5)),
          decoration: BoxDecoration(
            color: lightGreenBg,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: const Color(0xFFA5D6A7), width: 1),
          ),
          child: Text(
            'Langkah $step',
            style: TextStyle(
                color: primaryGreen,
                fontSize: ResponsiveHelper.sp(context, 11),
                fontWeight: FontWeight.w700),
          ),
        ),
      ],
    );
  }

  Widget _buildLabel(String label) {
    return Text(
      label,
      style: TextStyle(
          fontSize: ResponsiveHelper.sp(context, 12.5),
          fontWeight: FontWeight.w700,
          color: labelColor,
          letterSpacing: 0.1),
    );
  }

  // ── Dropdown Daftar Sebagai
  Widget _buildRoleDropdown() {
    return Container(
      decoration: BoxDecoration(
        color: inputFill,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200, width: 1),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: _selectedRole,
          isExpanded: true,
          borderRadius: BorderRadius.circular(12),
          padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 3.7)),
          icon: const Icon(Icons.keyboard_arrow_down_rounded,
              color: primaryGreen),
          style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 13.5),
              color: labelColor,
              fontWeight: FontWeight.w500),
          items: [
            DropdownMenuItem(
              value: 'pelanggan',
              child: Row(
                children: [
                  Icon(Icons.person_rounded, color: primaryGreen,
                      size: ResponsiveHelper.sp(context, 19)),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  const Text('Pelanggan'),
                ],
              ),
            ),
            DropdownMenuItem(
              value: 'mitra',
              child: Row(
                children: [
                  Icon(Icons.store_rounded, color: primaryGreen,
                      size: ResponsiveHelper.sp(context, 19)),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  const Text('Mitra'),
                ],
              ),
            ),
          ],
          onChanged: (val) {
            if (val != null) setState(() => _selectedRole = val);
          },
        ),
      ),
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String hint,
    required IconData icon,
    TextInputType? keyboardType,
    List<TextInputFormatter>? inputFormatters,
    bool obscureText = false,
    String? Function(String?)? validator,
    Widget? suffix,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      inputFormatters: inputFormatters,
      obscureText: obscureText,
      style: TextStyle(
          fontSize: ResponsiveHelper.sp(context, 13.5),
          color: labelColor,
          fontWeight: FontWeight.w500),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: TextStyle(
            color: Colors.grey.shade400,
            fontSize: ResponsiveHelper.sp(context, 12.5),
            fontWeight: FontWeight.w400),
        prefixIcon: Padding(
          padding: EdgeInsets.only(
              left: ResponsiveHelper.wp(context, 3.7),
              right: ResponsiveHelper.wp(context, 2.7)),
          child: Icon(icon, color: primaryGreen,
              size: ResponsiveHelper.sp(context, 19)),
        ),
        prefixIconConstraints:
            const BoxConstraints(minWidth: 0, minHeight: 0),
        suffixIcon: suffix != null
            ? Padding(
                padding: EdgeInsets.only(
                    right: ResponsiveHelper.wp(context, 3.7)),
                child: suffix,
              )
            : null,
        suffixIconConstraints:
            const BoxConstraints(minWidth: 0, minHeight: 0),
        filled: true,
        fillColor: inputFill,
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide:
              const BorderSide(color: primaryGreen, width: 1.8),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide:
              BorderSide(color: Colors.grey.shade200, width: 1),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(
              color: Color(0xFFE53935), width: 1.2),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(
              color: Color(0xFFE53935), width: 1.8),
        ),
        errorStyle: TextStyle(
            color: const Color(0xFFE53935),
            fontSize: ResponsiveHelper.sp(context, 11),
            height: 1.2),
        contentPadding: EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 3.7),
            vertical: ResponsiveHelper.hp(context, 1.5)),
        isDense: true,
      ),
      validator: validator,
    );
  }

  Widget _buildPrimaryButton({
    required String label,
    VoidCallback? onTap,
  }) {
    return SizedBox(
      width: double.infinity,
      height: ResponsiveHelper.hp(context, 5.9),
      child: ElevatedButton(
        onPressed: onTap,
        style: ElevatedButton.styleFrom(
          backgroundColor: primaryGreen,
          disabledBackgroundColor: Colors.grey.shade200,
          shadowColor: primaryGreen.withOpacity(0.3),
          elevation: 3,
          shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12)),
        ),
        child: _isLoading && _step == 2
            ? SizedBox(
                height: ResponsiveHelper.sp(context, 22),
                width: ResponsiveHelper.sp(context, 22),
                child: const CircularProgressIndicator(
                  strokeWidth: 2.5,
                  valueColor: AlwaysStoppedAnimation(Colors.white),
                ),
              )
            : Text(
                label,
                style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 17),
                    fontWeight: FontWeight.w700,
                    color: Colors.white,
                    letterSpacing: 0.3),
              ),
      ),
    );
  }

  Widget _loginLink() {
    return Center(
      child: RichText(
        text: TextSpan(
          style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 11),
              color: subtitleColor),
          children: [
            const TextSpan(text: 'Sudah punya akun? '),
            TextSpan(
              text: 'Masuk sekarang',
              style: const TextStyle(
                  color: primaryGreen, fontWeight: FontWeight.w700),
              recognizer: TapGestureRecognizer()
                ..onTap = () => Navigator.of(context).pop(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _copyright() {
    return Center(
      child: Text(
        '© ${DateTime.now().year} Trolia. All Rights Reserved.',
        style: TextStyle(
          fontSize: ResponsiveHelper.sp(context, 10.5),
          color: Colors.grey.shade400,
          letterSpacing: 0.2,
        ),
      ),
    );
  }
}

// ── Clipper: kurva busur setengah lingkaran cembung ke atas
//    Menggunakan arcTo sehingga garis pembatas berbentuk
//    lengkungan setengah lingkaran yang halus — persis seperti referensi foto 2
// Clipper identik dengan _CurvedTopClipper di login_screen.dart
// FIX: curveHeight sekarang parameter (bukan konstanta hardcoded terpisah
// dari posisi lengkungan di build()), supaya keduanya selalu sinkron.
class _ConvexTopClipper extends CustomClipper<Path> {
  final double curveHeight;
  const _ConvexTopClipper({required this.curveHeight});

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
  bool shouldReclip(covariant _ConvexTopClipper oldClipper) =>
      oldClipper.curveHeight != curveHeight;
}

extension StringExtension on String {
  String capitalize() =>
      '${this[0].toUpperCase()}${substring(1)}';
}