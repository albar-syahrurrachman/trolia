import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'package:intl/intl.dart';
import 'package:image_picker/image_picker.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:path/path.dart' as path;
import 'dart:io';
import '../../services/profile_service.dart';
import '../../services/storage_service.dart';
import '../../providers/user_provider.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/deep_link_helper.dart';
import '../../utils/phone_formatter.dart';
import '../../utils/verification_status.dart';
import '../auth/email_change_otp_screen.dart';
import '../auth/login_screen.dart';
import 'profile_photo_crop_screen.dart';

class ProfileDetailScreen extends StatefulWidget {
  const ProfileDetailScreen({Key? key}) : super(key: key);

  @override
  State<ProfileDetailScreen> createState() => _ProfileDetailScreenState();
}

class _ProfileDetailScreenState extends State<ProfileDetailScreen> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final ProfileService _profileService = ProfileService();
  final StorageService _storageService = StorageService();
  late final Stream<Uri> _deepLinkStream;

  Map? _profileData;
  bool _isLoading = true;
  int _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
  String? _error;
  bool _isVerifyingEmail = false;
  bool _isProcessingPhoto = false;

  // Mitra fields
  late TextEditingController _namaTokoCtrl;
  late TextEditingController _lokasiMitraCtrl;
  File? _fotoKtpFile;
  File? _fotoTokoFile;

  // ── overlay state
  bool _showInfoProfilPanel = false;
  bool _showEmailPanel = false;

  // ── form controllers
  late TextEditingController _nameCtrl;
  late TextEditingController _emailCtrl;
  late TextEditingController _emailChangePasswordCtrl;
  DateTime? _selectedDate;
  String? _selectedGender;
  String? _selectedStatus;

  @override
  void initState() {
    super.initState();
    _nameCtrl = TextEditingController();
    _namaTokoCtrl = TextEditingController();
    _lokasiMitraCtrl = TextEditingController();
    _emailCtrl = TextEditingController();
    _emailChangePasswordCtrl = TextEditingController();
    _loadProfile();
    _setupDeepLinkListener();
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _namaTokoCtrl.dispose();
    _lokasiMitraCtrl.dispose();
    _emailCtrl.dispose();
    _emailChangePasswordCtrl.dispose();
    super.dispose();
  }

  void _setupDeepLinkListener() {
    _deepLinkStream = DeepLinkHelper.deepLinkStream;
    _deepLinkStream.listen((Uri uri) {
      if (mounted &&
          uri.scheme == 'trolia' &&
          (uri.host == 'email-verified' ||
              uri.path.contains('email-verified'))) {
        _loadProfile();
        NotificationHelper.showSuccess('Email berhasil diverifikasi!');
      }
    });
  }

  Future<void> _loadProfile() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final token = await _storageService.getToken();
      if (token == null) {
        if (!mounted) return;
        setState(() {
          _error = 'Token tidak ditemukan.';
          _isLoading = false;
        });
        return;
      }
      final result = await _profileService.getProfile(token);
      if (result['statusCode'] == 200 && result['data'] != null) {
        if (!mounted) return;
        final profile = Map<String, dynamic>.from(result['data'] as Map);
        await context.read<UserProvider>().setUser(profile, merge: false);
        if (!mounted) return;
        setState(() {
          _profileData = profile;
          _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
          _isLoading = false;
        });
      } else {
        if (!mounted) return;
        setState(() {
          _error = result['message'] ?? 'Gagal memuat profil.';
          _isLoading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _isLoading = false;
      });
    }
  }

  String _getInitials(String name) {
    if (name.isEmpty) return 'U';
    return name.split(' ').map((e) => e[0]).take(2).join('').toUpperCase();
  }

  String _capitalizeFirst(String text) {
    if (text.isEmpty) return text;
    return text[0].toUpperCase() + text.substring(1);
  }

  // ── buka panel Info Profil
  void _showEditInfoProfil() {
    _nameCtrl.text = _profileData?['name'] ?? '';
    _namaTokoCtrl.text = _profileData?['nama_toko'] ?? '';
    _lokasiMitraCtrl.text = _profileData?['lokasi_mitra'] ?? '';
    _selectedDate = _parseTanggalLahir(
      (_profileData?['tanggal_lahir_raw'] ?? _profileData?['tanggal_lahir'])
          ?.toString(),
    );
    _selectedGender = _profileData?['jenis_kelamin'];
    _selectedStatus = _profileData?['status_pernikahan'];
    setState(() {
      _showInfoProfilPanel = true;
      _showEmailPanel = false;
    });
  }

  Future<void> _pickImageForKtp() async {
    try {
      final XFile? image = await ImagePicker().pickImage(
        source: ImageSource.gallery,
      );
      if (image != null) setState(() => _fotoKtpFile = File(image.path));
    } catch (e) {
      if (mounted) NotificationHelper.showError('Gagal mengambil foto KTP: $e');
    }
  }

  Future<void> _pickImageForToko() async {
    try {
      final XFile? image = await ImagePicker().pickImage(
        source: ImageSource.gallery,
      );
      if (image != null) setState(() => _fotoTokoFile = File(image.path));
    } catch (e) {
      if (mounted)
        NotificationHelper.showError('Gagal mengambil foto toko: $e');
    }
  }

  // ── buka panel Email
  void _showEditEmail() {
    _emailCtrl.clear();
    _emailChangePasswordCtrl.clear();
    setState(() {
      _showEmailPanel = true;
      _showInfoProfilPanel = false;
    });
  }

  // ── tutup semua panel
  void _closePanel() {
    FocusScope.of(context).unfocus();
    _emailChangePasswordCtrl.clear();
    setState(() {
      _showInfoProfilPanel = false;
      _showEmailPanel = false;
    });
  }

  Future<void> _pickAndUploadPhoto() async {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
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
                Icons.camera_alt_rounded,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            Text(
              'Pilih Foto Profil',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w800,
              ),
            ),
          ],
        ),
        content: Text(
          'Ambil foto dari galeri atau kamera?',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 13),
            color: Colors.grey.shade600,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(ctx);
              _uploadPhotoFromSource(ImageSource.gallery);
            },
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.3),
                vertical: ResponsiveHelper.hp(context, 1.2),
              ),
            ),
            child: Text(
              'Galeri',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.pop(ctx);
              _uploadPhotoFromSource(ImageSource.camera);
            },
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
              'Kamera',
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
  }

  Future<void> _uploadPhotoFromSource(ImageSource source) async {
    final picker = ImagePicker();
    final XFile? pickedFile;
    try {
      pickedFile = await picker.pickImage(
        source: source,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 85,
      );
    } catch (e) {
      if (mounted) NotificationHelper.showError('Gagal mengambil foto: $e');
      return;
    }

    if (pickedFile == null) return;
    if (!mounted) return;

    final imageFile = File(pickedFile.path);
    try {
      if (!imageFile.existsSync()) {
        NotificationHelper.showError('File foto tidak ditemukan di perangkat.');
        return;
      }
    } catch (_) {
      NotificationHelper.showError('File foto tidak dapat diakses.');
      return;
    }

    setState(() => _isProcessingPhoto = true);
    try {
      final imageBytes = await imageFile.readAsBytes();
      if (!mounted) return;
      final croppedFile = await Navigator.of(context).push<File>(
        MaterialPageRoute(
          builder: (_) => ProfilePhotoCropScreen(
            imageBytes: imageBytes,
            fileExtension: path.extension(imageFile.path),
          ),
        ),
      );
      if (croppedFile == null || !mounted) return;
      await _uploadPhoto(croppedFile);
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Gagal memproses foto profil: $e');
      }
    } finally {
      if (mounted) setState(() => _isProcessingPhoto = false);
    }
  }

  Future<void> _uploadPhoto(File imageFile) async {
    try {
      final token = await _storageService.getToken();
      if (token == null) {
        if (mounted) NotificationHelper.showError('Token tidak ditemukan');
        return;
      }
      final result = await _profileService.uploadFotoProfil(token, imageFile);
      if (!mounted) return;
      if (result['statusCode'] == 200) {
        if (result['data'] != null) {
          final userData = Map<String, dynamic>.from(result['data'] as Map);
          await context.read<UserProvider>().setUser(userData);
          if (!mounted) return;
          final photoUrl = userData['photo_url']?.toString();
          PaintingBinding.instance.imageCache.clear();
          PaintingBinding.instance.imageCache.clearLiveImages();
          if (photoUrl != null && photoUrl.isNotEmpty) {
            await CachedNetworkImage.evictFromCache(photoUrl);
          }
        }
        if (!mounted) return;
        setState(() {
          if (result['data'] != null) {
            _profileData = result['data'] as Map;
            _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
          }
        });
        NotificationHelper.showSuccess('Foto profil berhasil diperbarui');
      } else {
        NotificationHelper.showError(
          result['message'] ?? 'Gagal mengunggah foto profil',
        );
      }
    } catch (e) {
      if (mounted) NotificationHelper.showError('Terjadi kesalahan: $e');
    }
  }

  Future<void> _sendEmailVerification() async {
    setState(() => _isVerifyingEmail = true);
    try {
      final token = await _storageService.getToken();
      if (token == null) {
        if (mounted) {
          NotificationHelper.showError(
            'Sesi login tidak ditemukan. Silakan login kembali.',
          );
          setState(() => _isVerifyingEmail = false);
        }
        return;
      }
      final result = await _profileService.sendEmailVerificationNotification(
        token,
      );
      if (mounted) {
        if (result['statusCode'] == 200 && result['success'] == true) {
          NotificationHelper.showSuccess(
            'Link verifikasi telah dikirim ke email kamu',
          );
        } else {
          NotificationHelper.showError(
            result['message']?.toString() ??
                'Gagal mengirim email verifikasi (HTTP ${result['statusCode'] ?? 'tidak diketahui'}).',
          );
        }
        setState(() => _isVerifyingEmail = false);
      }
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Gagal mengirim email verifikasi: $e');
        setState(() => _isVerifyingEmail = false);
      }
    }
  }

  String _formatTanggalLahir(String? s) {
    if (s == null || s.isEmpty) return '-';
    final date = _parseTanggalLahir(s);
    if (date == null) return '-';
    return DateFormat('dd MMMM yyyy', 'id_ID').format(date);
  }

  DateTime? _parseTanggalLahir(String? value) {
    if (value == null) return null;
    final match = RegExp(
      r'^(\d{4})-(\d{2})-(\d{2})(?:$|[T ])',
    ).firstMatch(value.trim());
    if (match == null) return null;

    final year = int.parse(match.group(1)!);
    final month = int.parse(match.group(2)!);
    final day = int.parse(match.group(3)!);
    final date = DateTime(year, month, day);
    if (date.year != year || date.month != month || date.day != day) {
      return null;
    }
    return date;
  }

  Future<void> _saveInfoProfil() async {
    _closePanel();
    setState(() => _isLoading = true);
    try {
      final token = await _storageService.getToken();
      if (token == null) return;
      final result = await _profileService.updateProfile(
        token,
        name: _nameCtrl.text.trim().isNotEmpty ? _nameCtrl.text.trim() : null,
        tanggalLahir: _selectedDate != null
            ? '${_selectedDate!.year}-${_selectedDate!.month.toString().padLeft(2, '0')}-${_selectedDate!.day.toString().padLeft(2, '0')}'
            : null,
        jenisKelamin: _selectedGender,
        statusPernikahan: _selectedStatus,
        namaToko: _namaTokoCtrl.text.trim().isNotEmpty
            ? _namaTokoCtrl.text.trim()
            : null,
        lokasiMitra: _lokasiMitraCtrl.text.trim().isNotEmpty
            ? _lokasiMitraCtrl.text.trim()
            : null,
        fotoKtp: _fotoKtpFile,
        fotoToko: _fotoTokoFile,
      );
      if (result['statusCode'] == 200) {
        await context.read<UserProvider>().setUser(
          Map<String, dynamic>.from(result['data'] as Map),
        );
        setState(() {
          _profileData = result['data'] as Map;
          _isLoading = false;
        });
        if (mounted)
          NotificationHelper.showSuccess('Profil berhasil diperbarui');
      } else {
        setState(() => _isLoading = false);
        if (mounted)
          NotificationHelper.showError(
            result['message'] ?? 'Gagal menyimpan profil',
          );
      }
    } catch (e) {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _saveEmail() async {
    final email = _emailCtrl.text.trim();
    final password = _emailChangePasswordCtrl.text;
    if (email.isEmpty) {
      NotificationHelper.showError('Email wajib diisi');
      return;
    }
    if (password.isEmpty) {
      NotificationHelper.showError('Password wajib diisi');
      return;
    }
    setState(() => _isLoading = true);
    try {
      final token = await _storageService.getToken();
      if (token == null) {
        setState(() => _isLoading = false);
        NotificationHelper.showError('Token tidak ditemukan');
        return;
      }
      final result = await _profileService.requestEmailChange(
        token,
        email,
        password,
      );
      if (result['statusCode'] == 200) {
        _closePanel();
        setState(() => _isLoading = false);
        if (!mounted) return;
        await Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => EmailChangeOtpScreen(
              email: email,
              password: password,
              token: token,
            ),
          ),
        );
      } else {
        setState(() => _isLoading = false);
        if (mounted)
          NotificationHelper.showError(
            result['message'] ?? 'Gagal mengubah email',
          );
      }
    } catch (e) {
      setState(() => _isLoading = false);
    }
  }

  RoundedRectangleBorder get _phoneDialogShape =>
      RoundedRectangleBorder(borderRadius: BorderRadius.circular(20));

  ButtonStyle get _phoneDialogPrimaryButtonStyle => ElevatedButton.styleFrom(
    backgroundColor: primaryGreen,
    foregroundColor: Colors.white,
    elevation: 0,
    padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 13),
    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
    textStyle: const TextStyle(fontWeight: FontWeight.bold),
  );

  InputDecoration _phoneDialogInputDecoration(String label, IconData icon) {
    final border = OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: BorderSide(color: Colors.grey.shade300),
    );
    return InputDecoration(
      labelText: label,
      prefixIcon: Icon(icon, color: Colors.grey.shade600, size: 20),
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
      enabledBorder: border,
      border: border,
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: primaryGreen, width: 1.5),
      ),
    );
  }

  Future<void> _changePhone() async {
    final email = (_profileData?['email'] ?? '').toString().trim();
    if (email.isEmpty) {
      NotificationHelper.showOtpError('Email akun tidak ditemukan');
      return;
    }

    final passwordController = TextEditingController();
    final phoneController = TextEditingController();
    var isRequestingOtp = false;
    var obscurePassword = true;
    String? newPhone;

    try {
      newPhone = await showDialog<String>(
        context: context,
        builder: (dialogContext) => StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
            backgroundColor: Colors.white,
            surfaceTintColor: Colors.white,
            elevation: 12,
            shape: _phoneDialogShape,
            insetPadding: const EdgeInsets.symmetric(horizontal: 24),
            titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 8),
            contentPadding: const EdgeInsets.fromLTRB(24, 8, 24, 12),
            actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
            title: const Text(
              'Ubah Nomor HP',
              style: TextStyle(
                color: Color(0xFF202720),
                fontSize: 20,
                fontWeight: FontWeight.w700,
              ),
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: phoneController,
                  keyboardType: TextInputType.phone,
                  inputFormatters: [
                    FilteringTextInputFormatter.digitsOnly,
                    LengthLimitingTextInputFormatter(13),
                  ],
                  decoration: _phoneDialogInputDecoration(
                    'Nomor HP Baru',
                    Icons.phone_android_rounded,
                  ).copyWith(hintText: '08xxxxxxxxxx'),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: passwordController,
                  obscureText: obscurePassword,
                  decoration:
                      _phoneDialogInputDecoration(
                        'Kata Sandi Saat Ini',
                        Icons.lock_outline_rounded,
                      ).copyWith(
                        suffixIcon: IconButton(
                          onPressed: () => setDialogState(
                            () => obscurePassword = !obscurePassword,
                          ),
                          icon: Icon(
                            obscurePassword
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                            color: Colors.grey.shade600,
                          ),
                        ),
                      ),
                ),
              ],
            ),
            actions: [
              TextButton(
                onPressed: isRequestingOtp
                    ? null
                    : () => Navigator.pop(dialogContext),
                style: TextButton.styleFrom(
                  foregroundColor: Colors.grey.shade700,
                  textStyle: const TextStyle(fontWeight: FontWeight.w600),
                ),
                child: const Text('Batal'),
              ),
              ElevatedButton(
                onPressed: isRequestingOtp
                    ? null
                    : () async {
                        final password = passwordController.text;
                        final phone = phoneController.text.trim();
                        if (password.isEmpty) {
                          NotificationHelper.showOtpError(
                            'Kata sandi saat ini wajib diisi',
                          );
                          return;
                        }
                        if (!RegExp(r'^08[0-9]{8,11}$').hasMatch(phone)) {
                          NotificationHelper.showOtpError(
                            'Nomor HP harus diawali 08 dan berisi 10-13 digit',
                          );
                          return;
                        }
                        if (phone == _profileData?['whatsapp']) {
                          NotificationHelper.showOtpError(
                            'Nomor HP baru harus berbeda dari nomor saat ini',
                          );
                          return;
                        }

                        setDialogState(() => isRequestingOtp = true);
                        final result = await _profileService.requestPhoneChange(
                          email,
                          password,
                          phone,
                        );
                        if (!dialogContext.mounted) return;
                        if (result['statusCode'] == 200) {
                          Navigator.pop(dialogContext, phone);
                        } else {
                          setDialogState(() => isRequestingOtp = false);
                          NotificationHelper.showOtpError(
                            result['message']?.toString() ??
                                'Gagal meminta kode OTP',
                          );
                        }
                      },
                style: _phoneDialogPrimaryButtonStyle,
                child: isRequestingOtp
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Text('Kirim Kode OTP'),
              ),
            ],
          ),
        ),
      );
    } finally {
      passwordController.dispose();
      phoneController.dispose();
    }

    if (newPhone == null || !mounted) return;
    final confirmed = await _showPhoneOtpDialog(email, newPhone);
    if (confirmed && mounted) {
      await _syncVerifiedPhone(newPhone);
    }
  }

  Future<bool> _showPhoneOtpDialog(String email, String newPhone) async {
    final otpControllers = List.generate(6, (_) => TextEditingController());
    final otpFocusNodes = List.generate(6, (_) => FocusNode());
    var isConfirming = false;
    var confirmed = false;

    try {
      confirmed =
          await showDialog<bool>(
            context: context,
            builder: (dialogContext) => StatefulBuilder(
              builder: (context, setDialogState) => AlertDialog(
                backgroundColor: Colors.white,
                surfaceTintColor: Colors.white,
                elevation: 12,
                shape: _phoneDialogShape,
                insetPadding: const EdgeInsets.symmetric(horizontal: 24),
                titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 8),
                contentPadding: const EdgeInsets.fromLTRB(24, 8, 24, 12),
                actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
                title: const Text(
                  'Verifikasi Nomor HP',
                  style: TextStyle(
                    color: Color(0xFF202720),
                    fontSize: 20,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                content: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Masukkan kode 6 digit yang dikirim ke ${formatPhoneLocal(newPhone)}.',
                      style: TextStyle(
                        color: Colors.grey.shade700,
                        height: 1.4,
                      ),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.maxFinite,
                      child: Row(
                        children: List.generate(6, (index) {
                          return Expanded(
                            child: Padding(
                              padding: EdgeInsets.only(
                                right: index == 5 ? 0 : 7,
                              ),
                              child: SizedBox(
                                height: 54,
                                child: TextField(
                                  controller: otpControllers[index],
                                  focusNode: otpFocusNodes[index],
                                  autofocus: index == 0,
                                  keyboardType: TextInputType.number,
                                  textInputAction: index == 5
                                      ? TextInputAction.done
                                      : TextInputAction.next,
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w700,
                                  ),
                                  autofillHints: index == 0
                                      ? const [AutofillHints.oneTimeCode]
                                      : null,
                                  inputFormatters: [
                                    FilteringTextInputFormatter.digitsOnly,
                                  ],
                                  onChanged: (value) {
                                    final digits = value.replaceAll(
                                      RegExp(r'\D'),
                                      '',
                                    );
                                    if (digits.length > 1) {
                                      for (
                                        var digitIndex = 0;
                                        digitIndex < 6;
                                        digitIndex++
                                      ) {
                                        otpControllers[digitIndex].text =
                                            digitIndex < digits.length
                                            ? digits[digitIndex]
                                            : '';
                                      }
                                      otpFocusNodes[(digits.length - 1).clamp(
                                            0,
                                            5,
                                          )]
                                          .requestFocus();
                                      return;
                                    }
                                    if (digits.isNotEmpty && index < 5) {
                                      otpFocusNodes[index + 1].requestFocus();
                                    } else if (digits.isEmpty && index > 0) {
                                      otpFocusNodes[index - 1].requestFocus();
                                    }
                                  },
                                  decoration: InputDecoration(
                                    counterText: '',
                                    filled: true,
                                    fillColor: const Color(0xFFF9FBF8),
                                    contentPadding: EdgeInsets.zero,
                                    enabledBorder: OutlineInputBorder(
                                      borderRadius: BorderRadius.circular(12),
                                      borderSide: BorderSide(
                                        color: Colors.grey.shade300,
                                      ),
                                    ),
                                    focusedBorder: OutlineInputBorder(
                                      borderRadius: BorderRadius.circular(12),
                                      borderSide: BorderSide(
                                        color: primaryGreen,
                                        width: 1.6,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          );
                        }),
                      ),
                    ),
                  ],
                ),
                actions: [
                  TextButton(
                    onPressed: isConfirming
                        ? null
                        : () => Navigator.pop(dialogContext, false),
                    style: TextButton.styleFrom(
                      foregroundColor: Colors.grey.shade700,
                      textStyle: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                    child: const Text('Batal'),
                  ),
                  ElevatedButton(
                    onPressed: isConfirming
                        ? null
                        : () async {
                            final otp = otpControllers
                                .map((controller) => controller.text)
                                .join();
                            if (otp.length != 6) {
                              NotificationHelper.showOtpError(
                                'Masukkan kode OTP 6 digit',
                              );
                              return;
                            }

                            setDialogState(() => isConfirming = true);
                            final result = await _profileService
                                .confirmPhoneChange(email, newPhone, otp);
                            if (!dialogContext.mounted) return;
                            if (result['statusCode'] == 200) {
                              Navigator.pop(dialogContext, true);
                            } else {
                              setDialogState(() => isConfirming = false);
                              NotificationHelper.showOtpError(
                                result['message']?.toString() ??
                                    'Kode OTP salah atau kedaluwarsa',
                              );
                            }
                          },
                    style: _phoneDialogPrimaryButtonStyle,
                    child: isConfirming
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Text('Verifikasi'),
                  ),
                ],
              ),
            ),
          ) ??
          false;
    } finally {
      for (final controller in otpControllers) {
        controller.dispose();
      }
      for (final focusNode in otpFocusNodes) {
        focusNode.dispose();
      }
    }

    return confirmed;
  }

  Future<void> _syncVerifiedPhone(String newPhone) async {
    setState(() => _isLoading = true);
    var profileSynced = false;
    Map<String, dynamic>? updatedProfile;

    try {
      final token = await _storageService.getToken();
      if (token != null) {
        final result = await _profileService.updateProfile(
          token,
          whatsapp: newPhone,
        );
        if (result['statusCode'] == 200 && result['data'] is Map) {
          updatedProfile = Map<String, dynamic>.from(result['data'] as Map);
          profileSynced = true;
        }
      }
    } catch (_) {
      profileSynced = false;
    }

    if (!mounted) return;
    updatedProfile ??= Map<String, dynamic>.from(_profileData ?? {});
    updatedProfile['whatsapp'] = newPhone;
    await context.read<UserProvider>().setUser(updatedProfile);
    if (!mounted) return;
    setState(() {
      _profileData = updatedProfile;
      _isLoading = false;
    });

    if (!profileSynced) {
      NotificationHelper.showWarning(
        'Nomor HP terverifikasi, tetapi profil lokal gagal disinkronkan',
      );
    }

    final loginAgain = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 12,
        shape: _phoneDialogShape,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        titlePadding: const EdgeInsets.fromLTRB(24, 24, 24, 8),
        contentPadding: const EdgeInsets.fromLTRB(24, 8, 24, 12),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        title: const Text(
          'Perbarui Sesi Akun',
          style: TextStyle(
            color: Color(0xFF202720),
            fontSize: 20,
            fontWeight: FontWeight.w700,
          ),
        ),
        content: const Text(
          'Nomor HP berhasil diverifikasi. Silakan login ulang untuk memperbarui sesi akun.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              textStyle: const TextStyle(fontWeight: FontWeight.w600),
            ),
            child: const Text('Nanti'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: _phoneDialogPrimaryButtonStyle,
            child: const Text('Login Ulang'),
          ),
        ],
      ),
    );

    if (loginAgain == true && mounted) {
      await context.read<UserProvider>().clearUser();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const LoginScreen()),
        (_) => false,
      );
    }
  }

  InputDecoration _inputDecoration(String hint) => InputDecoration(
    hintText: hint,
    hintStyle: TextStyle(
      fontSize: ResponsiveHelper.sp(context, 14),
      color: Colors.grey.shade400,
    ),
    contentPadding: EdgeInsets.symmetric(
      horizontal: ResponsiveHelper.wp(context, 3.7),
      vertical: ResponsiveHelper.hp(context, 1.7),
    ),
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
  );

  Widget _buildInputLabel(String label) => Text(
    label,
    style: TextStyle(
      fontSize: ResponsiveHelper.sp(context, 13),
      fontWeight: FontWeight.w600,
    ),
  );

  Widget _buildFotoUploadCard({
    required String label,
    required File? localFile,
    required String? networkUrl,
    required VoidCallback onPick,
  }) {
    final hasImage = localFile != null || networkUrl != null;
    final double boxHeight = ResponsiveHelper.hp(
      context,
      14,
    ).clamp(100.0, 140.0);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildInputLabel(label),
        SizedBox(height: ResponsiveHelper.hp(context, 0.9)),
        GestureDetector(
          onTap: onPick,
          child: Container(
            width: double.infinity,
            height: boxHeight,
            clipBehavior: Clip.antiAlias,
            decoration: BoxDecoration(
              color: Colors.grey.shade50,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: hasImage
                    ? Colors.grey.shade200
                    : primaryGreen.withOpacity(0.4),
                width: hasImage ? 1 : 1.5,
                style: hasImage ? BorderStyle.solid : BorderStyle.solid,
              ),
            ),
            child: Stack(
              fit: StackFit.expand,
              children: [
                if (hasImage)
                  localFile != null
                      ? Image.file(localFile, fit: BoxFit.cover)
                      : CachedNetworkImage(
                          imageUrl: networkUrl!,
                          fit: BoxFit.cover,
                          placeholder: (_, __) =>
                              Container(color: Colors.grey.shade100),
                          errorWidget: (_, __, ___) => Container(
                            color: Colors.grey.shade100,
                            child: Icon(
                              Icons.broken_image_outlined,
                              color: Colors.grey.shade400,
                            ),
                          ),
                        )
                else
                  Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          padding: EdgeInsets.all(
                            ResponsiveHelper.wp(context, 2.7),
                          ),
                          decoration: BoxDecoration(
                            color: primaryGreen.withOpacity(0.08),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            Icons.add_a_photo_outlined,
                            color: primaryGreen,
                            size: ResponsiveHelper.sp(context, 20),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.8)),
                        Text(
                          'Ketuk untuk unggah foto',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11.5),
                            color: Colors.grey.shade500,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),
                if (hasImage)
                  Positioned(
                    right: 8,
                    bottom: 8,
                    child: Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 2.7),
                        vertical: ResponsiveHelper.hp(context, 0.6),
                      ),
                      decoration: BoxDecoration(
                        color: Colors.black.withOpacity(0.55),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.edit_outlined,
                            color: Colors.white,
                            size: ResponsiveHelper.sp(context, 13),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                          Text(
                            'Ganti',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 11.5),
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem sekarang ikut diatur lewat AnnotatedRegion yang
    // sama (bukan cuma status bar via SystemChrome langsung), konsisten
    // dengan pola di halaman-halaman lain.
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
        resizeToAvoidBottomInset: false,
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
                : _error != null
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.error_outline_rounded,
                          size: ResponsiveHelper.sp(context, 48),
                          color: Colors.grey.shade400,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        Text(
                          _error!,
                          style: TextStyle(color: Colors.grey.shade500),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                        ElevatedButton(
                          onPressed: _loadProfile,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: primaryGreen,
                          ),
                          child: Text(
                            'Coba Lagi',
                            style: TextStyle(color: Colors.white),
                          ),
                        ),
                      ],
                    ),
                  )
                : Stack(
                    children: [
                      // ── LAYER 1: konten utama
                      _buildBody(),

                      // ── LAYER 2: backdrop gelap
                      if (_showInfoProfilPanel || _showEmailPanel)
                        GestureDetector(
                          onTap: _closePanel,
                          child: Container(color: Colors.black54),
                        ),

                      // ── LAYER 3: panel Info Profil (FIXED, tidak bergerak)
                      if (_showInfoProfilPanel)
                        Positioned(
                          left: 0,
                          right: 0,
                          bottom: 0,
                          child: _buildInfoProfilPanel(),
                        ),

                      // ── LAYER 4: panel Email (FIXED, tidak bergerak)
                      if (_showEmailPanel)
                        Positioned(
                          left: 0,
                          right: 0,
                          bottom: 0,
                          child: _buildEmailPanel(),
                        ),
                    ],
                  ),
          ),
        ),
      ),
    );
  }

  // ─────────────────────────────────────────────
  // PANEL: Ubah Info Profil
  // ─────────────────────────────────────────────
  Widget _buildInfoProfilPanel() {
    final screenHeight = ResponsiveHelper.screenHeight(context);
    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: screenHeight * 0.85),
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 5.3),
            ResponsiveHelper.hp(context, 1.5),
            ResponsiveHelper.wp(context, 5.3),
            ResponsiveHelper.hp(context, 3.9) +
                ResponsiveHelper.bottomSafeAreaPadding(context),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              Text(
                'Ubah Info Profil',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w800,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

              _buildInputLabel('Nama Lengkap'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              TextField(
                controller: _nameCtrl,
                decoration: _inputDecoration('Masukkan nama lengkap'),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

              _buildInputLabel('Tanggal Lahir'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              InkWell(
                borderRadius: BorderRadius.circular(10),
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: _selectedDate ?? DateTime(2000),
                    firstDate: DateTime(1950),
                    lastDate: DateTime.now(),
                    builder: (c, child) => Theme(
                      data: Theme.of(c).copyWith(
                        colorScheme: ColorScheme.light(primary: primaryGreen),
                      ),
                      child: child!,
                    ),
                  );
                  if (picked != null) {
                    setState(() {
                      _selectedDate = DateTime(
                        picked.year,
                        picked.month,
                        picked.day,
                      );
                    });
                  }
                },
                child: Container(
                  padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 3.7),
                    vertical: ResponsiveHelper.hp(context, 1.7),
                  ),
                  decoration: BoxDecoration(
                    border: Border.all(color: Colors.grey.shade300),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    children: [
                      Icon(
                        Icons.calendar_today_rounded,
                        size: ResponsiveHelper.sp(context, 18),
                        color: Colors.grey.shade500,
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                      Text(
                        _selectedDate == null
                            ? 'Pilih tanggal lahir'
                            : '${_selectedDate!.day.toString().padLeft(2, '0')}/${_selectedDate!.month.toString().padLeft(2, '0')}/${_selectedDate!.year}',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 14),
                          color: _selectedDate == null
                              ? Colors.grey.shade400
                              : Colors.black87,
                          fontWeight: _selectedDate == null
                              ? FontWeight.normal
                              : FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

              _buildInputLabel('Jenis Kelamin'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              Row(
                children: ['Laki-laki', 'Perempuan'].map((g) {
                  final selected = _selectedGender == g;
                  return Expanded(
                    child: GestureDetector(
                      onTap: () => setState(() => _selectedGender = g),
                      child: Container(
                        margin: EdgeInsets.only(
                          right: g == 'Laki-laki'
                              ? ResponsiveHelper.wp(context, 2.1)
                              : 0,
                        ),
                        padding: EdgeInsets.symmetric(
                          vertical: ResponsiveHelper.hp(context, 1.5),
                        ),
                        decoration: BoxDecoration(
                          color: selected
                              ? primaryGreen.withOpacity(0.1)
                              : Colors.transparent,
                          border: Border.all(
                            color: selected
                                ? primaryGreen
                                : Colors.grey.shade300,
                            width: selected ? 1.5 : 1,
                          ),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Center(
                          child: Text(
                            g,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 13),
                              fontWeight: FontWeight.w600,
                              color: selected
                                  ? primaryGreen
                                  : Colors.grey.shade600,
                            ),
                          ),
                        ),
                      ),
                    ),
                  );
                }).toList(),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

              _buildInputLabel('Status Pernikahan'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              DropdownButtonFormField<String>(
                value: _selectedStatus,
                decoration: _inputDecoration('Pilih status pernikahan'),
                items: ['Belum menikah', 'Sudah menikah', 'Cerai']
                    .map(
                      (s) => DropdownMenuItem(
                        value: s,
                        child: Text(
                          s,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 14),
                          ),
                        ),
                      ),
                    )
                    .toList(),
                onChanged: (val) => setState(() => _selectedStatus = val),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

              // Mitra-only fields
              if ((_profileData?['role'] ?? '') == 'mitra') ...[
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                _buildInputLabel('Nama Toko'),
                SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                TextField(
                  controller: _namaTokoCtrl,
                  decoration: _inputDecoration('Masukkan nama toko (opsional)'),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                _buildInputLabel('Lokasi Mitra'),
                SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                TextField(
                  controller: _lokasiMitraCtrl,
                  decoration: _inputDecoration(
                    'Masukkan alamat/lokasi toko (opsional)',
                  ),
                  maxLines: 3,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                _buildFotoUploadCard(
                  label: 'Foto KTP',
                  localFile: _fotoKtpFile,
                  networkUrl: _profileData?['foto_ktp_url'],
                  onPick: _pickImageForKtp,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                _buildFotoUploadCard(
                  label: 'Foto Toko',
                  localFile: _fotoTokoFile,
                  networkUrl: _profileData?['foto_toko_url'],
                  onPick: _pickImageForToko,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2.2)),
              ],

              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _saveInfoProfil,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryGreen,
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 1.7),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    elevation: 0,
                  ),
                  child: Text(
                    'Simpan',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ─────────────────────────────────────────────
  // PANEL: Ubah Email
  // ─────────────────────────────────────────────
  Widget _buildEmailPanel() {
    final whatsapp = _profileData?['whatsapp'] ?? '';
    final screenHeight = ResponsiveHelper.screenHeight(context);
    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: screenHeight * 0.85),
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 5.3),
            ResponsiveHelper.hp(context, 1.5),
            ResponsiveHelper.wp(context, 5.3),
            ResponsiveHelper.hp(context, 3.9) +
                ResponsiveHelper.bottomSafeAreaPadding(context),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              Text(
                'Ubah Email atau Nomor HP',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w800,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              Text(
                'Setelah Email atau No HP diubah, kamu perlu verifikasi ulang.',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey.shade500,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

              _buildInputLabel('Nomor Handphone'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              Container(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 3.7),
                  vertical: ResponsiveHelper.hp(context, 1.1),
                ),
                decoration: BoxDecoration(
                  border: Border.all(color: Colors.grey.shade300),
                  borderRadius: BorderRadius.circular(10),
                  color: Colors.grey.shade50,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        formatPhoneLocal(whatsapp),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 14),
                          fontWeight: FontWeight.w500,
                          color: Colors.black87,
                        ),
                      ),
                    ),
                    TextButton.icon(
                      onPressed: _changePhone,
                      icon: const Icon(Icons.edit_rounded, size: 15),
                      label: const Text('Ubah'),
                      style: TextButton.styleFrom(
                        foregroundColor: primaryGreen,
                        padding: const EdgeInsets.symmetric(horizontal: 6),
                        visualDensity: VisualDensity.compact,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

              _buildInputLabel('Email Baru'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              TextField(
                controller: _emailCtrl,
                keyboardType: TextInputType.emailAddress,
                decoration: _inputDecoration('Masukkan email baru'),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

              _buildInputLabel('Password'),
              SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
              TextField(
                controller: _emailChangePasswordCtrl,
                obscureText: true,
                decoration: _inputDecoration('Masukkan password'),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.4)),

              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _saveEmail,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryGreen,
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 1.7),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    elevation: 0,
                  ),
                  child: Text(
                    'Simpan',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBody() {
    final name = _profileData?['name'] ?? '';
    final email = _profileData?['email'] ?? '';
    final whatsapp = _profileData?['whatsapp'] ?? '';
    final tanggalLahir = _profileData?['tanggal_lahir'];
    final jenisKelamin = _profileData?['jenis_kelamin'];
    final statusPernikahan = _profileData?['status_pernikahan'];
    final verificationMessage = pendingVerificationMessage(_profileData);
    final role = _capitalizeFirst(
      (_profileData?['role'] ?? 'pelanggan') as String,
    );

    // FIX BUG: sebelumnya NeverScrollableScrollPhysics() mengunci scroll.
    // Kalau konten (avatar + info profil + nomor HP & email) lebih tinggi
    // dari layar (HP kecil, atau system font besar), konten jadi TIDAK
    // BISA DIAKSES sama sekali. Physics default sudah benar — bug yang
    // sama persis yang sudah kita perbaiki di AkunKurirScreen &
    // ProfileScreen sebelumnya.
    return CustomScrollView(
      slivers: [
        SliverAppBar(
          elevation: 0,
          backgroundColor: primaryGreen,
          pinned: true,
          leading: IconButton(
            icon: Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => Navigator.pop(context),
          ),
          title: Text(
            'Profil Saya',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
        ),

        SliverToBoxAdapter(
          child: Column(
            children: [
              // ── Header avatar
              Container(
                width: double.infinity,
                color: kBgGrey,
                padding: EdgeInsets.only(
                  top: ResponsiveHelper.hp(context, 3.4),
                  bottom: ResponsiveHelper.hp(context, 3.0),
                ),
                child: Column(
                  children: [
                    GestureDetector(
                      onTap: _isProcessingPhoto ? null : _pickAndUploadPhoto,
                      child: Stack(
                        alignment: Alignment.bottomRight,
                        children: [
                          Container(
                            width: ResponsiveHelper.wp(
                              context,
                              24.0,
                            ).clamp(84.0, 98.0),
                            height: ResponsiveHelper.wp(
                              context,
                              24.0,
                            ).clamp(84.0, 98.0),
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: Colors.white,
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withOpacity(0.15),
                                  blurRadius: 12,
                                  offset: Offset(0, 4),
                                ),
                              ],
                            ),
                            child: _isProcessingPhoto
                                ? Center(
                                    child: SizedBox(
                                      width: ResponsiveHelper.wp(
                                        context,
                                        8.0,
                                      ).clamp(24.0, 38.0),
                                      height: ResponsiveHelper.wp(
                                        context,
                                        8.0,
                                      ).clamp(24.0, 38.0),
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.5,
                                        valueColor:
                                            AlwaysStoppedAnimation<Color>(
                                              primaryGreen,
                                            ),
                                      ),
                                    ),
                                  )
                                : _profileData?['photo_url'] != null
                                ? ClipOval(
                                    child: CachedNetworkImage(
                                      imageUrl: _profileData!['photo_url'],
                                      cacheKey:
                                          '${_profileData!['photo_url']}_$_photoCacheVersion',
                                      fit: BoxFit.cover,
                                      placeholder: (_, __) => Center(
                                        child: SizedBox(
                                          width: ResponsiveHelper.wp(
                                            context,
                                            6.4,
                                          ).clamp(18.0, 32.0),
                                          height: ResponsiveHelper.wp(
                                            context,
                                            6.4,
                                          ).clamp(18.0, 32.0),
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2.5,
                                            valueColor:
                                                AlwaysStoppedAnimation<Color>(
                                                  primaryGreen,
                                                ),
                                          ),
                                        ),
                                      ),
                                      errorWidget: (_, __, ___) => Center(
                                        child: Text(
                                          _getInitials(name),
                                          style: TextStyle(
                                            fontSize: ResponsiveHelper.sp(
                                              context,
                                              30,
                                            ),
                                            fontWeight: FontWeight.bold,
                                            color: primaryGreen,
                                          ),
                                        ),
                                      ),
                                    ),
                                  )
                                : Center(
                                    child: Text(
                                      _getInitials(name),
                                      style: TextStyle(
                                        fontSize: ResponsiveHelper.sp(
                                          context,
                                          30,
                                        ),
                                        fontWeight: FontWeight.bold,
                                        color: primaryGreen,
                                      ),
                                    ),
                                  ),
                          ),
                          Container(
                            width: ResponsiveHelper.wp(
                              context,
                              7.5,
                            ).clamp(22.0, 36.0),
                            height: ResponsiveHelper.wp(
                              context,
                              7.5,
                            ).clamp(22.0, 36.0),
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: Colors.white,
                              border: Border.all(
                                color: primaryGreen,
                                width: 1.5,
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withOpacity(0.1),
                                  blurRadius: 4,
                                  offset: Offset(0, 2),
                                ),
                              ],
                            ),
                            child: Icon(
                              Icons.camera_alt_rounded,
                              size: ResponsiveHelper.sp(context, 14),
                              color: primaryGreen,
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                    Text(
                      name,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 18),
                        fontWeight: FontWeight.w800,
                        color: Colors.black87,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 3.2),
                        vertical: ResponsiveHelper.hp(context, 0.6),
                      ),
                      decoration: BoxDecoration(
                        color: primaryGreen.withOpacity(0.1),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: primaryGreen.withOpacity(0.3),
                          width: 1,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.person_rounded,
                            size: ResponsiveHelper.sp(context, 13),
                            color: primaryGreen,
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.3)),
                          Text(
                            role,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 12),
                              fontWeight: FontWeight.w600,
                              color: primaryGreen,
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Text(
                      email,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        color: Colors.grey.shade500,
                      ),
                    ),
                  ],
                ),
              ),

              Padding(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 4.3),
                  ResponsiveHelper.hp(context, 0.5),
                  ResponsiveHelper.wp(context, 4.3),
                  ResponsiveHelper.hp(context, 3.9),
                ),
                child: Column(
                  children: [
                    if (verificationMessage != null) ...[
                      Container(
                        padding: EdgeInsets.all(
                          ResponsiveHelper.wp(context, 3.7),
                        ),
                        decoration: BoxDecoration(
                          color: Color(0xFFFFF8E1),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: Color(0xFFFFE082),
                            width: 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: ResponsiveHelper.wp(
                                context,
                                10.7,
                              ).clamp(34.0, 48.0),
                              height: ResponsiveHelper.wp(
                                context,
                                10.7,
                              ).clamp(34.0, 48.0),
                              decoration: BoxDecoration(
                                color: Color(0xFFFFECB3),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: Icon(
                                Icons.mark_email_unread_rounded,
                                color: Color(0xFFF57F17),
                                size: ResponsiveHelper.sp(context, 22),
                              ),
                            ),
                            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    verificationMessage,
                                    style: TextStyle(
                                      fontSize: ResponsiveHelper.sp(
                                        context,
                                        12,
                                      ),
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFFF57F17),
                                    ),
                                  ),
                                  SizedBox(
                                    height: ResponsiveHelper.hp(context, 0.2),
                                  ),
                                  Text(
                                    'Yuk, segera verifikasi emailmu.',
                                    style: TextStyle(
                                      fontSize: ResponsiveHelper.sp(
                                        context,
                                        11,
                                      ),
                                      color: Colors.grey.shade600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                            GestureDetector(
                              onTap: _isVerifyingEmail
                                  ? null
                                  : _sendEmailVerification,
                              child: Container(
                                padding: EdgeInsets.symmetric(
                                  horizontal: ResponsiveHelper.wp(context, 3.2),
                                  vertical: ResponsiveHelper.hp(context, 0.9),
                                ),
                                decoration: BoxDecoration(
                                  color: _isVerifyingEmail
                                      ? Colors.grey.shade400
                                      : Color(0xFFF57F17),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: _isVerifyingEmail
                                    ? SizedBox(
                                        width: 16,
                                        height: 14,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          valueColor:
                                              AlwaysStoppedAnimation<Color>(
                                                Colors.white,
                                              ),
                                        ),
                                      )
                                    : Text(
                                        'Verifikasi',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontSize: ResponsiveHelper.sp(
                                            context,
                                            11,
                                          ),
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    ],

                    _buildSection(
                      title: 'Info Profil',
                      onUbah: _showEditInfoProfil,
                      children: [
                        _buildInfoRow('Nama', name),
                        _buildDivider(),
                        _buildInfoRow(
                          'Tanggal Lahir',
                          _formatTanggalLahir(tanggalLahir),
                          subtitle: tanggalLahir == null ? 'Belum diisi' : null,
                        ),
                        _buildDivider(),
                        _buildInfoRow(
                          'Jenis Kelamin',
                          jenisKelamin ?? '-',
                          subtitle: jenisKelamin == null ? 'Belum diisi' : null,
                        ),
                        _buildDivider(),
                        _buildInfoRow(
                          'Status Pernikahan',
                          statusPernikahan ?? '-',
                          subtitle: statusPernikahan == null
                              ? 'Belum diisi'
                              : null,
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                    _buildSection(
                      title: 'Nomor HP & Email',
                      onUbah: _showEditEmail,
                      children: [
                        _buildInfoRow(
                          'Nomor Handphone',
                          formatPhoneLocal(whatsapp),
                          readOnly: true,
                        ),
                        _buildDivider(),
                        _buildInfoRow('Email', email),
                      ],
                    ),
                    // FIX: sebelumnya konten utama halaman ini (di luar 2
                    // bottom sheet) TIDAK PERNAH dikasih extra padding
                    // bawah sama sekali — makanya card "Nomor HP & Email"
                    // bisa ketutup/mepet ke navigasi HP, APAPUN jenis
                    // navigasinya (gesture bar tipis ATAU 3-tombol lama).
                    // ResponsiveHelper.bottomSafeAreaPadding() otomatis
                    // membaca berapa besar inset yang dilaporkan OS untuk
                    // device & mode navigasi si user saat itu — jadi ini
                    // menyesuaikan diri sendiri, tidak di-hardcode.
                    SizedBox(
                      height:
                          ResponsiveHelper.hp(context, 3.0) +
                          ResponsiveHelper.bottomSafeAreaPadding(context),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildSection({
    required String title,
    required VoidCallback onUbah,
    required List<Widget> children,
  }) {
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
        children: [
          Padding(
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 4.3),
              vertical: ResponsiveHelper.hp(context, 1.7),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 14),
                    fontWeight: FontWeight.w800,
                  ),
                ),
                GestureDetector(
                  onTap: onUbah,
                  child: Row(
                    children: [
                      Icon(
                        Icons.edit_rounded,
                        size: ResponsiveHelper.sp(context, 14),
                        color: primaryGreen,
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                      Text(
                        'Ubah',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 13),
                          color: primaryGreen,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Divider(height: 1, color: Colors.grey.shade100),
          ...children,
        ],
      ),
    );
  }

  Widget _buildInfoRow(
    String label,
    String value, {
    String? subtitle,
    bool readOnly = false,
  }) {
    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
        vertical: ResponsiveHelper.hp(context, 1.7),
      ),
      child: Row(
        children: [
          SizedBox(
            width: ResponsiveHelper.wp(context, 34.7).clamp(110.0, 150.0),
            child: Text(
              label,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.grey.shade500,
              ),
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  value,
                  textAlign: TextAlign.end,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w600,
                  ),
                ),
                if (subtitle != null) ...[
                  SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                  Text(
                    subtitle,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11),
                      color: Colors.grey.shade400,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDivider() => Divider(
    height: 1,
    indent: 16,
    endIndent: 16,
    color: Colors.grey.shade100,
  );
}
