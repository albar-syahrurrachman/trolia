import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/alamat_model.dart';
import '../../models/pesanan_model.dart';
import '../../models/toko_model.dart';
import '../../providers/alamat_provider.dart';
import '../../providers/cart_provider.dart';
import '../../services/ongkir_service.dart';
import '../../services/pesanan_service.dart';
import '../../services/storage_service.dart';
import '../../utils/constants.dart';
import 'customer_home_screen.dart';
import 'tambah_edit_alamat_page.dart';

class CheckoutScreen extends StatefulWidget {
  final List<CartItem> selectedItems;
  const CheckoutScreen({Key? key, required this.selectedItems})
    : super(key: key);

  static bool shouldShowShippingRow(String metodePengiriman) {
    return metodePengiriman == 'delivery';
  }

  static double calculateTotalPembayaran({
    required double subtotal,
    required String metodePengiriman,
    double? ongkir,
  }) {
    final biayaOngkir = metodePengiriman == 'pickup' ? 0.0 : (ongkir ?? 0.0);
    return subtotal + biayaOngkir;
  }

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final TextEditingController _catatanController = TextEditingController();
  final TextEditingController _voucherController = TextEditingController();
  final StorageService _storageService = StorageService();

  AlamatModel? _selectedAlamat;
  double? _ongkir;
  bool _isLoadingOngkir = false;
  String? _ongkirError;
  bool _isLoading = false;
  String _metodePengiriman = 'delivery';
  String? _kodeVoucherTerpasang;
  int _diskonVoucher = 0;
  String? _voucherKeterangan;
  bool _isCekVoucherLoading = false;
  String? _voucherError;

  // ── State untuk Metode Pembayaran (digabung dari BayarSekarangScreen) ─────
  String _metodePembayaran = '';
  bool _isLoadingRekening = true;
  String? _rekeningError;
  List<dynamic> _rekenings = [];
  File? _selectedImage;
  TokoModel? _toko;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = Provider.of<AlamatProvider>(context, listen: false);
      provider.fetchAlamat().then((_) {
        if (!mounted) return;
        final list = provider.daftarAlamat;
        if (list.isNotEmpty) {
          setState(() {
            _selectedAlamat = list.firstWhere(
              (a) => a.isUtama,
              orElse: () => list.first,
            );
          });
          // Hanya hitung ongkir jika metode pengiriman adalah 'delivery'.
          if (_metodePengiriman == 'delivery') {
            _hitungOngkirUntukAlamat(_selectedAlamat);
          } else {
            setState(() {
              _ongkir = 0.0;
              _ongkirError = null;
              _isLoadingOngkir = false;
            });
          }
        }
      });
    });
    _loadRekenings();
    _fetchToko();
  }

  @override
  void dispose() {
    _catatanController.dispose();
    _voucherController.dispose();
    super.dispose();
  }

  Future<void> _fetchToko() async {
    try {
      final response = await http.get(Uri.parse('${Constants.baseUrl}/toko'));
      if (response.statusCode == 200) {
        final List data = json.decode(response.body);
        if (!mounted) return;
        setState(() {
          _toko = data.isNotEmpty
              ? TokoModel.fromJson(Map<String, dynamic>.from(data.first as Map))
              : null;
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _toko = null;
      });
    }
  }

  bool get _isLuarJamOperasional {
    if (_toko?.jamBuka == null || _toko?.jamTutup == null) return false;

    final now = TimeOfDay.now();
    final nowMinutes = now.hour * 60 + now.minute;

    final bukaParts = _toko!.jamBuka!.split(':');
    final tutupParts = _toko!.jamTutup!.split(':');
    final bukaMinutes = int.parse(bukaParts[0]) * 60 + int.parse(bukaParts[1]);
    final tutupMinutes =
        int.parse(tutupParts[0]) * 60 + int.parse(tutupParts[1]);

    return nowMinutes < bukaMinutes || nowMinutes >= tutupMinutes;
  }

  String get _hariProsesLabel {
    if (_toko?.jamTutup == null) return 'hari ini';

    final now = TimeOfDay.now();
    final nowMinutes = now.hour * 60 + now.minute;
    final tutupParts = _toko!.jamTutup!.split(':');
    final tutupMinutes =
        int.parse(tutupParts[0]) * 60 + int.parse(tutupParts[1]);

    return nowMinutes >= tutupMinutes ? 'besok' : 'hari ini';
  }

  Future<void> _loadRekenings() async {
    setState(() {
      _isLoadingRekening = true;
      _rekeningError = null;
    });
    try {
      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        throw Exception('Token tidak ditemukan');
      }
      final rekenings = await PesananService.getRekeningTujuan(token);
      setState(() {
        _rekenings = rekenings;
      });
    } catch (e) {
      setState(() {
        _rekeningError = 'Gagal memuat rekening tujuan: $e';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoadingRekening = false;
        });
      }
    }
  }

  Future<void> _hitungOngkirUntukAlamat(AlamatModel? alamat) async {
    if (alamat == null || alamat.latitude == null || alamat.longitude == null) {
      if (!mounted) return;
      setState(() {
        _ongkir = null;
        _ongkirError =
            'Alamat belum memiliki titik lokasi. Silakan pilih ulang lokasi di peta pada halaman alamat.';
      });
      return;
    }

    if (!mounted) return;
    setState(() {
      _isLoadingOngkir = true;
      _ongkirError = null;
    });

    try {
      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        if (!mounted) return;
        setState(() {
          _ongkir = null;
          _ongkirError = 'Token tidak tersedia';
          _isLoadingOngkir = false;
        });
        return;
      }

      final result = await OngkirService.hitungOngkir(
        token,
        latitude: alamat.latitude!,
        longitude: alamat.longitude!,
      );

      if (!mounted) return;
      if (result['success'] == true) {
        setState(() {
          _ongkir = (result['ongkir'] as num).toDouble();
          _ongkirError = null;
        });
      } else {
        setState(() {
          _ongkir = null;
          _ongkirError =
              result['message']?.toString() ?? 'Gagal menghitung ongkir';
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _ongkir = null;
        _ongkirError = 'Terjadi kesalahan: $e';
      });
    } finally {
      if (!mounted) return;
      setState(() {
        _isLoadingOngkir = false;
      });
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  double get _totalHarga =>
      widget.selectedItems.fold(0, (sum, e) => sum + e.subtotal);

  double get _totalPembayaran {
    final subtotalDenganOngkir =
        _totalHarga +
        (_metodePengiriman == 'delivery' ? (_ongkir ?? 0.0) : 0.0);
    return (subtotalDenganOngkir - _diskonVoucher).clamp(0.0, double.infinity);
  }

  IconData _getIconForLabel(String label) {
    switch (label.toLowerCase()) {
      case 'rumah':
        return Icons.home_rounded;
      case 'kantor':
        return Icons.business_rounded;
      default:
        return Icons.location_on_rounded;
    }
  }

  Future<void> _terapkanVoucher({
    String? kodeOverride,
    bool isAutoRevalidate = false,
  }) async {
    final kode = (kodeOverride ?? _voucherController.text).trim();
    if (kode.isEmpty) {
      setState(() {
        _voucherError = 'Masukkan kode voucher terlebih dahulu';
      });
      return;
    }

    setState(() {
      _isCekVoucherLoading = true;
      _voucherError = null;
    });

    try {
      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        throw Exception('Token tidak tersedia');
      }

      final items = widget.selectedItems
          .map(
            (e) => {
              'barang_id': e.barang.id,
              'harga': e.barang.harga,
              'qty': e.qty,
            },
          )
          .toList();

      final response = await PesananService.cekVoucher(
        token,
        kode: kode,
        metodePengiriman: _metodePengiriman,
        subtotalProduk: _totalHarga,
        ongkir: _metodePengiriman == 'delivery' ? (_ongkir ?? 0.0) : 0.0,
        items: items,
      );

      if (response['success'] == true) {
        setState(() {
          _voucherController.text = kode;
          _kodeVoucherTerpasang = kode;
          _diskonVoucher = (response['data']['diskon'] as num).toInt();
          _voucherKeterangan = response['data']['keterangan']?.toString();
          _voucherError = null;
        });
      } else {
        final message =
            response['message']?.toString() ?? 'Voucher tidak valid';
        if (isAutoRevalidate && kode.isNotEmpty) {
          NotificationHelper.showWarning(
            'Voucher $kode tidak berlaku untuk metode pengiriman ini, otomatis dihapus.',
          );
        }

        setState(() {
          _kodeVoucherTerpasang = null;
          _diskonVoucher = 0;
          _voucherKeterangan = null;
          _voucherError = message;
          if (isAutoRevalidate) {
            _voucherController.clear();
          }
        });
      }
    } catch (e) {
      setState(() {
        _kodeVoucherTerpasang = null;
        _diskonVoucher = 0;
        _voucherKeterangan = null;
        _voucherError = 'Gagal memeriksa voucher: $e';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isCekVoucherLoading = false;
        });
      }
    }
  }

  void _hapusVoucher() {
    setState(() {
      _kodeVoucherTerpasang = null;
      _diskonVoucher = 0;
      _voucherKeterangan = null;
      _voucherError = null;
      _voucherController.clear();
    });
  }

  Future<void> _pickImage() async {
    try {
      final picker = ImagePicker();
      final picked = await picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 50,
      );
      if (picked != null) {
        setState(() {
          _selectedImage = File(picked.path);
        });
      }
    } catch (e) {
      NotificationHelper.showError('Gagal memilih gambar: $e');
    }
  }

  Future<void> _pickPaymentProofImage(ImageSource source) async {
    try {
      final picker = ImagePicker();
      final picked = await picker.pickImage(source: source, imageQuality: 50);
      if (picked != null) {
        setState(() {
          _selectedImage = File(picked.path);
        });
        if (Navigator.canPop(context)) {
          Navigator.pop(context);
        }
      }
    } catch (e) {
      NotificationHelper.showError('Gagal mengambil gambar: $e');
    }
  }

  void _showPaymentProofPickerSheet() {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (_) => Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        child: SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: Colors.grey.shade300,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text(
                'Pilih Sumber Foto',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 15),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.8)),
              ListTile(
                leading: Icon(Icons.camera_alt_rounded, color: primaryGreen),
                title: Text('Ambil dari Kamera'),
                onTap: () => _pickPaymentProofImage(ImageSource.camera),
              ),
              ListTile(
                leading: Icon(Icons.photo_library_rounded, color: primaryGreen),
                title: Text('Pilih dari Galeri'),
                onTap: () => _pickPaymentProofImage(ImageSource.gallery),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _clearPaymentProof() {
    setState(() {
      _selectedImage = null;
    });
  }

  void _copyToClipboard(String text) {
    Clipboard.setData(ClipboardData(text: text));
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
          backgroundColor: primaryGreen,
          elevation: 0,
          leading: IconButton(
            icon: Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => Navigator.of(context).pop(),
          ),
          title: Text(
            'Buat Pesanan',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: Column(
              children: [
                Expanded(
                  child: ListView(
                    padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                    children: [
                      _buildMetodePengirimanSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildAlamatSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildProdukSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildCatatanSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildVoucherSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildMetodePembayaranSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      if (_isLuarJamOperasional) _buildJamOperasionalBanner(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildRingkasanSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    ],
                  ),
                ),
                _buildBottomBar(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ── Metode Pengiriman ─────────────────────────────────────────────────────
  Widget _buildMetodePengirimanSection() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Metode Pembelian',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 13),
              fontWeight: FontWeight.w700,
              color: Color(0xFF1E1E1E),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          Row(
            children: [
              _metodeCard(
                icon: Icons.delivery_dining_rounded,
                label: 'Kirim ke Rumah',
                value: 'delivery',
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              _metodeCard(
                icon: Icons.store_rounded,
                label: 'Ambil di Toko',
                value: 'pickup',
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _metodeCard({
    required IconData icon,
    required String label,
    required String value,
  }) {
    final isActive = _metodePengiriman == value;
    final isDeliveryLocked = _metodePembayaran == 'cash' && value == 'delivery';

    return Expanded(
      child: GestureDetector(
        onTap: isDeliveryLocked
            ? null
            : () async {
                setState(() {
                  _metodePengiriman = value;

                  if (value == 'delivery' && _metodePembayaran == 'cash') {
                    _metodePembayaran = '';
                  }

                  if (value == 'pickup' && _metodePembayaran == 'cash') {
                    _metodePembayaran = '';
                  }

                  if (value == 'pickup') {
                    _ongkir = 0.0;
                    _ongkirError = null;
                    _isLoadingOngkir = false;
                  }
                });

                if (value == 'delivery' && _selectedAlamat != null) {
                  await _hitungOngkirUntukAlamat(_selectedAlamat);
                }

                if (_kodeVoucherTerpasang != null) {
                  await _terapkanVoucher(
                    kodeOverride: _kodeVoucherTerpasang,
                    isAutoRevalidate: true,
                  );
                }
              },
        child: AnimatedContainer(
          duration: Duration(milliseconds: 150),
          padding: EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 2.7),
            vertical: ResponsiveHelper.hp(context, 1.5),
          ),
          decoration: BoxDecoration(
            color: isDeliveryLocked
                ? Colors.grey.shade100
                : (isActive
                      ? primaryGreen.withOpacity(0.07)
                      : Colors.grey.shade50),
            borderRadius: BorderRadius.circular(10),
            border: Border.all(
              color: isDeliveryLocked
                  ? Colors.grey.shade300
                  : (isActive ? primaryGreen : Colors.grey.shade200),
              width: isActive ? 1.5 : 1,
            ),
          ),
          child: IgnorePointer(
            ignoring: isDeliveryLocked,
            child: Opacity(
              opacity: isDeliveryLocked ? 0.5 : 1,
              child: Row(
                children: [
                  Icon(
                    icon,
                    size: ResponsiveHelper.sp(context, 20),
                    color: isActive ? primaryGreen : Colors.grey.shade400,
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                  Expanded(
                    child: Text(
                      label,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        fontWeight: isActive
                            ? FontWeight.w700
                            : FontWeight.w500,
                        color: isActive ? primaryGreen : Colors.grey.shade600,
                      ),
                    ),
                  ),
                  if (isActive)
                    Icon(
                      Icons.check_circle_rounded,
                      size: ResponsiveHelper.sp(context, 16),
                      color: primaryGreen,
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  // ── Alamat Section ────────────────────────────────────────────────────────
  Widget _buildAlamatSection() {
    return Consumer<AlamatProvider>(
      builder: (context, provider, _) {
        if (provider.isLoading) {
          return Container(
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 5.3)),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Center(
              child: CircularProgressIndicator(color: primaryGreen),
            ),
          );
        }
        return Container(
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.grey.shade100),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.04),
                blurRadius: 8,
                offset: Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(
                    Icons.location_on_rounded,
                    color: primaryGreen,
                    size: ResponsiveHelper.sp(context, 18),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                  Text(
                    _metodePengiriman == 'delivery'
                        ? 'Alamat Pengiriman'
                        : 'Alamat Tersimpan',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w700,
                      color: Color(0xFF1E1E1E),
                    ),
                  ),
                  if (provider.daftarAlamat.isNotEmpty) ...[
                    Spacer(),
                    GestureDetector(
                      onTap: () => _showPilihAlamat(provider.daftarAlamat),
                      child: Text(
                        'Ganti',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          fontWeight: FontWeight.w600,
                          color: primaryGreen,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              provider.daftarAlamat.isEmpty
                  ? _buildAlamatKosong(provider)
                  : _selectedAlamat == null
                  ? GestureDetector(
                      onTap: () => _showPilihAlamat(provider.daftarAlamat),
                      child: Container(
                        width: double.infinity,
                        padding: EdgeInsets.symmetric(
                          horizontal: ResponsiveHelper.wp(context, 3.7),
                          vertical: ResponsiveHelper.hp(context, 1.7),
                        ),
                        decoration: BoxDecoration(
                          color: Color(0xFFF5F5F5),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: Colors.grey.shade200),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              Icons.add_location_alt_outlined,
                              color: Colors.grey.shade400,
                              size: ResponsiveHelper.sp(context, 20),
                            ),
                            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                            Text(
                              'Pilih alamat pengiriman',
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                color: Colors.grey.shade500,
                              ),
                            ),
                          ],
                        ),
                      ),
                    )
                  : _buildSelectedAlamatCard(_selectedAlamat!),
            ],
          ),
        );
      },
    );
  }

  Widget _buildAlamatKosong(AlamatProvider provider) {
    final errorMessage = provider.errorMessage;
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: const Color(0xFFF7FAF7),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFE0EFE0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                errorMessage == null
                    ? Icons.add_location_alt_outlined
                    : Icons.error_outline_rounded,
                color: errorMessage == null ? primaryGreen : Colors.orange,
                size: ResponsiveHelper.sp(context, 22),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      errorMessage == null
                          ? 'Belum ada alamat tersimpan'
                          : 'Alamat belum bisa dimuat',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w700,
                        color: const Color(0xFF1E1E1E),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                    Text(
                      errorMessage ??
                          'Tambahkan alamat agar kamu bisa melanjutkan pesanan.',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11.5),
                        color: Colors.grey.shade600,
                        height: 1.4,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          SizedBox(
            width: double.infinity,
            height: ResponsiveHelper.hp(context, 5.2).clamp(42.0, 50.0),
            child: ElevatedButton.icon(
              onPressed: () async {
                if (errorMessage != null) {
                  await provider.fetchAlamat();
                } else {
                  await _tambahAlamat();
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryGreen,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              icon: Icon(
                errorMessage == null
                    ? Icons.add_location_alt_outlined
                    : Icons.refresh_rounded,
                color: Colors.white,
                size: ResponsiveHelper.sp(context, 18),
              ),
              label: Text(
                errorMessage == null ? 'Tambah Alamat' : 'Coba Lagi',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _tambahAlamat() async {
    final provider = Provider.of<AlamatProvider>(context, listen: false);
    await Navigator.of(
      context,
    ).push(MaterialPageRoute(builder: (_) => const TambahEditAlamatPage()));
    if (!mounted) return;

    final success = await provider.fetchAlamat();
    if (!mounted) return;
    final alamatList = provider.daftarAlamat;
    if (!success || alamatList.isEmpty) {
      if (!success) {
        NotificationHelper.showError(
          provider.errorMessage ?? 'Gagal memuat alamat yang tersimpan',
        );
      }
      return;
    }

    final alamat = alamatList.firstWhere(
      (item) => item.isUtama,
      orElse: () => alamatList.first,
    );
    setState(() => _selectedAlamat = alamat);

    if (_metodePengiriman == 'delivery') {
      await _hitungOngkirUntukAlamat(alamat);
    }
  }

  Widget _buildSelectedAlamatCard(AlamatModel alamat) {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Color(0xFFE8F5E9),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Color(0xFFA5D6A7)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
            height: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
            decoration: BoxDecoration(
              color: primaryGreen,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(
              _getIconForLabel(alamat.label),
              color: Colors.white,
              size: ResponsiveHelper.sp(context, 18),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      alamat.label,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF1E1E1E),
                      ),
                    ),
                    if (alamat.isUtama) ...[
                      SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                      Container(
                        padding: EdgeInsets.symmetric(
                          horizontal: ResponsiveHelper.wp(context, 1.6),
                          vertical: ResponsiveHelper.hp(context, 0.1),
                        ),
                        decoration: BoxDecoration(
                          color: primaryGreen,
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          'Utama',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 9),
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                Text(
                  alamat.namaPenerima,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1E1E1E),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                Row(
                  children: [
                    Icon(
                      Icons.phone_rounded,
                      size: ResponsiveHelper.sp(context, 12),
                      color: Colors.grey.shade500,
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                    Text(
                      alamat.nomorWhatsapp,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11.5),
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                Text(
                  LocationHelper.removePlusCodes(alamat.alamatLengkap),
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 11.5),
                    color: Colors.grey.shade700,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ── Produk Section ────────────────────────────────────────────────────────
  Widget _buildProdukSection() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.shopping_bag_outlined,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Text(
                'Produk (${widget.selectedItems.length})',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          ...widget.selectedItems.map((item) => _buildItemRow(item)),
        ],
      ),
    );
  }

  Widget _buildItemRow(CartItem item) {
    return Padding(
      padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.2)),
      child: Row(
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: SizedBox(
              width: ResponsiveHelper.wp(context, 13.9).clamp(46.0, 60.0),
              height: ResponsiveHelper.wp(context, 13.9).clamp(46.0, 60.0),
              child: Container(
                color: Color(0xFFF7FAF7),
                child: item.barang.foto != null && item.barang.foto!.isNotEmpty
                    ? Image.network(
                        item.barang.foto!,
                        fit: BoxFit.cover,
                        errorBuilder: (_, __, ___) => Icon(
                          Icons.inventory_2_outlined,
                          size: ResponsiveHelper.sp(context, 20),
                          color: Colors.grey.shade300,
                        ),
                      )
                    : Icon(
                        Icons.inventory_2_outlined,
                        size: ResponsiveHelper.sp(context, 20),
                        color: Colors.grey.shade300,
                      ),
              ),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.barang.nama,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12.5),
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1E1E1E),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                Text(
                  '${item.qty} ${item.barang.satuan} × ${_formatRupiah(item.barang.harga)}',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 11.5),
                    color: Colors.grey.shade500,
                  ),
                ),
              ],
            ),
          ),
          Text(
            _formatRupiah(item.subtotal),
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 13),
              fontWeight: FontWeight.w700,
              color: primaryGreen,
            ),
          ),
        ],
      ),
    );
  }

  // ── Catatan Section ───────────────────────────────────────────────────────
  Widget _buildCatatanSection() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.notes_rounded,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Text(
                'Catatan (Opsional)',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          TextField(
            controller: _catatanController,
            maxLines: 3,
            maxLength: 200,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
            decoration: InputDecoration(
              hintText: 'Tambahkan catatan untuk pesanan ini...',
              hintStyle: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 12.5),
                color: Colors.grey.shade400,
              ),
              filled: true,
              fillColor: Color(0xFFF9F9F9),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: BorderSide(color: Colors.grey.shade200),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: BorderSide(color: Colors.grey.shade200),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: BorderSide(color: primaryGreen, width: 1.5),
              ),
              contentPadding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
              counterStyle: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 10),
                color: Colors.grey.shade400,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildVoucherSection() {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.confirmation_num_rounded,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Text(
                'Kode Voucher',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          if (_kodeVoucherTerpasang == null) ...[
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _voucherController,
                    enabled: !_isCekVoucherLoading,
                    inputFormatters: [
                      FilteringTextInputFormatter.allow(RegExp(r'[a-zA-Z0-9]')),
                      TextInputFormatter.withFunction((oldValue, newValue) {
                        return newValue.copyWith(
                          text: newValue.text.toUpperCase(),
                        );
                      }),
                    ],
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13),
                    ),
                    decoration: InputDecoration(
                      hintText: 'Masukkan kode voucher',
                      hintStyle: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12.5),
                        color: Colors.grey.shade400,
                      ),
                      filled: true,
                      fillColor: Color(0xFFF9F9F9),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: BorderSide(color: Colors.grey.shade200),
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: BorderSide(color: Colors.grey.shade200),
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: BorderSide(color: primaryGreen, width: 1.5),
                      ),
                      contentPadding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 3.2),
                        vertical: ResponsiveHelper.hp(context, 1.5),
                      ),
                    ),
                  ),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                SizedBox(
                  height: ResponsiveHelper.hp(context, 5.7).clamp(42.0, 54.0),
                  child: ElevatedButton(
                    onPressed: _isCekVoucherLoading ? null : _terapkanVoucher,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: primaryGreen,
                      disabledBackgroundColor: Colors.grey.shade300,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    child: _isCekVoucherLoading
                        ? SizedBox(
                            width: ResponsiveHelper.wp(
                              context,
                              4.8,
                            ).clamp(16.0, 26.0),
                            height: ResponsiveHelper.wp(
                              context,
                              4.8,
                            ).clamp(16.0, 26.0),
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : Text(
                            'Terapkan',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 12.5),
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                  ),
                ),
              ],
            ),
          ] else ...[
            Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
              decoration: BoxDecoration(
                color: Color(0xFFE8F5E9),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Color(0xFFA5D6A7)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _kodeVoucherTerpasang ?? '',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF1E1E1E),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                        Text(
                          _voucherKeterangan ?? 'Voucher aktif',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade700,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.4)),
                        Text(
                          'Diskon: -${_formatRupiah(_diskonVoucher.toDouble())}',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            fontWeight: FontWeight.w600,
                            color: primaryGreen,
                          ),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _hapusVoucher,
                    icon: Icon(Icons.close_rounded, color: Colors.grey),
                    tooltip: 'Hapus voucher',
                  ),
                ],
              ),
            ),
          ],
          if (_voucherError != null) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              _voucherError!,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: Colors.red,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ],
      ),
    );
  }

  // ── Metode Pembayaran Section (accordion, digabung dari BayarSekarangScreen) ──
  List<Map<String, dynamic>> get _paymentOptions {
    final options = [
      {
        'value': 'transfer',
        'icon': Icons.account_balance_rounded,
        'label': 'Transfer Manual',
        'subtitle': 'Upload bukti transfer setelah transaksi manual',
      },
      {
        'value': 'cod',
        'icon': Icons.payments_outlined,
        'label': 'COD (Bayar di Tempat)',
        'subtitle': 'Bayar tunai saat pesanan tiba',
      },
      {
        'value': 'cash',
        'icon': Icons.point_of_sale_rounded,
        'label': 'Cash (Tunai Langsung)',
        'subtitle': 'Bayar di kasir/outlet & wajib lampirkan Bukti pembayaran',
      },
    ];

    if (_metodePengiriman == 'delivery') {
      return options.where((option) => option['value'] != 'cash').toList();
    }

    return options;
  }

  Widget _buildMetodePembayaranSection() {
    final paymentOptions = _paymentOptions;

    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.payments_outlined,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Text(
                'Metode Pembayaran',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          ...List.generate(paymentOptions.length, (index) {
            final option = paymentOptions[index];
            final value = option['value'] as String;
            final card = _metodeBayarCard(
              value: value,
              icon: option['icon'] as IconData,
              label: option['label'] as String,
              subtitle: option['subtitle'] as String,
              onTap: value == 'cash'
                  ? () {
                      setState(() {
                        _metodePembayaran = 'cash';
                        _metodePengiriman = 'pickup';
                        _ongkir = 0.0;
                        _ongkirError = null;
                        _isLoadingOngkir = false;
                      });
                    }
                  : null,
            );

            if (index < paymentOptions.length - 1) {
              return Column(
                children: [
                  card,
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                ],
              );
            }

            return card;
          }),
          AnimatedSize(
            duration: Duration(milliseconds: 200),
            child: _metodePembayaran.isEmpty
                ? SizedBox.shrink()
                : Padding(
                    padding: EdgeInsets.only(
                      top: ResponsiveHelper.hp(context, 1.5),
                    ),
                    child: _buildDetailPembayaran(),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _metodeBayarCard({
    required String value,
    required IconData icon,
    required String label,
    required String subtitle,
    VoidCallback? onTap,
  }) {
    final isSelected = _metodePembayaran == value;
    return GestureDetector(
      onTap: onTap ?? () => setState(() => _metodePembayaran = value),
      child: AnimatedContainer(
        duration: Duration(milliseconds: 150),
        margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 0.0)),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
        decoration: BoxDecoration(
          color: isSelected
              ? primaryGreen.withOpacity(0.06)
              : Colors.grey.shade50,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected ? primaryGreen : Colors.grey.shade200,
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: Row(
          children: [
            Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
              decoration: BoxDecoration(
                color: isSelected
                    ? primaryGreen.withOpacity(0.1)
                    : Colors.grey.shade100,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                icon,
                color: isSelected ? primaryGreen : Colors.grey.shade500,
                size: ResponsiveHelper.sp(context, 20),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12.5),
                      fontWeight: FontWeight.w700,
                      color: isSelected
                          ? Color(0xFF1E1E1E)
                          : Colors.grey.shade700,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                  Text(
                    subtitle,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11),
                      color: Colors.grey.shade500,
                    ),
                  ),
                ],
              ),
            ),
            Container(
              width: ResponsiveHelper.wp(context, 4.8).clamp(16.0, 26.0),
              height: ResponsiveHelper.wp(context, 4.8).clamp(16.0, 26.0),
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(
                  color: isSelected ? primaryGreen : Colors.grey.shade300,
                  width: 2,
                ),
                color: isSelected ? primaryGreen : Colors.transparent,
              ),
              child: isSelected
                  ? Icon(
                      Icons.check_rounded,
                      color: Colors.white,
                      size: ResponsiveHelper.sp(context, 12),
                    )
                  : null,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDetailPembayaran() {
    if (_metodePembayaran == 'transfer') return _buildTransferManualDetail();
    if (_metodePembayaran == 'cod') return _buildCodInfo();
    if (_metodePembayaran == 'cash') return _buildCashInfo();
    return SizedBox.shrink();
  }

  Widget _buildTransferManualDetail() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: kBgGrey,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (_isLoadingRekening)
            Center(child: CircularProgressIndicator(color: primaryGreen))
          else if (_rekeningError != null)
            Text(_rekeningError!, style: TextStyle(color: Colors.red))
          else if (_rekenings.isEmpty)
            Text(
              'Belum ada rekening tujuan yang aktif.',
              style: TextStyle(color: Colors.grey.shade700),
            )
          else
            ..._rekenings.map((rekening) {
              final namaBank = (rekening['nama_bank'] ?? '-').toString();
              final nomor = rekening['nomor_rekening'] ?? '-';
              final atasNama = rekening['atas_nama'] ?? '-';
              final isBri = namaBank.trim().toUpperCase() == 'BRI';
              return Padding(
                padding: EdgeInsets.only(
                  bottom: ResponsiveHelper.hp(context, 1.2),
                ),
                child: Container(
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          isBri
                              ? Image.asset(
                                  'assets/images/bri.png',
                                  width: ResponsiveHelper.wp(
                                    context,
                                    5.9,
                                  ).clamp(16.0, 30.0),
                                  height: ResponsiveHelper.wp(
                                    context,
                                    5.9,
                                  ).clamp(16.0, 30.0),
                                )
                              : Icon(
                                  Icons.account_balance,
                                  size: ResponsiveHelper.sp(context, 20),
                                  color: primaryGreen,
                                ),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          Text(
                            isBri ? 'BANK BRI' : namaBank,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 12.5),
                              fontWeight: FontWeight.w700,
                              color: isBri
                                  ? Color(0xFF00529C)
                                  : Color(0xFF1E1E1E),
                            ),
                          ),
                        ],
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              nomor,
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 14),
                                fontWeight: FontWeight.w700,
                                color: primaryGreen,
                              ),
                            ),
                          ),
                          GestureDetector(
                            onTap: () => _copyToClipboard(nomor),
                            child: Container(
                              padding: EdgeInsets.all(
                                ResponsiveHelper.wp(context, 2.1),
                              ),
                              decoration: BoxDecoration(
                                color: primaryGreen,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Icon(
                                Icons.copy_rounded,
                                color: Colors.white,
                                size: ResponsiveHelper.sp(context, 14),
                              ),
                            ),
                          ),
                        ],
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                      Text(
                        'a.n. $atasNama',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 11.5),
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }).toList(),
          SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
          _buildLangkahTransfer(),
          Text(
            'Upload Bukti Transfer',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 12.5),
              fontWeight: FontWeight.w700,
              color: Color(0xFF1E1E1E),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          GestureDetector(
            onTap: _pickImage,
            child: Container(
              width: double.infinity,
              height: ResponsiveHelper.hp(context, 18.5).clamp(120.0, 200.0),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.grey.shade300),
              ),
              child: _selectedImage != null
                  ? Stack(
                      fit: StackFit.expand,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: Image.file(
                            _selectedImage!,
                            fit: BoxFit.cover,
                            width: double.infinity,
                          ),
                        ),
                        Positioned(
                          top: 8,
                          right: 8,
                          child: Material(
                            color: Colors.black54,
                            shape: CircleBorder(),
                            child: InkWell(
                              onTap: _clearPaymentProof,
                              customBorder: CircleBorder(),
                              child: Padding(
                                padding: EdgeInsets.all(6),
                                child: Icon(
                                  Icons.delete_outline,
                                  size: 18,
                                  color: Colors.red,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    )
                  : Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.cloud_upload_rounded,
                          size: ResponsiveHelper.sp(context, 34),
                          color: Colors.grey.shade500,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Text(
                          'Ketuk untuk pilih gambar bukti transfer',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11.5),
                            color: Colors.grey.shade600,
                          ),
                        ),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLangkahTransfer() {
    final steps = [
      {
        'title': 'Salin nomor rekening',
        'desc': 'Tap tombol "Salin" pada nomor rekening di atas',
      },
      {
        'title': 'Buka aplikasi m-banking / ATM',
        'desc': 'Buka aplikasi bank kamu atau kunjungi ATM terdekat',
      },
      {
        'title': 'Transfer sesuai nominal',
        'desc':
            'Transfer sesuai Total Pembayaran yang tertera, tanpa dibulatkan',
      },
      {
        'title': 'Simpan bukti transfer',
        'desc': 'Screenshot atau foto struk/bukti transfer kamu',
      },
      {
        'title': 'Upload bukti transfer',
        'desc': 'Unggah bukti transfer pada kolom di bawah ini',
      },
    ];

    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.7)),
      decoration: BoxDecoration(
        color: kBgGrey,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Langkah-langkah Pembayaran',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 12.5),
              fontWeight: FontWeight.w700,
              color: Color(0xFF1E1E1E),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          for (int i = 0; i < steps.length; i++)
            _langkahItem(
              nomor: i + 1,
              title: steps[i]['title']!,
              desc: steps[i]['desc']!,
              isLast: i == steps.length - 1,
            ),
        ],
      ),
    );
  }

  Widget _langkahItem({
    required int nomor,
    required String title,
    required String desc,
    required bool isLast,
  }) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Column(
            children: [
              Container(
                width: ResponsiveHelper.wp(context, 6.4).clamp(18.0, 32.0),
                height: ResponsiveHelper.wp(context, 6.4).clamp(18.0, 32.0),
                decoration: BoxDecoration(
                  color: primaryGreen,
                  shape: BoxShape.circle,
                ),
                child: Center(
                  child: Text(
                    '$nomor',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: ResponsiveHelper.sp(context, 12),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
              if (!isLast)
                Expanded(
                  child: Container(
                    width: 2,
                    margin: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 0.2),
                    ),
                    color: primaryGreen.withOpacity(0.25),
                  ),
                ),
            ],
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: isLast ? 0 : 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12.5),
                      fontWeight: FontWeight.w700,
                      color: Color(0xFF1E1E1E),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                  Text(
                    desc,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11.5),
                      color: Colors.grey.shade600,
                      height: 1.4,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCodInfo() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: kBgGrey,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildInfoRow(
            Icons.check_circle_rounded,
            'Siapkan uang pas sebesar ${_formatRupiah(_totalPembayaran)}',
          ),
          _buildInfoRow(
            Icons.check_circle_rounded,
            'Pembayaran dilakukan saat pesanan tiba di lokasi kamu',
          ),
          _buildInfoRow(
            Icons.check_circle_rounded,
            'Pastikan kamu berada di alamat pengiriman saat pesanan datang',
          ),
        ],
      ),
    );
  }

  Widget _buildCashInfo() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: kBgGrey,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildInfoRow(
            Icons.check_circle_rounded,
            'Pembayaran dilakukan langsung di kasir/outlet saat barang diterima',
          ),
          _buildInfoRow(
            Icons.check_circle_rounded,
            'Harap lampirkan bukti pembayaran agar pesanan bisa diproses lebih cepat',
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 0.8)),
          Text(
            'Upload Bukti Bayar',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 12.5),
              fontWeight: FontWeight.w700,
              color: Color(0xFF1E1E1E),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          GestureDetector(
            onTap: _showPaymentProofPickerSheet,
            child: Container(
              width: double.infinity,
              height: ResponsiveHelper.hp(context, 18.5).clamp(120.0, 200.0),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.grey.shade300),
              ),
              child: _selectedImage != null
                  ? Stack(
                      fit: StackFit.expand,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: Image.file(
                            _selectedImage!,
                            fit: BoxFit.cover,
                            width: double.infinity,
                          ),
                        ),
                        Positioned(
                          top: 8,
                          right: 8,
                          child: Material(
                            color: Colors.black54,
                            shape: CircleBorder(),
                            child: InkWell(
                              onTap: _clearPaymentProof,
                              customBorder: CircleBorder(),
                              child: Padding(
                                padding: EdgeInsets.all(6),
                                child: Icon(
                                  Icons.delete_outline,
                                  size: 18,
                                  color: Colors.red,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    )
                  : Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.cloud_upload_rounded,
                          size: ResponsiveHelper.sp(context, 34),
                          color: Colors.grey.shade500,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Text(
                          'Ketuk untuk upload bukti pembayaran',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 11.5),
                            color: Colors.grey.shade600,
                          ),
                        ),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoRow(IconData icon, String text) {
    return Padding(
      padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.0)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            icon,
            color: primaryGreen,
            size: ResponsiveHelper.sp(context, 16),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
          Expanded(
            child: Text(
              text,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: Colors.grey.shade700,
                height: 1.5,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildJamOperasionalBanner() {
    final jamBuka = _toko?.jamBuka ?? '08:00';
    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Color(0xFFFFF8E1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Color(0xFFFFB300)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            Icons.access_time_filled_rounded,
            color: Color(0xFFF57F17),
            size: ResponsiveHelper.sp(context, 20),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Toko Sedang Tutup',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF6D4C00),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                Text(
                  'Pesanan kamu akan mulai diproses $_hariProsesLabel mulai jam ${jamBuka.substring(0, 5)} WIB.',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    color: Color(0xFF6D4C00),
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ── Ringkasan Harga ───────────────────────────────────────────────────────
  Widget _buildRingkasanSection() {
    final showShippingRow = CheckoutScreen.shouldShowShippingRow(
      _metodePengiriman,
    );
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.receipt_long_outlined,
                color: primaryGreen,
                size: ResponsiveHelper.sp(context, 18),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Text(
                'Ringkasan Pembayaran',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _ringkasanRow(
            'Subtotal (${widget.selectedItems.length} produk)',
            _formatRupiah(_totalHarga),
          ),
          if (showShippingRow) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Row(
              children: [
                Text(
                  'Biaya Pengiriman',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12.5),
                    color: Colors.grey.shade600,
                  ),
                ),
                Spacer(),
                if (_isLoadingOngkir)
                  SizedBox(
                    width: ResponsiveHelper.wp(context, 3.7).clamp(16.0, 22.0),
                    height: ResponsiveHelper.wp(context, 3.7).clamp(16.0, 22.0),
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: primaryGreen,
                    ),
                  )
                else if (_ongkirError != null)
                  Flexible(
                    child: Text(
                      _ongkirError!,
                      textAlign: TextAlign.right,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        fontWeight: FontWeight.w600,
                        color: Colors.red,
                      ),
                    ),
                  )
                else
                  Text(
                    _formatRupiah(_ongkir ?? 0),
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 12.5),
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF1E1E1E),
                    ),
                  ),
              ],
            ),
          ],
          if (_diskonVoucher > 0) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _ringkasanRow(
              'Diskon Voucher',
              '-${_formatRupiah(_diskonVoucher.toDouble())}',
              valueColor: primaryGreen,
            ),
          ],
          Padding(
            padding: EdgeInsets.symmetric(
              vertical: ResponsiveHelper.hp(context, 1.2),
            ),
            child: Divider(height: 1),
          ),
          Row(
            children: [
              Text(
                'Total Pembayaran',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13.5),
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E1E1E),
                ),
              ),
              Spacer(),
              Text(
                _formatRupiah(_totalPembayaran),
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 15),
                  fontWeight: FontWeight.w800,
                  color: primaryGreen,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _ringkasanRow(String label, String value, {Color? valueColor}) {
    return Row(
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 12.5),
            color: Colors.grey.shade600,
          ),
        ),
        Spacer(),
        Text(
          value,
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 12.5),
            fontWeight: FontWeight.w600,
            color: valueColor ?? Color(0xFF1E1E1E),
          ),
        ),
      ],
    );
  }

  // ── Bottom Bar ────────────────────────────────────────────────────────────
  String get _tombolLabel {
    if (_metodePembayaran == 'transfer') return 'Buat Pesanan';
    if (_metodePembayaran == 'cod') return 'Buat Pesanan';
    if (_metodePembayaran == 'cash') return 'Buat Pesanan';
    return 'Pilih Metode Pembayaran';
  }

  Widget _buildBottomBar() {
    final alamatProvider = context.watch<AlamatProvider>();
    final hasSavedAddress = alamatProvider.daftarAlamat.isNotEmpty;
    final bool requirePaymentProof =
        (_metodePembayaran == 'cash' || _metodePembayaran == 'transfer') &&
        _selectedImage == null;
    final bool requiresSelectedAddress =
        _metodePengiriman != 'delivery' || _selectedAlamat != null;
    final bool canSubmit =
        hasSavedAddress &&
        requiresSelectedAddress &&
        _metodePembayaran.isNotEmpty &&
        !requirePaymentProof;
    final buttonLabel = hasSavedAddress
        ? _tombolLabel
        : alamatProvider.isLoading
        ? 'Memuat Alamat...'
        : 'Tambahkan Alamat Dulu';

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.08),
            blurRadius: 16,
            offset: Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 1.5),
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 1.7),
          ),
          child: Row(
            children: [
              Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Total Pembayaran',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11),
                      color: Colors.grey.shade500,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                  Text(
                    _formatRupiah(_totalPembayaran),
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 17),
                      fontWeight: FontWeight.w800,
                      color: primaryGreen,
                    ),
                  ),
                ],
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 4.3)),
              Expanded(
                child: SizedBox(
                  height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
                  child: ElevatedButton(
                    onPressed: (_isLoading || !canSubmit) ? null : _buatPesanan,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: primaryGreen,
                      disabledBackgroundColor: Colors.grey.shade300,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: _isLoading
                        ? SizedBox(
                            width: ResponsiveHelper.wp(
                              context,
                              5.3,
                            ).clamp(16.0, 28.0),
                            height: ResponsiveHelper.wp(
                              context,
                              5.3,
                            ).clamp(16.0, 28.0),
                            child: CircularProgressIndicator(
                              color: Colors.white,
                              strokeWidth: 2,
                            ),
                          )
                        : Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Text(
                                buttonLabel,
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: ResponsiveHelper.sp(context, 13.5),
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              SizedBox(
                                width: ResponsiveHelper.wp(context, 1.1),
                              ),
                              Icon(
                                Icons.arrow_forward_rounded,
                                color: Colors.white,
                                size: ResponsiveHelper.sp(context, 16),
                              ),
                            ],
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

  // ── Pilih Alamat Bottom Sheet ─────────────────────────────────────────────
  void _showPilihAlamat(List<AlamatModel> daftarAlamat) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => DraggableScrollableSheet(
        initialChildSize: 0.6,
        maxChildSize: 0.9,
        minChildSize: 0.4,
        builder: (_, controller) => SafeArea(
          top: false,
          child: Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
            ),
            child: Column(
              children: [
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 4.3),
                  ),
                  child: Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      'Pilih Alamat Pengiriman',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 15),
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                Expanded(
                  child: daftarAlamat.isEmpty
                      ? Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.location_off_outlined,
                                size: ResponsiveHelper.sp(context, 48),
                                color: Colors.grey.shade300,
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 1.5),
                              ),
                              Text(
                                'Belum ada alamat',
                                style: TextStyle(color: Colors.grey.shade500),
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 2.0),
                              ),
                              ElevatedButton(
                                onPressed: () {
                                  Navigator.pop(context);
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(
                                      builder: (_) => TambahEditAlamatPage(),
                                    ),
                                  ).then((_) {
                                    Provider.of<AlamatProvider>(
                                      context,
                                      listen: false,
                                    ).fetchAlamat();
                                  });
                                },
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: primaryGreen,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                ),
                                child: Text(
                                  'Tambah Alamat',
                                  style: TextStyle(color: Colors.white),
                                ),
                              ),
                            ],
                          ),
                        )
                      : ListView.builder(
                          controller: controller,
                          padding: EdgeInsets.symmetric(
                            horizontal: ResponsiveHelper.wp(context, 4.3),
                          ),
                          itemCount: daftarAlamat.length,
                          itemBuilder: (_, index) {
                            final alamat = daftarAlamat[index];
                            final isActive = _selectedAlamat?.id == alamat.id;
                            return GestureDetector(
                              onTap: () {
                                setState(() => _selectedAlamat = alamat);
                                if (_metodePengiriman == 'delivery') {
                                  _hitungOngkirUntukAlamat(alamat);
                                } else {
                                  setState(() {
                                    _ongkir = 0.0;
                                    _ongkirError = null;
                                    _isLoadingOngkir = false;
                                  });
                                }
                                Navigator.pop(context);
                              },
                              child: Container(
                                margin: EdgeInsets.only(
                                  bottom: ResponsiveHelper.hp(context, 1.2),
                                ),
                                padding: EdgeInsets.all(
                                  ResponsiveHelper.wp(context, 3.7),
                                ),
                                decoration: BoxDecoration(
                                  color: isActive
                                      ? primaryGreen.withOpacity(0.06)
                                      : Colors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: isActive
                                        ? primaryGreen
                                        : Colors.grey.shade200,
                                    width: isActive ? 1.5 : 1,
                                  ),
                                ),
                                child: Row(
                                  children: [
                                    Container(
                                      width: ResponsiveHelper.wp(
                                        context,
                                        9.6,
                                      ).clamp(30.0, 44.0),
                                      height: ResponsiveHelper.wp(
                                        context,
                                        9.6,
                                      ).clamp(30.0, 44.0),
                                      decoration: BoxDecoration(
                                        color: isActive
                                            ? primaryGreen
                                            : Color(0xFFE8F5E9),
                                        borderRadius: BorderRadius.circular(8),
                                      ),
                                      child: Icon(
                                        _getIconForLabel(alamat.label),
                                        color: isActive
                                            ? Colors.white
                                            : primaryGreen,
                                        size: ResponsiveHelper.sp(context, 18),
                                      ),
                                    ),
                                    SizedBox(
                                      width: ResponsiveHelper.wp(context, 2.7),
                                    ),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            children: [
                                              Text(
                                                alamat.label,
                                                style: TextStyle(
                                                  fontSize: ResponsiveHelper.sp(
                                                    context,
                                                    13,
                                                  ),
                                                  fontWeight: FontWeight.w700,
                                                ),
                                              ),
                                              if (alamat.isUtama) ...[
                                                SizedBox(
                                                  width: ResponsiveHelper.wp(
                                                    context,
                                                    1.6,
                                                  ),
                                                ),
                                                Container(
                                                  padding: EdgeInsets.symmetric(
                                                    horizontal:
                                                        ResponsiveHelper.wp(
                                                          context,
                                                          1.6,
                                                        ),
                                                    vertical:
                                                        ResponsiveHelper.hp(
                                                          context,
                                                          0.1,
                                                        ),
                                                  ),
                                                  decoration: BoxDecoration(
                                                    color: primaryGreen,
                                                    borderRadius:
                                                        BorderRadius.circular(
                                                          4,
                                                        ),
                                                  ),
                                                  child: Text(
                                                    'Utama',
                                                    style: TextStyle(
                                                      fontSize:
                                                          ResponsiveHelper.sp(
                                                            context,
                                                            9,
                                                          ),
                                                      color: Colors.white,
                                                      fontWeight:
                                                          FontWeight.w700,
                                                    ),
                                                  ),
                                                ),
                                              ],
                                            ],
                                          ),
                                          SizedBox(
                                            height: ResponsiveHelper.hp(
                                              context,
                                              0.2,
                                            ),
                                          ),
                                          Text(
                                            alamat.namaPenerima,
                                            style: TextStyle(
                                              fontSize: ResponsiveHelper.sp(
                                                context,
                                                11.5,
                                              ),
                                              fontWeight: FontWeight.w600,
                                              color: Colors.grey.shade700,
                                            ),
                                          ),
                                          SizedBox(
                                            height: ResponsiveHelper.hp(
                                              context,
                                              0.1,
                                            ),
                                          ),
                                          Text(
                                            LocationHelper.removePlusCodes(
                                              alamat.alamatLengkap,
                                            ),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              fontSize: ResponsiveHelper.sp(
                                                context,
                                                11,
                                              ),
                                              color: Colors.grey.shade500,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    if (isActive)
                                      Icon(
                                        Icons.check_circle_rounded,
                                        color: primaryGreen,
                                        size: ResponsiveHelper.sp(context, 20),
                                      ),
                                  ],
                                ),
                              ),
                            );
                          },
                        ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ── Buat Pesanan + Bayar (digabung jadi satu aksi) ─────────────────────────
  Future<void> _buatPesanan() async {
    final alamatProvider = Provider.of<AlamatProvider>(context, listen: false);
    if (alamatProvider.daftarAlamat.isEmpty) {
      NotificationHelper.showWarning(
        'Tambahkan alamat terlebih dahulu sebelum membuat pesanan.',
      );
      return;
    }

    if (_metodePengiriman == 'delivery' && _selectedAlamat == null) {
      NotificationHelper.showWarning('Pilih alamat pengiriman terlebih dahulu');
      return;
    }

    if (_metodePembayaran.isEmpty) {
      NotificationHelper.showWarning('Pilih metode pembayaran terlebih dahulu');
      return;
    }

    if ((_metodePembayaran == 'transfer' || _metodePembayaran == 'cash') &&
        _selectedImage == null) {
      NotificationHelper.showWarning(
        'Harap unggah bukti pembayaran/nota terlebih dahulu',
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final token = await _storageService.getToken() ?? '';
      final alamatPengiriman = _metodePengiriman == 'pickup'
          ? 'Ambil di Toko'
          : LocationHelper.removePlusCodes(_selectedAlamat!.alamatLengkap);

      final items = widget.selectedItems
          .map((e) => {'barang_id': e.barang.id, 'jumlah': e.qty})
          .toList();

      // 1) Buat pesanan
      final ongkirUntukDikirim = _metodePengiriman == 'pickup'
          ? 0.0
          : (_ongkir ?? 0.0);
      final result = await PesananService.createPesanan(
        token,
        alamatPengiriman,
        _catatanController.text.trim(),
        items,
        ongkir: ongkirUntukDikirim,
        metodePengiriman: _metodePengiriman,
        latitude: _selectedAlamat?.latitude,
        longitude: _selectedAlamat?.longitude,
        kodeVoucher: _kodeVoucherTerpasang,
        metodePembayaran: _metodePembayaran,
      );

      if (!result.containsKey('id')) {
        if (mounted) {
          NotificationHelper.showError(
            result['message']?.toString() ?? 'Gagal membuat pesanan',
          );
          setState(() => _isLoading = false);
        }
        return;
      }

      final pesanan = PesananModel.fromJson(result as Map<String, dynamic>);

      // 2) Kirim pembayaran sesuai metode yang dipilih
      if (_metodePembayaran == 'transfer') {
        await PesananService.submitPembayaranTransfer(
          token,
          pesanan.id,
          pesanan.totalHarga,
          _selectedImage!,
        );
      } else if (_metodePembayaran == 'cash') {
        await PesananService.submitPembayaranCash(
          token,
          pesanan.id,
          pesanan.totalHarga,
          _selectedImage!,
        );
      } else if (_metodePembayaran == 'cod') {
        await PesananService.submitPembayaranCod(
          token,
          pesanan.id,
          pesanan.totalHarga,
        );
      } else {
        NotificationHelper.showWarning(
          'Pilih metode pembayaran terlebih dahulu',
        );
        return;
      }

      // 3) Hapus item yang sudah di-checkout dari keranjang
      final cart = Provider.of<CartProvider>(context, listen: false);
      for (final item in widget.selectedItems) {
        cart.hapus(item.barang.id);
      }

      if (!mounted) return;

      CustomerHomeScreen.notifRefreshTrigger.value++;
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) {
        NotificationHelper.showError('Terjadi kesalahan: $e');
        setState(() => _isLoading = false);
      }
    }
  }
}
