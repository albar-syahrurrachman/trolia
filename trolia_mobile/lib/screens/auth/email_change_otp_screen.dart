import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../providers/user_provider.dart';
import '../../services/auth_service.dart';
import '../../services/profile_service.dart';
import '../../services/storage_service.dart';

class EmailChangeOtpScreen extends StatefulWidget {
  final String email;
  final String password;
  final String token;

  const EmailChangeOtpScreen({
    Key? key,
    required this.email,
    required this.password,
    required this.token,
  }) : super(key: key);

  @override
  State<EmailChangeOtpScreen> createState() => _EmailChangeOtpScreenState();
}

class _EmailChangeOtpScreenState extends State<EmailChangeOtpScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);

  final ProfileService _profileService = ProfileService();
  final List<TextEditingController> _otpControllers = List.generate(
    6,
    (_) => TextEditingController(),
  );
  final List<FocusNode> _focusNodes = List.generate(6, (_) => FocusNode());

  bool _isLoading = false;
  bool _isResending = false;
  int _secondsLeft = 300;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _startTimer();
  }

  @override
  void dispose() {
    _timer?.cancel();
    for (final controller in _otpControllers) {
      controller.dispose();
    }
    for (final focusNode in _focusNodes) {
      focusNode.dispose();
    }
    super.dispose();
  }

  void _startTimer() {
    _timer?.cancel();
    setState(() => _secondsLeft = 300);
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_secondsLeft == 0) {
        timer.cancel();
      } else if (mounted) {
        setState(() => _secondsLeft--);
      }
    });
  }

  String get _timerText {
    final minutes = (_secondsLeft ~/ 60).toString().padLeft(2, '0');
    final seconds = (_secondsLeft % 60).toString().padLeft(2, '0');
    return '$minutes:$seconds';
  }

  String get _otpValue =>
      _otpControllers.map((controller) => controller.text).join();

  Future<void> _confirmOtp() async {
    if (_otpValue.length < 6) {
      NotificationHelper.showError('Masukkan 6 digit kode OTP');
      return;
    }
    if (_secondsLeft == 0) {
      NotificationHelper.showError('Kode OTP sudah kadaluarsa. Kirim ulang.');
      return;
    }

    setState(() => _isLoading = true);
    try {
      final result = await _profileService.confirmEmailChange(
        widget.token,
        widget.email,
        _otpValue,
      );

      if (!mounted) return;

      if (result['statusCode'] == 200) {
        if (result['data'] is Map) {
          await context.read<UserProvider>().setUser(
            Map<String, dynamic>.from(result['data'] as Map),
          );
        }

        var sessionRefreshed = false;
        String? sessionRefreshError;
        try {
          final loginResult = await AuthService().login(
            widget.email,
            widget.password,
          );
          if (!mounted) return;
          final refreshedToken = loginResult['access_token'];
          final refreshedUser = loginResult['user'];
          if (loginResult['statusCode'] == 200 &&
              refreshedToken is String &&
              refreshedUser is Map) {
            await StorageService().saveToken(refreshedToken);
            final user = Map<String, dynamic>.from(refreshedUser);
            if (loginResult['roles'] is List) {
              user['roles'] = (loginResult['roles'] as List)
                  .map((role) => {'name': role.toString()})
                  .toList();
            }
            await context.read<UserProvider>().setUser(user);
            sessionRefreshed = true;
          } else {
            sessionRefreshError =
                loginResult['message']?.toString() ??
                loginResult['error']?.toString();
          }
        } catch (error) {
          sessionRefreshError = error.toString();
        }
        if (!mounted) return;

        if (sessionRefreshed) {
          NotificationHelper.showSuccess(
            result['message']?.toString() ?? 'Email berhasil diperbarui',
          );
        } else {
          NotificationHelper.showError(
            'Email berhasil diperbarui, tetapi sesi belum dapat diperbarui. '
            '${sessionRefreshError ?? 'Silakan masuk kembali.'}',
          );
        }
        Navigator.pop(context);
      } else {
        setState(() => _isLoading = false);
        NotificationHelper.showError(
          result['message']?.toString() ?? 'Gagal mengonfirmasi OTP',
        );
      }
    } catch (_) {
      if (!mounted) return;
      setState(() => _isLoading = false);
      NotificationHelper.showError('Gagal mengonfirmasi OTP');
    }
  }

  Future<void> _resendOtp() async {
    setState(() => _isResending = true);
    try {
      final result = await _profileService.requestEmailChange(
        widget.token,
        widget.email,
        widget.password,
      );

      if (!mounted) return;

      if (result['statusCode'] == 200) {
        for (final controller in _otpControllers) {
          controller.clear();
        }
        _focusNodes.first.requestFocus();
        _startTimer();
      } else {
        NotificationHelper.showError(
          result['message']?.toString() ?? 'Gagal mengirim ulang kode OTP',
        );
      }
    } catch (_) {
      if (mounted) {
        NotificationHelper.showError('Gagal mengirim ulang kode OTP');
      }
    } finally {
      if (mounted) setState(() => _isResending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: primaryGreen,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
        title: const Text(
          'Konfirmasi Email',
          style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold),
        ),
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 3.0),
          ResponsiveHelper.wp(context, 5.3),
          ResponsiveHelper.hp(context, 3.0) +
              ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.0)),
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.mark_email_unread_outlined,
                  size: 40,
                  color: primaryGreen,
                ),
              ),
            ),
            const SizedBox(height: 16),
            Center(
              child: Text(
                'Konfirmasi Kode OTP',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 20),
                  fontWeight: FontWeight.w900,
                  color: Colors.black87,
                ),
              ),
            ),
            const SizedBox(height: 8),
            Center(
              child: Text(
                'Masukkan 6 digit kode OTP yang dikirim ke\n${widget.email}',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.grey,
                  fontSize: ResponsiveHelper.sp(context, 12),
                  height: 1.4,
                ),
              ),
            ),
            const SizedBox(height: 20),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: List.generate(6, _buildOtpBox),
            ),
            if (_secondsLeft > 0) ...[
              const SizedBox(height: 14),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(vertical: 10),
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.06),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Center(
                  child: Text(
                    'Kode berlaku selama $_timerText',
                    style: const TextStyle(fontSize: 12, color: Colors.grey),
                  ),
                ),
              ),
            ],
            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _isLoading ? null : _confirmOtp,
                style: ElevatedButton.styleFrom(
                  backgroundColor: primaryGreen,
                  disabledBackgroundColor: Colors.grey.shade300,
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                child: _isLoading
                    ? const SizedBox(
                        height: 20,
                        width: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor: AlwaysStoppedAnimation(Colors.white),
                        ),
                      )
                    : const Text(
                        'Konfirmasi Email',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
              ),
            ),
            const SizedBox(height: 12),
            Center(
              child: Text(
                'Belum menerima kode?',
                style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey.shade600,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton(
                onPressed: _secondsLeft == 0 && !_isResending
                    ? _resendOtp
                    : null,
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 10),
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
                          valueColor: AlwaysStoppedAnimation(primaryGreen),
                        ),
                      )
                    : Text(
                        _secondsLeft == 0
                            ? 'Kirim ulang kode OTP'
                            : 'Kirim ulang kode OTP ($_timerText)',
                        style: TextStyle(
                          color: _secondsLeft == 0 ? primaryGreen : Colors.grey,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
              ),
            ),
          ],
        ),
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
        autocorrect: false,
        enableSuggestions: false,
        autofillHints: null,
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        style: const TextStyle(
          fontSize: 20,
          fontWeight: FontWeight.bold,
          color: Colors.black87,
        ),
        decoration: InputDecoration(
          counterText: '',
          filled: true,
          fillColor: Colors.white,
          contentPadding: EdgeInsets.zero,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          focusedBorder: const OutlineInputBorder(
            borderRadius: BorderRadius.all(Radius.circular(12)),
            borderSide: BorderSide(color: primaryGreen, width: 2),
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
