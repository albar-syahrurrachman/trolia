import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../services/profile_service.dart';
import '../../services/storage_service.dart';

class GantiKataSandiPage extends StatefulWidget {
  const GantiKataSandiPage({Key? key}) : super(key: key);

  @override
  State<GantiKataSandiPage> createState() => _GantiKataSandiPageState();
}

class _GantiKataSandiPageState extends State<GantiKataSandiPage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final _formKey = GlobalKey<FormState>();
  final _oldPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  bool _obscureOld = true;
  bool _obscureNew = true;
  bool _obscureConfirm = true;
  bool _isSubmitting = false;

  final ProfileService _profileService = ProfileService();
  final StorageService _storageService = StorageService();

  @override
  void dispose() {
    _oldPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSubmitting = true);

    try {
      final token = await _storageService.getToken();
      if (token == null) {
        if (!mounted) return;
        NotificationHelper.showError('Sesi habis, silakan login ulang');
        return;
      }

      final result = await _profileService.changePassword(
        token,
        oldPassword: _oldPasswordController.text,
        newPassword: _newPasswordController.text,
      );

      if (!mounted) return;

      if (result['statusCode'] == 200) {
        final message = result['message'] ?? 'Kata sandi berhasil diubah';
        NotificationHelper.showSuccess(message);
        Navigator.pop(context);
      } else if (result['statusCode'] == 422) {
        String message = result['message'] ?? 'Validasi gagal';
        if (result['errors'] != null && result['errors'] is Map) {
          final errors = result['errors'] as Map;
          if (errors.isNotEmpty) {
            final firstErrorKey = errors.keys.first;
            final errorList = errors[firstErrorKey];
            if (errorList is List && errorList.isNotEmpty) {
              message = errorList.first.toString();
            }
          }
        }
        NotificationHelper.showError(message);
      } else {
        final message = result['message'] ?? 'Gagal mengubah kata sandi, coba lagi';
        NotificationHelper.showError(message);
      }
    } catch (e) {
      if (!mounted) return;
      NotificationHelper.showError('Gagal mengubah kata sandi, coba lagi');
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah Android) sekarang menyesuaikan
    // warna background halaman ini (kBgGrey), bukan abu-abu default OS —
    // konsisten dengan pola di halaman-halaman lain.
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
            'Ubah Kata Sandi',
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
                // Safe-area bawah supaya tombol Simpan tidak mepet ke
                // gesture-nav bar.
                ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
              ),
              child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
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
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Ubah Kata Sandi',
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 15), fontWeight: FontWeight.w700),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                    Text(
                      'Gunakan kata sandi yang kuat dan belum pernah dipakai sebelumnya',
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade500),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                    _buildPasswordField(
                      controller: _oldPasswordController,
                      label: 'Kata Sandi Lama',
                      obscure: _obscureOld,
                      onToggle: () => setState(() => _obscureOld = !_obscureOld),
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'Kata sandi lama wajib diisi';
                        }
                        return null;
                      },
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    _buildPasswordField(
                      controller: _newPasswordController,
                      label: 'Kata Sandi Baru',
                      obscure: _obscureNew,
                      onToggle: () => setState(() => _obscureNew = !_obscureNew),
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'Kata sandi baru wajib diisi';
                        }
                        if (value.length < 8) {
                          return 'Minimal 8 karakter';
                        }
                        if (value == _oldPasswordController.text) {
                          return 'Kata sandi baru tidak boleh sama dengan yang lama';
                        }
                        return null;
                      },
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    _buildPasswordField(
                      controller: _confirmPasswordController,
                      label: 'Konfirmasi Kata Sandi Baru',
                      obscure: _obscureConfirm,
                      onToggle: () =>
                          setState(() => _obscureConfirm = !_obscureConfirm),
                      validator: (value) {
                        if (value == null || value.isEmpty) {
                          return 'Konfirmasi kata sandi wajib diisi';
                        }
                        if (value != _newPasswordController.text) {
                          return 'Konfirmasi tidak sesuai dengan kata sandi baru';
                        }
                        return null;
                      },
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              SizedBox(
                width: double.infinity,
                height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
                child: ElevatedButton(
                  onPressed: _isSubmitting ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryGreen,
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12)),
                    elevation: 0,
                  ),
                  child: _isSubmitting
                      ? SizedBox(
                          width: ResponsiveHelper.wp(context, 5.9).clamp(16.0, 30.0),
              height: ResponsiveHelper.wp(context, 5.9).clamp(16.0, 30.0),
                          child: CircularProgressIndicator(
                            color: Colors.white,
                            strokeWidth: 2.4,
                          ),
                        )
                      : Text(
                          'Simpan Perubahan',
                          style: TextStyle(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 14),
                              fontWeight: FontWeight.w700),
                        ),
                ),
              ),
            ],
          ),
        ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildPasswordField({
    required TextEditingController controller,
    required String label,
    required bool obscure,
    required VoidCallback onToggle,
    required String? Function(String?) validator,
  }) {
    return TextFormField(
      controller: controller,
      obscureText: obscure,
      validator: validator,
      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600),
        prefixIcon: Icon(Icons.lock_outline_rounded,
            color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
        suffixIcon: IconButton(
          icon: Icon(
            obscure ? Icons.visibility_off_rounded : Icons.visibility_rounded,
            color: Colors.grey.shade400,
            size: ResponsiveHelper.sp(context, 20),
          ),
          onPressed: onToggle,
        ),
        contentPadding:
            EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7), vertical: ResponsiveHelper.hp(context, 1.7)),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: Colors.grey.shade300),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: Colors.grey.shade300),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: primaryGreen, width: 1.5),
        ),
      ),
    );
  }
}