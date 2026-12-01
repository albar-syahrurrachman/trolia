import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:image_picker/image_picker.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../helpers/notification_helper.dart';
import '../../services/profile_service.dart';
import '../../services/storage_service.dart';
import '../../providers/user_provider.dart';
import '../../utils/phone_formatter.dart';
import '../auth/email_change_otp_screen.dart';

class ProfilSayaKurirScreen extends StatefulWidget {
  const ProfilSayaKurirScreen({Key? key}) : super(key: key);

  @override
  State<ProfilSayaKurirScreen> createState() => _ProfilSayaKurirScreenState();
}

class _ProfilSayaKurirScreenState extends State<ProfilSayaKurirScreen>
    with WidgetsBindingObserver {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();

  String _userName = 'Kurir';
  String _userEmail = '-';
  String _whatsapp = '-';
  String _jenisKelamin = '-';
  String _statusPernikahan = '-';
  String? _selectedStatus;
  Map? _profileData;
  bool _isLoading = true;
  int _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
  bool _isUploadingPhoto = false;
  bool _showEditPanel = false;
  late TextEditingController _nameCtrl;
  late TextEditingController _emailCtrl;
  late TextEditingController _emailChangePasswordCtrl;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _nameCtrl = TextEditingController();
    _emailCtrl = TextEditingController();
    _emailChangePasswordCtrl = TextEditingController();
    _loadUserData();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _emailChangePasswordCtrl.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) {
      _loadUserData(silent: true);
    }
  }

  Future<void> _loadUserData({bool silent = false}) async {
    try {
      final userName = await _storageService.getUsername();
      final userEmail = await _storageService.getEmail();

      String localName = userName ?? 'Kurir';
      String localEmail = userEmail ?? '-';
      Map? profile;
      String whatsapp = '-';
      String jenisKelamin = '-';
      String statusPernikahan = '-';

      final token = await _storageService.getToken();
      if (token != null && token.isNotEmpty) {
        final result = await ProfileService().getProfile(token);
        if (result['statusCode'] == 200 && result['data'] != null) {
          profile = result['data'] as Map;
          whatsapp = profile['whatsapp']?.toString() ?? '-';
          jenisKelamin = profile['jenis_kelamin']?.toString() ?? '-';
          statusPernikahan = profile['status_pernikahan']?.toString() ?? '-';
        }
      }

      if (!mounted) return;
      setState(() {
        _userName = localName;
        _userEmail = localEmail;
        _profileData = profile;
          _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
        _whatsapp = whatsapp;
        _jenisKelamin = jenisKelamin;
        _statusPernikahan = statusPernikahan;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted || silent) return;
      setState(() {
        _userName = 'Kurir';
        _userEmail = '-';
        _isLoading = false;
      });
    }
  }

  String _getInitials(String name) {
    if (name.isEmpty) return 'K';
    final parts = name.trim().split(RegExp(r'\s+'));
    if (parts.isEmpty) return 'K';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
  }

  void _showEditProfil() {
    _nameCtrl.text = _profileData?['name'] ?? '';
    _emailCtrl.text = _profileData?['email'] ?? '';
    _emailChangePasswordCtrl.clear();
    _selectedStatus = _profileData?['status_pernikahan'];
    setState(() => _showEditPanel = true);
  }

  void _closePanel() {
    FocusScope.of(context).unfocus();
    _emailChangePasswordCtrl.clear();
    setState(() => _showEditPanel = false);
  }

  Future<void> _pickAndUploadPhoto() async {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        titlePadding: const EdgeInsets.fromLTRB(20, 20, 20, 0),
        contentPadding: const EdgeInsets.fromLTRB(20, 12, 20, 8),
        actionsPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        title: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.camera_alt_rounded, color: primaryGreen, size: 18),
            ),
            const SizedBox(width: 12),
            const Text('Pilih Foto Profil',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          ],
        ),
        content: Text('Ambil foto dari galeri atau kamera?',
            style: TextStyle(fontSize: 13, color: Colors.grey.shade600)),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(ctx);
              _uploadPhotoFromSource(ImageSource.gallery);
            },
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            ),
            child: const Text('Galeri', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.pop(ctx);
              _uploadPhotoFromSource(ImageSource.camera);
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryGreen,
              elevation: 0,
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            child: const Text('Kamera',
                style: TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
  }

  Future<void> _uploadPhotoFromSource(ImageSource source) async {
    try {
      final XFile? image = await ImagePicker().pickImage(source: source);
      if (image != null) await _uploadPhoto(File(image.path));
    } catch (e) {
      if (mounted) NotificationHelper.showError('Gagal mengambil foto: $e');
    }
  }

  Future<void> _uploadPhoto(File imageFile) async {
    setState(() => _isUploadingPhoto = true);
    try {
      final token = await _storageService.getToken();
      if (token == null) {
        NotificationHelper.showError('Token tidak ditemukan');
        setState(() => _isUploadingPhoto = false);
        return;
      }
      final result = await ProfileService().uploadFotoProfil(token, imageFile);
      if (mounted) {
        if (result['statusCode'] == 200) {
          if (result['data'] != null) {
            final userData = Map<String, dynamic>.from(result['data'] as Map);
            await context.read<UserProvider>().setUser(userData);
            final photoUrl = userData['photo_url']?.toString();
            PaintingBinding.instance.imageCache.clear();
            PaintingBinding.instance.imageCache.clearLiveImages();
            if (photoUrl != null && photoUrl.isNotEmpty) {
              await CachedNetworkImage.evictFromCache(photoUrl);
            }
          }
          setState(() {
            if (result['data'] != null) {
              _profileData = result['data'] as Map;
              _photoCacheVersion = DateTime.now().microsecondsSinceEpoch;
            }
            _isUploadingPhoto = false;
          });
          NotificationHelper.showSuccess('Foto profil berhasil diperbarui');
        } else {
          setState(() => _isUploadingPhoto = false);
          NotificationHelper.showError(result['message'] ?? 'Gagal mengunggah foto profil');
        }
      }
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Terjadi kesalahan: $e');
        setState(() => _isUploadingPhoto = false);
      }
    }
  }

  Future<void> _saveProfil() async {
    try {
      final token = await _storageService.getToken();
      if (token == null) return;

      final name = _nameCtrl.text.trim();
      final email = _emailCtrl.text.trim();
      final password = _emailChangePasswordCtrl.text;
      final currentEmail = (_profileData?['email'] ?? '').toString().trim();

      if (email.isNotEmpty && email != currentEmail && password.isEmpty) {
        NotificationHelper.showError('Password wajib diisi untuk mengubah email');
        return;
      }

      final result = await ProfileService().updateProfile(
        token,
        name: name.isNotEmpty ? name : null,
        statusPernikahan: _selectedStatus,
      );

      if (result['statusCode'] == 200) {
        if (email.isNotEmpty && email != currentEmail) {
          final emailResult = await ProfileService().requestEmailChange(token, email, password);
          if (emailResult['statusCode'] != 200) {
            if (mounted) {
              NotificationHelper.showError(emailResult['message'] ?? 'Gagal mengubah email');
            }
            return;
          }

          await context.read<UserProvider>().setUser(
                Map<String, dynamic>.from(result['data'] as Map),
              );
          _closePanel();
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
          return;
        } else {
          await context.read<UserProvider>().setUser(
                Map<String, dynamic>.from(result['data'] as Map),
              );
        }

        await _loadUserData();
        _closePanel();
        if (mounted) NotificationHelper.showSuccess('Profil berhasil diperbarui');
      } else {
        if (mounted) NotificationHelper.showError(result['message'] ?? 'Gagal menyimpan profil');
      }
    } catch (e) {
      if (mounted) NotificationHelper.showError('Terjadi kesalahan: $e');
    }
  }

  InputDecoration _inputDecoration(String hint) => InputDecoration(
        hintText: hint,
        hintStyle: TextStyle(fontSize: 14, color: Colors.grey.shade400),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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
          borderSide: const BorderSide(color: primaryGreen, width: 1.5),
        ),
      );

  Widget _buildInputLabel(String label) =>
      Text(label, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600));

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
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
        appBar: AppBar(
        backgroundColor: primaryGreen,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
        title: const Text(
          'Profil Saya',
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.bold,
            fontSize: 18,
          ),
        ),
        ),
        body: Stack(
        children: [
          _isLoading
              ? SizedBox(
                  height: MediaQuery.of(context).size.height * 0.7,
                  child: Center(
                    child: CircularProgressIndicator(color: primaryGreen),
                  ),
                )
              : RefreshIndicator(
                  color: primaryGreen,
                  onRefresh: () => _loadUserData(silent: true),
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 24, 16, 32),
                    child: Column(
                      children: [
                        Center(
                    child: GestureDetector(
                      onTap: _isUploadingPhoto ? null : _pickAndUploadPhoto,
                      child: Stack(
                        alignment: Alignment.bottomRight,
                        children: [
                          Container(
                            width: 90,
                            height: 90,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: Colors.white,
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withOpacity(0.15),
                                  blurRadius: 12,
                                  offset: const Offset(0, 4),
                                ),
                              ],
                            ),
                            child: _isUploadingPhoto
                                ? const Center(
                                    child: SizedBox(
                                      width: 30,
                                      height: 30,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.5,
                                        valueColor: AlwaysStoppedAnimation<Color>(primaryGreen),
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
                                          placeholder: (_, __) => const Center(
                                            child: SizedBox(
                                              width: 24,
                                              height: 24,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2.5,
                                                valueColor: AlwaysStoppedAnimation<Color>(primaryGreen),
                                              ),
                                            ),
                                          ),
                                          errorWidget: (_, __, ___) => Center(
                                            child: Text(
                                              _getInitials(_userName),
                                              style: const TextStyle(
                                                fontSize: 30,
                                                fontWeight: FontWeight.bold,
                                                color: primaryGreen,
                                              ),
                                            ),
                                          ),
                                        ),
                                      )
                                    : Center(
                                        child: Text(
                                          _getInitials(_userName),
                                          style: const TextStyle(
                                            fontSize: 30,
                                            fontWeight: FontWeight.bold,
                                            color: primaryGreen,
                                          ),
                                        ),
                                      ),
                          ),
                          Container(
                            width: 28,
                            height: 28,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: Colors.white,
                              border: Border.all(color: primaryGreen, width: 1.5),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withOpacity(0.1),
                                  blurRadius: 4,
                                  offset: const Offset(0, 2),
                                ),
                              ],
                            ),
                            child: const Icon(Icons.camera_alt_rounded, size: 14, color: primaryGreen),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Text(
                    _userName,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      color: Colors.black87,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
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
                      children: const [
                        Icon(Icons.person_rounded, size: 13, color: primaryGreen),
                        SizedBox(width: 5),
                        Text(
                          'Kurir',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: primaryGreen,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    _userEmail,
                    style: TextStyle(
                      fontSize: 13,
                      color: Colors.grey.shade500,
                    ),
                  ),
                  const SizedBox(height: 24),
                  _buildSection(
                    title: 'Info Profil',
                    onUbah: _showEditProfil,
                    children: [
                      _buildInfoRow('Nama', _userName),
                      _buildDivider(),
                      _buildInfoRow('Nomor Telepon', formatPhoneLocal(_whatsapp),
                          subtitle: 'Tidak bisa diubah'),
                      _buildDivider(),
                      _buildInfoRow('Email', _userEmail),
                      _buildDivider(),
                      _buildInfoRow('Jenis Kelamin', _jenisKelamin,
                          subtitle: 'Tidak bisa diubah'),
                      _buildDivider(),
                      _buildInfoRow('Status Pernikahan', _statusPernikahan, isLast: true),
                    ],
                  ),
                ],
              ),
            ),
                  ),
          ),
          if (_showEditPanel)
            GestureDetector(
              onTap: _closePanel,
              child: Container(color: Colors.black54),
            ),
          if (_showEditPanel)
            Positioned(
              left: 0,
              right: 0,
              bottom: 0,
              child: _buildEditProfilPanel(),
            ),
        ],
        ),
      ),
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
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                GestureDetector(
                  onTap: onUbah,
                  child: Row(
                    children: const [
                      Icon(Icons.edit_rounded, size: 14, color: primaryGreen),
                      SizedBox(width: 4),
                      Text('Ubah', style: TextStyle(fontSize: 13, color: primaryGreen, fontWeight: FontWeight.w600)),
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

  Widget _buildInfoRow(String label, String value,
      {String? subtitle, bool isLast = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        children: [
          SizedBox(
            width: 130,
            child: Text(label, style: TextStyle(fontSize: 13, color: Colors.grey.shade500)),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(value,
                    textAlign: TextAlign.end,
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                if (subtitle != null) ...[
                  const SizedBox(height: 2),
                  Text(subtitle, style: TextStyle(fontSize: 11, color: Colors.grey.shade400)),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDivider() =>
      Divider(height: 1, indent: 16, endIndent: 16, color: Colors.grey.shade100);

  Widget _buildEditProfilPanel() {
    final screenHeight = MediaQuery.of(context).size.height;
    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: screenHeight * 0.85),
      child: Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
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
              const SizedBox(height: 20),
              const Text('Ubah Info Profil',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 20),
              _buildInputLabel('Nama Lengkap'),
              const SizedBox(height: 6),
              TextField(controller: _nameCtrl, decoration: _inputDecoration('Masukkan nama lengkap')),
              const SizedBox(height: 16),
              _buildInputLabel('Nomor Telepon'),
              const SizedBox(height: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                decoration: BoxDecoration(
                  border: Border.all(color: Colors.grey.shade300),
                  borderRadius: BorderRadius.circular(10),
                  color: Colors.grey.shade50,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(formatPhoneLocal(_whatsapp),
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500, color: Colors.black87)),
                    const SizedBox(height: 6),
                    Text('Tidak bisa diubah', style: TextStyle(fontSize: 11, color: Colors.grey.shade400)),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              _buildInputLabel('Jenis Kelamin'),
              const SizedBox(height: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                decoration: BoxDecoration(
                  border: Border.all(color: Colors.grey.shade300),
                  borderRadius: BorderRadius.circular(10),
                  color: Colors.grey.shade50,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(_jenisKelamin,
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500, color: Colors.black87)),
                    const SizedBox(height: 6),
                    Text('Tidak bisa diubah', style: TextStyle(fontSize: 11, color: Colors.grey.shade400)),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              _buildInputLabel('Status Pernikahan'),
              const SizedBox(height: 6),
              DropdownButtonFormField<String>(
                value: _selectedStatus,
                decoration: _inputDecoration('Pilih status pernikahan'),
                items: ['Belum menikah', 'Sudah menikah', 'Cerai']
                    .map((s) => DropdownMenuItem(value: s, child: Text(s)))
                    .toList(),
                onChanged: (val) => setState(() => _selectedStatus = val),
              ),
              const SizedBox(height: 16),
              _buildInputLabel('Email'),
              const SizedBox(height: 6),
              TextField(
                controller: _emailCtrl,
                keyboardType: TextInputType.emailAddress,
                decoration: _inputDecoration('Masukkan email baru'),
              ),
              const SizedBox(height: 16),
              _buildInputLabel('Password'),
              const SizedBox(height: 6),
              TextField(
                controller: _emailChangePasswordCtrl,
                obscureText: true,
                decoration: _inputDecoration('Masukkan password'),
              ),
              const SizedBox(height: 28),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _saveProfil,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryGreen,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    elevation: 0,
                  ),
                  child: const Text('Simpan',
                      style: TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
