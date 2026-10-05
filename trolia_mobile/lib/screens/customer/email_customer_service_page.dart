import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';
import 'package:url_launcher/url_launcher.dart';
import 'dart:convert';
import 'package:http/http.dart' as http;
import '../../services/storage_service.dart';
import '../../services/profile_service.dart';
import '../../utils/constants.dart';
import '../../utils/phone_formatter.dart';
import '../../helpers/notification_helper.dart';

class EmailCustomerServicePage extends StatefulWidget {
  const EmailCustomerServicePage({Key? key}) : super(key: key);

  @override
  State<EmailCustomerServicePage> createState() =>
      _EmailCustomerServicePageState();
}

class _EmailCustomerServicePageState extends State<EmailCustomerServicePage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);
  static String _targetEmail = 'coglinetech@gmail.com';

  final StorageService _storageService = StorageService();
  final ProfileService _profileService = ProfileService();
  final TextEditingController _pesanController = TextEditingController();

  String _nama = '';
  String _email = '';
  String _noHp = '';
  bool _isLoading = true;
  bool _isSending = false;

  @override
  void initState() {
    super.initState();
    _loadUserData();
  }

  @override
  void dispose() {
    _pesanController.dispose();
    super.dispose();
  }

  Future<void> _loadUserData() async {
    try {
      final token = await _storageService.getToken();
      final nama = await _storageService.getUsername();
      final email = await _storageService.getEmail();

      String noHp = '';
      if (token != null) {
        final result = await _profileService.getProfile(token);
        if (result['statusCode'] == 200 && result['data'] != null) {
          final data = result['data'] as Map;
          noHp = data['whatsapp']?.toString() ??
              data['phone']?.toString() ??
              data['no_hp']?.toString() ??
              '';
        }
      }

      setState(() {
        _nama = nama ?? '';
        _email = email ?? '';
        _noHp = noHp;
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _kirimEmail() async {
    if (_pesanController.text.trim().isEmpty) {
      NotificationHelper.showError('Pesan tidak boleh kosong');
      return;
    }

    setState(() => _isSending = true);

    try {
      final token = await _storageService.getToken();
      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/customer-service/send-email'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: jsonEncode({
          'nama': _nama,
          'no_hp': _noHp,
          'email': _email,
          'pesan': _pesanController.text.trim(),
        }),
      );

      final data = jsonDecode(response.body);

      if (mounted) {
        if (response.statusCode == 200 && data['success'] == true) {
          _pesanController.clear();
          NotificationHelper.showSuccess('Pesan berhasil dikirim!');
        } else {
          NotificationHelper.showError(data['message'] ?? 'Gagal mengirim pesan');
        }
      }
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Terjadi kesalahan, coba lagi');
      }
    }

    setState(() => _isSending = false);
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem sekarang menyesuaikan warna background halaman
    // ini (kBgGrey), bukan abu-abu default OS.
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
          'Email',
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
      // FIX: Align(topCenter) — bukan Center — supaya konten tetap nempel
      // di atas, bukan ngambang di tengah layar.
      body: Align(
        alignment: Alignment.topCenter,
        child: ConstrainedBox(
          constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
          child: _isLoading
          ? Center(
              child: CircularProgressIndicator(color: primaryGreen),
            )
          : SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.wp(context, 4.3),
                // Safe-area bawah, otomatis menyesuaikan jenis navigasi
                // device (gesture ATAU tombol).
                ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Form Card
                  Container(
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
                    padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Nama Lengkap
                        _buildReadOnlyField(
                          label: 'Nama Lengkap',
                          value: _nama,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                        // Nomor HP
                        _buildReadOnlyField(
                          label: 'Nomor HP',
                          value: formatPhoneLocal(_noHp),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                        // Email
                        _buildReadOnlyField(
                          label: 'E-mail',
                          value: _email,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                        // Pesan
                        Text(
                          'Pesan',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade500,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                        Container(
                          decoration: BoxDecoration(
                            border: Border(
                              bottom: BorderSide(
                                  color: Colors.grey.shade300, width: 1),
                            ),
                          ),
                          child: TextField(
                            controller: _pesanController,
                            maxLines: 4,
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
                            decoration: InputDecoration(
                              hintText: 'Masukkan pesan Anda',
                              hintStyle: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade400),
                              border: InputBorder.none,
                              contentPadding:
                                  EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.0)),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                  // Tombol Kirim
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: _isSending ? null : _kirimEmail,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: primaryGreen,
                        elevation: 0,
                        padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.7)),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      child: _isSending
                          ? SizedBox(
                              width: ResponsiveHelper.wp(context, 5.3).clamp(14.0, 28.0),
              height: ResponsiveHelper.wp(context, 5.3).clamp(14.0, 28.0),
                              child: CircularProgressIndicator(
                                color: Colors.white,
                                strokeWidth: 2,
                              ),
                            )
                          : Text(
                              'Kirim',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: ResponsiveHelper.sp(context, 14),
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                    ),
                  ),

                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                  // Info Email Tujuan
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
                          'E-mail',
                          style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w600),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                        Text(
                          _targetEmail,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            color: primaryGreen,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),

                  SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
                ],
              ),
            ),
        ),
      ),
      ),
    );
  }

  Widget _buildReadOnlyField({required String label, required String value}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade500),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
        Container(
          width: double.infinity,
          padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.0)),
          decoration: BoxDecoration(
            border: Border(
              bottom: BorderSide(color: Colors.grey.shade300, width: 1),
            ),
          ),
          child: Text(
            value,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade700),
          ),
        ),
      ],
    );
  }
}