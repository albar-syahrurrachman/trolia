import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/alamat_model.dart';
import '../../providers/alamat_provider.dart';
import '../../helpers/notification_helper.dart';
import 'pilih_lokasi_map_screen.dart';

class TambahEditAlamatPage extends StatefulWidget {
  final AlamatModel? alamatToEdit;

  const TambahEditAlamatPage({
    Key? key,
    this.alamatToEdit,
  }) : super(key: key);

  @override
  State<TambahEditAlamatPage> createState() => _TambahEditAlamatPageState();
}

class _TambahEditAlamatPageState extends State<TambahEditAlamatPage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);
  static Color darkGreen = Color(0xFF1A6B17);
  static Color lightGreenBg = Color(0xFFE8F5E9);
  static Color inputFill = Color(0xFFF7FAF7);
  static Color labelColor = Color(0xFF1E1E1E);
  static Color subtitleColor = Color(0xFF8A8A8A);

  final _labelController = TextEditingController();
  final _namaController = TextEditingController();
  final _whatsappController = TextEditingController();
  final _alamatController = TextEditingController();
  final _formKey = GlobalKey<FormState>();

  String _selectedLabel = 'Rumah';
  bool _isUtama = false;
  bool _isLoading = false;
  bool _showCustomLabel = false;
  double? _latitude;
  double? _longitude;
  String? _lokasiTerpilihText;

  @override
  void initState() {
    super.initState();
    if (widget.alamatToEdit != null) {
      _initializeEditMode();
    } else {
      // Jika tambah alamat baru dan belum ada alamat sama sekali,
      // otomatis jadikan utama
      WidgetsBinding.instance.addPostFrameCallback((_) {
        final provider = Provider.of<AlamatProvider>(context, listen: false);
        if (provider.daftarAlamat.isEmpty) {
          setState(() => _isUtama = true);
        }
      });
    }
  }

  void _initializeEditMode() {
    final alamat = widget.alamatToEdit!;
    _namaController.text = alamat.namaPenerima;
    _whatsappController.text = alamat.nomorWhatsapp;
    _alamatController.text = LocationHelper.removePlusCodes(
      alamat.alamatLengkap,
    );
    _isUtama = alamat.isUtama;
    _latitude = alamat.latitude;
    _longitude = alamat.longitude;

    if (['Rumah', 'Kantor'].contains(alamat.label)) {
      _selectedLabel = alamat.label;
      _showCustomLabel = false;
    } else {
      _selectedLabel = 'Lainnya';
      _labelController.text = alamat.label;
      _showCustomLabel = true;
    }
  }

  @override
  void dispose() {
    _labelController.dispose();
    _namaController.dispose();
    _whatsappController.dispose();
    _alamatController.dispose();
    super.dispose();
  }

  String? _validateNama(String? value) {
    final v = value?.trim() ?? '';
    if (v.isEmpty) return 'Nama penerima harus diisi';
    if (v.length < 3) return 'Nama penerima minimal 3 karakter';
    return null;
  }

  String? _validateWhatsapp(String? value) {
    final v = value?.trim() ?? '';
    if (v.isEmpty) return 'Nomor WhatsApp harus diisi';
    if (!RegExp(r'^08[0-9]{8,11}$').hasMatch(v)) {
      return 'Format tidak valid (contoh: 08xxxxxxxxxx)';
    }
    return null;
  }

  String? _validateAlamat(String? value) {
    final v = value?.trim() ?? '';
    if (v.isEmpty) return 'Alamat lengkap harus diisi';
    if (v.length < 10) return 'Alamat terlalu singkat';
    return null;
  }

  String? _validateCustomLabel(String? value) {
    if (!_showCustomLabel) return null;
    final v = value?.trim() ?? '';
    if (v.isEmpty) return 'Label tidak boleh kosong';
    return null;
  }

  Future<void> _bukaPetaPilihLokasi() async {
    final result = await Navigator.push<Map<dynamic, dynamic>>(
      context,
      MaterialPageRoute(
        builder: (_) => PilihLokasiMapScreen(
          initialLatitude: _latitude,
          initialLongitude: _longitude,
        ),
      ),
    );

    if (result != null && mounted) {
      setState(() {
        _latitude = result['latitude'] is num ? (result['latitude'] as num).toDouble() : null;
        _longitude = result['longitude'] is num ? (result['longitude'] as num).toDouble() : null;
        _lokasiTerpilihText = result['alamat']?.toString();

        // Auto-isi field Alamat Lengkap dengan hasil dari peta,
        // tapi tetap bisa diedit manual oleh user setelahnya.
        final alamatDariPeta = result['alamat']?.toString();
        if (alamatDariPeta != null && alamatDariPeta.isNotEmpty) {
          _alamatController.text = alamatDariPeta;
        }
      });
    }
  }

  Future<void> _handleSave() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    try {
      final provider = Provider.of<AlamatProvider>(context, listen: false);
      final label = _showCustomLabel ? _labelController.text.trim() : _selectedLabel;

      // DEBUG: Log what's being sent
      print('=== DEBUG: Saving Alamat ===');
      print('Label: $label');
      print('Nama Penerima: ${_namaController.text.trim()}');
      print('Nomor WhatsApp: ${_whatsappController.text.trim()}');
      print('Alamat Lengkap: ${_alamatController.text.trim()}');
      print('Is Utama: $_isUtama');
      print('Is Edit Mode: ${widget.alamatToEdit != null}');
      print('============================');

      bool success;
      if (widget.alamatToEdit != null) {
        // Edit mode
        success = await provider.updateAlamat(
          widget.alamatToEdit!.id,
          label: label,
          namaPenerima: _namaController.text.trim(),
          nomorWhatsapp: _whatsappController.text.trim(),
          alamatLengkap: LocationHelper.removePlusCodes(
            _alamatController.text.trim(),
          ),
          isUtama: _isUtama,
          latitude: _latitude,
          longitude: _longitude,
        );
      } else {
        // Add mode
        success = await provider.tambahAlamat(
          label: label,
          namaPenerima: _namaController.text.trim(),
          nomorWhatsapp: _whatsappController.text.trim(),
          alamatLengkap: LocationHelper.removePlusCodes(
            _alamatController.text.trim(),
          ),
          isUtama: _isUtama,
          latitude: _latitude,
          longitude: _longitude,
        );
      }

      if (success) {
        if (mounted) {
          NotificationHelper.showSuccess(
            widget.alamatToEdit != null
                ? 'Alamat berhasil diperbarui'
                : 'Alamat berhasil ditambahkan',
          );
          Navigator.pop(context);
        }
      } else {
        final error = provider.errorMessage ?? 'Terjadi kesalahan saat menyimpan';
        if (mounted) {
          NotificationHelper.showError(error);
          setState(() => _isLoading = false);
        }
      }
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Terjadi kesalahan: $e');
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final isEditMode = widget.alamatToEdit != null;
    final provider = Provider.of<AlamatProvider>(context, listen: false);
    final jumlahAlamat = provider.daftarAlamat.length;
    // Sembunyikan checkbox jika:
    // - Edit mode + hanya 1 alamat (tidak boleh unset utama)
    // - Edit mode + alamat ini adalah satu-satunya + sudah utama
    final isOnlyAddress = isEditMode && jumlahAlamat == 1;
    final hideCheckbox = isOnlyAddress;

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
          isEditMode ? 'Edit Alamat' : 'Tambah Alamat Baru',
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
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.wp(context, 4.3),
            // Safe-area bawah supaya tombol Simpan Alamat tidak mepet ke
            // gesture-nav bar.
            ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
          ),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildLabel('Jenis Alamat'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                _buildLabelDropdown(),
                if (_showCustomLabel) ...[
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  _buildLabel('Label Custom'),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                  _buildTextField(
                    controller: _labelController,
                    hint: 'Misal: Rumah Orang Tua',
                    icon: Icons.label_outline_rounded,
                    validator: _validateCustomLabel,
                  ),
                ],
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                _buildLabel('Nama Penerima'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                _buildTextField(
                  controller: _namaController,
                  hint: 'Masukkan nama penerima',
                  icon: Icons.person_outline_rounded,
                  validator: _validateNama,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                _buildLabel('Nomor WhatsApp'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                _buildTextField(
                  controller: _whatsappController,
                  hint: '08xxxxxxxxxx',
                  icon: Icons.smartphone_rounded,
                  keyboardType: TextInputType.phone,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  validator: _validateWhatsapp,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                _buildLabel('Lokasi di Peta'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                InkWell(
                  onTap: _bukaPetaPilihLokasi,
                  child: Container(
                    padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7), vertical: ResponsiveHelper.hp(context, 1.7)),
                    decoration: BoxDecoration(
                      color: inputFill,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.grey.shade200, width: 1),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          _latitude == null ? Icons.location_on_outlined : Icons.location_on,
                          color: _latitude == null ? Colors.grey : primaryGreen,
                          size: ResponsiveHelper.sp(context, 20),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                        Expanded(
                          child: Text(
                            _latitude == null
                                ? 'Tap untuk pilih lokasi di peta'
                                : (_lokasiTerpilihText ?? 'Lokasi telah dipilih'),
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 13.5),
                              color: _latitude == null ? Colors.grey.shade600 : labelColor,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                _buildLabel('Alamat Lengkap'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                _buildTextField(
                  controller: _alamatController,
                  hint: 'Tambahkan detail: nomor rumah, patokan, dll',
                  icon: Icons.location_on_outlined,
                  maxLines: 4,
                  validator: _validateAlamat,
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                if (!hideCheckbox) _buildCheckbox(),
                if (hideCheckbox) _buildCheckboxLocked(),
                SizedBox(height: ResponsiveHelper.hp(context, 3.4)),
                _buildSaveButton(),
                SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              ],
            ),
          ),
        ),
          ),
        ),
      ),
      ),
    );
  }

  Widget _buildLabel(String label) {
    return Text(
      label,
      style: TextStyle(
        fontSize: ResponsiveHelper.sp(context, 13),
        fontWeight: FontWeight.w700,
        color: labelColor,
        letterSpacing: 0.1,
      ),
    );
  }

  Widget _buildLabelDropdown() {
    return Container(
      decoration: BoxDecoration(
        color: inputFill,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200, width: 1),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: _selectedLabel,
          isExpanded: true,
          borderRadius: BorderRadius.circular(12),
          padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7)),
          dropdownColor: Colors.white,
          elevation: 2,
          icon: Icon(Icons.keyboard_arrow_down_rounded, color: primaryGreen),
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 14),
            color: labelColor,
            fontWeight: FontWeight.w500,
          ),
          items: [
            DropdownMenuItem(
              value: 'Rumah',
              child: Row(
                children: [
                  Icon(Icons.home_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Text('Rumah'),
                ],
              ),
            ),
            DropdownMenuItem(
              value: 'Kantor',
              child: Row(
                children: [
                  Icon(Icons.business_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Text('Kantor'),
                ],
              ),
            ),
            DropdownMenuItem(
              value: 'Lainnya',
              child: Row(
                children: [
                  Icon(Icons.more_horiz_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Text('Lainnya'),
                ],
              ),
            ),
          ],
          onChanged: (value) {
            if (value != null) {
              setState(() {
                _selectedLabel = value;
                _showCustomLabel = value == 'Lainnya';
                if (!_showCustomLabel) {
                  _labelController.clear();
                }
              });
            }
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
    int maxLines = 1,
    String? Function(String?)? validator,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      inputFormatters: inputFormatters,
      maxLines: maxLines,
      minLines: maxLines == 1 ? 1 : maxLines,
      style: TextStyle(
        fontSize: ResponsiveHelper.sp(context, 13.5),
        color: labelColor,
        fontWeight: FontWeight.w500,
      ),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: TextStyle(
          color: Colors.grey.shade400,
          fontSize: ResponsiveHelper.sp(context, 12.5),
          fontWeight: FontWeight.w400,
        ),
        prefixIcon: maxLines == 1
            ? Padding(
                padding: EdgeInsets.only(left: ResponsiveHelper.wp(context, 3.7), right: ResponsiveHelper.wp(context, 2.7)),
                child: Icon(icon, color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
              )
            : null,
        prefixIconConstraints: BoxConstraints(minWidth: 0, minHeight: 0),
        filled: true,
        fillColor: inputFill,
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: primaryGreen, width: 1.8),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Color(0xFFE53935), width: 1.2),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Color(0xFFE53935), width: 1.8),
        ),
        errorStyle: TextStyle(color: Color(0xFFE53935), fontSize: ResponsiveHelper.sp(context, 11)),
        contentPadding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7), vertical: ResponsiveHelper.hp(context, 1.5)),
        isDense: true,
      ),
      validator: validator,
    );
  }

  Widget _buildCheckbox() {
    return GestureDetector(
      onTap: () => setState(() => _isUtama = !_isUtama),
      child: Container(
        padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2), vertical: ResponsiveHelper.hp(context, 1.2)),
        decoration: BoxDecoration(
          color: _isUtama ? lightGreenBg : Color(0xFFF8F8F8),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: _isUtama ? Color(0xFFA5D6A7) : Colors.grey.shade200,
            width: 1,
          ),
        ),
        child: Row(
          children: [
            SizedBox(
              width: ResponsiveHelper.wp(context, 5.3).clamp(14.0, 28.0),
              height: ResponsiveHelper.wp(context, 5.3).clamp(14.0, 28.0),
              child: Checkbox(
                value: _isUtama,
                activeColor: primaryGreen,
                materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(5)),
                side: BorderSide(
                  color: _isUtama ? primaryGreen : Colors.grey.shade400,
                  width: 1.5,
                ),
                onChanged: (val) => setState(() => _isUtama = val ?? false),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Jadikan Alamat Utama',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w600,
                      color: labelColor,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                  Text(
                    'Alamat ini akan digunakan sebagai pilihan default',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11),
                      color: Colors.grey.shade600,
                      height: 1.3,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCheckboxLocked() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2), vertical: ResponsiveHelper.hp(context, 1.2)),
      decoration: BoxDecoration(
        color: Color(0xFFE8F5E9),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Color(0xFFA5D6A7), width: 1),
      ),
      child: Row(
        children: [
          SizedBox(
            width: ResponsiveHelper.wp(context, 5.3).clamp(14.0, 28.0),
              height: ResponsiveHelper.wp(context, 5.3).clamp(14.0, 28.0),
            child: Checkbox(
              value: true,
              activeColor: Color(0xFF2A8A26),
              materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(5)),
              side: BorderSide(color: Color(0xFF2A8A26), width: 1.5),
              onChanged: null, // disabled — tidak bisa diubah
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Alamat Utama',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1E1E1E),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                Text(
                  'Tambahkan alamat lain untuk mengubah alamat utama',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 11),
                    color: Colors.grey.shade600,
                    height: 1.3,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSaveButton() {
    return SizedBox(
      width: double.infinity,
      height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
      child: ElevatedButton(
        onPressed: _isLoading ? null : _handleSave,
        style: ElevatedButton.styleFrom(
          backgroundColor: primaryGreen,
          disabledBackgroundColor: Colors.grey.shade200,
          shadowColor: primaryGreen.withOpacity(0.3),
          elevation: 3,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
        child: _isLoading
            ? SizedBox(
                height: 22,
                width: 22,
                child: CircularProgressIndicator(
                  strokeWidth: 2.5,
                  valueColor: AlwaysStoppedAnimation(Colors.white),
                ),
              )
            : Text(
                widget.alamatToEdit != null ? 'Perbarui Alamat' : 'Simpan Alamat',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 15),
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                  letterSpacing: 0.2,
                ),
              ),
      ),
    );
  }
}