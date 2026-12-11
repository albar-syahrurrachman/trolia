import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'package:trolia_mobile/helpers/error_message_helper.dart';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:screenshot/screenshot.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:cross_file/cross_file.dart';
import 'package:http/http.dart' as http;
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/pesanan_model.dart';
import '../../models/detail_pesanan_model.dart';
import '../../services/pesanan_service.dart';
import '../../services/storage_service.dart';
import '../../widgets/invoice_widget.dart';
import '../../widgets/alasan_pembatalan_sheet.dart';
import '../../helpers/pesanan_format_helper.dart';
import 'lacak_pesanan_screen.dart';
import '../../models/toko_model.dart';
import '../../utils/constants.dart';

Color primaryGreen = Color(0xFF2A8A26);

class DetailPesananScreen extends StatefulWidget {
  final PesananModel pesanan;

  const DetailPesananScreen({Key? key, required this.pesanan})
    : super(key: key);

  @override
  State<DetailPesananScreen> createState() => _DetailPesananScreenState();
}

class _DetailPesananScreenState extends State<DetailPesananScreen>
    with WidgetsBindingObserver {
  final StorageService _storageService = StorageService();

  List<DetailPesananModel> _details = [];
  List<dynamic> _trackings = [];
  bool _isLoading = true;
  bool _isLoadingTracking = true;
  String? _errorMessage;
  final ScreenshotController _screenshotController = ScreenshotController();
  bool _isGeneratingInvoice = false;
  TokoModel? _toko;
  PesananModel? _detailedPesanan;
  String _jamBukaToko = '08:00';
  String _jamTutupToko = '22:00';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadDetail();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) {
      _loadDetail(silent: true);
    }
  }

  Future<void> _loadDetail({bool silent = false}) async {
    try {
      final token = await _storageService.getToken() ?? '';
      final results = await Future.wait([
        PesananService.getPesananDetail(token, widget.pesanan.id),
        _fetchToko(),
      ]);
      final data = results[0] as Map<String, dynamic>;
      final toko = results[1] as TokoModel?;
      final pesananDetail = PesananModel.fromJson(data);

      if (!mounted) return;
      setState(() {
        _detailedPesanan = pesananDetail;
        _details = pesananDetail.detailPesanan;
        _toko = toko;
        _jamBukaToko = (toko?.jamBuka ?? '08:00').length >= 5
            ? (toko?.jamBuka ?? '08:00').substring(0, 5)
            : (toko?.jamBuka ?? '08:00');
        _jamTutupToko = (toko?.jamTutup ?? '22:00').length >= 5
            ? (toko?.jamTutup ?? '22:00').substring(0, 5)
            : (toko?.jamTutup ?? '22:00');
        _isLoading = false;
      });
      _loadTracking();
    } catch (e) {
      if (!mounted || silent) return;
      setState(() {
        _errorMessage = friendlyErrorMessage(e);
        _isLoading = false;
      });
    }
  }

  Future<TokoModel?> _fetchToko() async {
    try {
      final response = await http.get(Uri.parse('${Constants.baseUrl}/toko'));
      if (response.statusCode == 200) {
        final List data = json.decode(response.body);
        if (data.isNotEmpty) {
          return TokoModel.fromJson(data.first);
        }
      }
    } catch (_) {}
    return null;
  }

  Future<void> _loadTracking() async {
    try {
      final token = await _storageService.getToken() ?? '';
      final data = await PesananService.getTracking(token, widget.pesanan.id);
      if (!mounted) return;
      setState(() {
        _trackings = data['trackings'] as List<dynamic>? ?? [];
        _isLoadingTracking = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoadingTracking = false;
      });
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (match) => '.')}';
  }

  void _copyToClipboard(String text) {
    Clipboard.setData(ClipboardData(text: text));
  }

  String _formatId(int id) => '#${id.toString().padLeft(4, '0')}';

  String _formatTanggal(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      final wibDate = utcDate.add(Duration(hours: 7));
      final months = [
        '',
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
      ];
      return '${wibDate.day} ${months[wibDate.month]} ${wibDate.year} • ${wibDate.hour.toString().padLeft(2, '0')}:${wibDate.minute.toString().padLeft(2, '0')}';
    } catch (_) {
      return dateString;
    }
  }

  PesananModel get _activePesanan => _detailedPesanan ?? widget.pesanan;

  String get _hariProsesLabel {
    try {
      final created = DateTime.parse(
        _activePesanan.createdAt,
      ).toUtc().add(Duration(hours: 7));
      final createdMinutes = created.hour * 60 + created.minute;
      final tutupParts = _jamTutupToko.split(':');
      final tutupMinutes =
          int.parse(tutupParts[0]) * 60 + int.parse(tutupParts[1]);
      return createdMinutes >= tutupMinutes ? 'besok' : 'hari ini';
    } catch (_) {
      return 'hari ini';
    }
  }

  bool get _showPickupCodeCard =>
      _activePesanan.alamatPengiriman == 'Ambil di Toko' &&
      (_activePesanan.status == 'siap_diambil' ||
          _activePesanan.status == 'selesai') &&
      (_activePesanan.kodePengambilan?.isNotEmpty ?? false);

  bool get _bisaBatalkan =>
      _activePesanan.status == 'pending' || _activePesanan.status == 'diproses';

  String _getMetodePembayaranLabel(String? metode) {
    final normalizedMetode = (metode ?? '').toLowerCase();
    switch (normalizedMetode) {
      case 'cash':
        return 'Cash (Tunai Langsung)';
      case 'cod':
        return 'COD (Bayar di Tempat)';
      case 'transfer':
        return 'Transfer Manual';
      default:
        return normalizedMetode.isNotEmpty
            ? normalizedMetode.toUpperCase()
            : '-';
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'pending':
        return Colors.orange;
      case 'diproses':
        return Colors.blue;
      case 'dikirim':
        return Color(0xFF2A8A26);
      case 'tiba':
        return Colors.blue.shade700;
      case 'siap_diambil':
        return Color(0xFFFFA000);
      case 'selesai':
        return Colors.green;
      case 'dibatalkan':
        return Colors.red;
      default:
        return Colors.grey;
    }
  }

  String _statusLabel(String status) {
    switch (status) {
      case 'pending':
        return 'Menunggu Konfirmasi';
      case 'diproses':
        return 'Sedang Diproses';
      case 'dikirim':
        return 'Sedang Dikirim';
      case 'tiba':
        return 'Tiba di Lokasi';
      case 'siap_diambil':
        return 'Siap Diambil';
      case 'selesai':
        return 'Selesai';
      case 'dibatalkan':
        return 'Dibatalkan';
      default:
        return status;
    }
  }

  Future<void> _downloadAndShareInvoice() async {
    if (_isGeneratingInvoice) return;
    setState(() => _isGeneratingInvoice = true);

    try {
      final toko = _toko ?? await _fetchToko();
      _toko = toko;

      if (!mounted) return;

      final Uint8List image = await _screenshotController.captureFromLongWidget(
        Material(
          color: Colors.white,
          child: InvoiceWidget(
            pesanan: _activePesanan,
            details: _details,
            toko: toko,
          ),
        ),
        context: context,
        pixelRatio: 3.0,
        delay: Duration(milliseconds: 100),
      );

      if (!mounted) return;

      final directory = await getTemporaryDirectory();
      final imagePath = '${directory.path}/invoice_${_activePesanan.id}.png';
      final imageFile = await File(imagePath).create();
      await imageFile.writeAsBytes(image);

      if (!mounted) return;

      await Share.shareXFiles(
        [XFile(imagePath)],
        text:
            'Invoice Pembelian #${PesananFormatHelper.formatNomorTransaksi(_activePesanan.id, _activePesanan.createdAt)} | Trolia',
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Gagal membuat invoice: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isGeneratingInvoice = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah Android) sekarang menyesuaikan
    // warna background halaman ini, bukan abu-abu default OS — konsisten
    // dengan pola di halaman-halaman lain.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Colors.grey[100],
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: Colors.grey[100],
        appBar: AppBar(
          title: Text('Detail Pesanan'),
          backgroundColor: Color(0xFF2A8A26),
          foregroundColor: Colors.white,
          elevation: 0,
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(
              maxWidth: ResponsiveHelper.maxContentWidth(context),
            ),
            child: _isLoading
                ? Center(
                    child: CircularProgressIndicator(color: Color(0xFF2A8A26)),
                  )
                : _errorMessage != null
                ? _buildError()
                : _buildContent(),
          ),
        ),
      ),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 6.4)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.error_outline,
              size: ResponsiveHelper.sp(context, 60),
              color: Colors.red,
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            Text(
              _errorMessage!,
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.red),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            ElevatedButton(
              onPressed: () {
                setState(() {
                  _isLoading = true;
                  _errorMessage = null;
                });
                _loadDetail();
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: Color(0xFF2A8A26),
              ),
              child: Text('Coba Lagi', style: TextStyle(color: Colors.white)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent() {
    final bool bisaLacak =
        _activePesanan.alamatPengiriman != 'Ambil di Toko' &&
        _activePesanan.status != 'selesai' &&
        _activePesanan.status != 'dibatalkan';
    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: () => _loadDetail(silent: true),
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        // FIX: card terakhir ("Rincian Pembayaran") sebelumnya kelihatan
      // kepotong/mepet ke gesture-nav bar karena padding bawah cuma
      // simetris (sama dengan sisi lain), tanpa jarak tambahan untuk
      // safe area gesture-nav/tombol nav di ujung scroll. Sekarang
      // ditambah ResponsiveHelper.bottomSafeAreaPadding() + jarak napas
      // ekstra di sisi bawah saja.
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4),
        ResponsiveHelper.wp(context, 4),
        ResponsiveHelper.wp(context, 4),
        ResponsiveHelper.wp(context, 4) +
            ResponsiveHelper.bottomSafeAreaPadding(context) +
            ResponsiveHelper.hp(context, 2.0),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildStatusCard(),
          if (_activePesanan.status == 'dibatalkan' &&
              _activePesanan.alasanPembatalan != null &&
              _activePesanan.alasanPembatalan!.isNotEmpty) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildAlasanPembatalanCard(),
          ],
          if (_showPickupCodeCard) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildPickupCodeCard(_activePesanan),
          ],
          if (bisaLacak) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildLacakButton(),
          ],
          if (_bisaBatalkan) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildBatalkanButton(),
          ],
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _buildInfoCard(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _buildItemsCard(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _buildTotalCard(),
          if (_activePesanan.status == 'selesai') ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildInvoiceButton(),
          ],
        ],
        ),
      ),
    );
  }

  Widget _buildAlasanPembatalanCard() {
    final dibatalkanOleh = (_activePesanan.dibatalkanOleh ?? '').trim();
    final label = dibatalkanOleh.isEmpty
        ? 'Dibatalkan'
        : 'Dibatalkan oleh ${dibatalkanOleh[0].toUpperCase()}${dibatalkanOleh.substring(1)}';

    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Color(0xFFFFEBEE),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.red.shade300, width: 1.2),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            Icons.info_outline,
            color: Colors.red.shade600,
            size: ResponsiveHelper.sp(context, 20),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Alasan Pembatalan',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF1E1E1E),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                Text(
                  _activePesanan.alasanPembatalan ?? '-',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    color: Colors.red.shade700,
                    height: 1.4,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                Text(
                  label,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    color: Colors.red.shade700,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Baris 1: Status Pesanan
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Status Pesanan',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  color: Colors.grey,
                ),
              ),
              Container(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 3.2),
                  vertical: ResponsiveHelper.hp(context, 0.7),
                ),
                decoration: BoxDecoration(
                  color: _statusColor(_activePesanan.status).withOpacity(0.1),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: _statusColor(_activePesanan.status),
                  ),
                ),
                child: Text(
                  _statusLabel(_activePesanan.status),
                  style: TextStyle(
                    color: _statusColor(_activePesanan.status),
                    fontWeight: FontWeight.w600,
                    fontSize: ResponsiveHelper.sp(context, 13),
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          if (_activePesanan.luarJamOperasional) ...[
            Container(
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 2.7),
                vertical: ResponsiveHelper.hp(context, 1.0),
              ),
              decoration: BoxDecoration(
                color: Color(0xFFFFF8E1),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Color(0xFFFFB300)),
              ),
              child: Text(
                '⏰ Dipesan di luar jam operasional, Pesanan akan diproses $_hariProsesLabel mulai jam $_jamBukaToko WIB',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 11),
                  color: Color(0xFF6D4C00),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          ],
          // Baris 2: Metode Pembelian (Delivery / Pickup)
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Metode Pembelian',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  color: Colors.grey,
                ),
              ),
              Builder(
                builder: (_) {
                  final bool isPickup =
                      _activePesanan.metodePengiriman == 'pickup';
                  final String methodLabel = isPickup ? 'Pickup' : 'Delivery';
                  final Color methodBg = isPickup
                      ? Color(0xFFE8F5E9)
                      : Color(0xFFD0E8FF);
                  final Color methodColor = isPickup
                      ? Color(0xFF1B5E20)
                      : Color(0xFF0D47A1);
                  return Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 3.2),
                      vertical: ResponsiveHelper.hp(context, 0.7),
                    ),
                    decoration: BoxDecoration(
                      color: methodBg,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: methodColor),
                    ),
                    child: Text(
                      methodLabel,
                      style: TextStyle(
                        color: methodColor,
                        fontWeight: FontWeight.w700,
                        fontSize: ResponsiveHelper.sp(context, 13),
                      ),
                    ),
                  );
                },
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildPickupCodeCard(PesananModel pesanan) {
    final bool isReady = pesanan.status == 'siap_diambil';
    final bool isCompleted = pesanan.status == 'selesai';

    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Color(0xFFEAF8F1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: primaryGreen, width: 1.2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Text(
            'Kode Pengambilan',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 13),
              color: Colors.grey,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          Text(
            pesanan.kodePengambilan ?? '-',
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 26),
              fontWeight: FontWeight.w800,
              letterSpacing: 3.0,
              color: Color(0xFF1E1E1E),
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          if (isReady)
            Text(
              'Tunjukkan kode ini ke toko saat mengambil pesanan',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: Colors.grey.shade700,
              ),
            )
          else if (isCompleted)
            Container(
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 2.7),
                vertical: ResponsiveHelper.hp(context, 0.7),
              ),
              decoration: BoxDecoration(
                color: primaryGreen,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Text(
                'Sudah diambil',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 11),
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildInvoiceCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _formatId(_activePesanan.id),
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Colors.grey,
                  letterSpacing: 0.3,
                ),
              ),
              Text(
                _formatTanggal(_activePesanan.createdAt),
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey,
                ),
              ),
            ],
          ),
          if (_activePesanan.metodePembayaran != null) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
            Divider(height: 1),
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
            Row(
              children: [
                Icon(
                  Icons.payment_rounded,
                  size: ResponsiveHelper.sp(context, 16),
                  color: Color(0xFF2A8A26),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                Text(
                  _getMetodePembayaranLabel(_activePesanan.metodePembayaran),
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildInvoiceButton() {
    return SizedBox(
      width: double.infinity,
      height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
      child: OutlinedButton.icon(
        onPressed: _isGeneratingInvoice ? null : _downloadAndShareInvoice,
        icon: _isGeneratingInvoice
            ? SizedBox(
                width: ResponsiveHelper.wp(context, 4.8).clamp(12.0, 26.0),
                height: ResponsiveHelper.wp(context, 4.8).clamp(12.0, 26.0),
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: Color(0xFF2A8A26),
                ),
              )
            : Icon(
                Icons.receipt_long_rounded,
                color: Color(0xFF2A8A26),
                size: ResponsiveHelper.sp(context, 20),
              ),
        label: Text(
          _isGeneratingInvoice
              ? 'Membuat Invoice...'
              : 'Download & Bagikan Invoice',
          style: TextStyle(
            color: Color(0xFF2A8A26),
            fontWeight: FontWeight.w700,
            fontSize: ResponsiveHelper.sp(context, 13),
          ),
        ),
        style: OutlinedButton.styleFrom(
          side: BorderSide(color: Color(0xFF2A8A26), width: 1.5),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
      ),
    );
  }

  Widget _buildLacakButton() {
    return SizedBox(
      width: double.infinity,
      height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
      child: ElevatedButton.icon(
        onPressed: () {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => LacakPesananScreen(pesanan: _activePesanan),
            ),
          );
        },
        icon: Icon(
          Icons.local_shipping_rounded,
          color: Colors.white,
          size: ResponsiveHelper.sp(context, 20),
        ),
        label: Text(
          'Lacak Pesanan',
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: ResponsiveHelper.sp(context, 13),
          ),
        ),
        style: ElevatedButton.styleFrom(
          backgroundColor: Color(0xFF2A8A26),
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
      ),
    );
  }

  Widget _buildBatalkanButton() {
    return SizedBox(
      width: double.infinity,
      height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
      child: OutlinedButton.icon(
        onPressed: _handleCancelOrder,
        icon: Icon(
          Icons.cancel_outlined,
          color: Colors.red,
          size: ResponsiveHelper.sp(context, 20),
        ),
        label: Text(
          'Batalkan Pesanan',
          style: TextStyle(
            color: Colors.red,
            fontWeight: FontWeight.w700,
            fontSize: ResponsiveHelper.sp(context, 13),
          ),
        ),
        style: OutlinedButton.styleFrom(
          side: BorderSide(color: Colors.red, width: 1.5),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
      ),
    );
  }

  Future<void> _handleCancelOrder() async {
    final alasan = await showAlasanPembatalanSheet(context);
    if (alasan == null || !mounted) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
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
                color: Colors.red.withOpacity(0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                Icons.warning_amber_rounded,
                color: Colors.red,
                size: ResponsiveHelper.sp(context, 18),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            Expanded(
              child: Text(
                'Yakin ingin membatalkan pesanan ini?',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w800,
                ),
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
        content: Text(
          'Tindakan ini akan membatalkan pesanan yang sedang berlangsung. Anda tetap bisa melihat statusnya di riwayat pesanan.',
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 13),
            color: Colors.black54,
            height: 1.45,
          ),
        ),
        actions: [
          Flexible(
            child: TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              style: TextButton.styleFrom(
                foregroundColor: Colors.grey.shade700,
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 4.3),
                  vertical: ResponsiveHelper.hp(context, 1.2),
                ),
              ),
              child: Text(
                'Batal',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
          Flexible(
            child: ElevatedButton(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red,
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
                'Ya, Batalkan',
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

    if (confirmed != true || !mounted) return;

    setState(() => _isLoading = true);
    try {
      final token = await _storageService.getToken() ?? '';
      await PesananService.cancelPesanan(token, _activePesanan.id, alasan);
      if (!mounted) return;
      await _loadDetail();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
      );
      setState(() => _isLoading = false);
    }
  }

  Widget _buildTimelineCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Riwayat Status',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w600,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          if (_isLoadingTracking)
            Center(
              child: Padding(
                padding: EdgeInsets.symmetric(
                  vertical: ResponsiveHelper.hp(context, 1.0),
                ),
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: Color(0xFF2A8A26),
                ),
              ),
            )
          else if (_trackings.isEmpty)
            Text(
              'Belum ada riwayat status',
              style: TextStyle(
                color: Colors.grey,
                fontSize: ResponsiveHelper.sp(context, 12),
              ),
            )
          else
            ...List.generate(_trackings.length, (index) {
              final track = _trackings[index] as Map<String, dynamic>;
              final isLast = index == _trackings.length - 1;
              final isLatest = index == 0;
              return IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Column(
                      children: [
                        Container(
                          width: ResponsiveHelper.wp(
                            context,
                            3.2,
                          ).clamp(8.0, 20.0),
                          height: ResponsiveHelper.wp(
                            context,
                            3.2,
                          ).clamp(8.0, 20.0),
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: isLatest
                                ? Color(0xFF2A8A26)
                                : Colors.grey.shade300,
                          ),
                        ),
                        if (!isLast)
                          Expanded(
                            child: Container(
                              width: 2,
                              margin: EdgeInsets.symmetric(
                                vertical: ResponsiveHelper.hp(context, 0.2),
                              ),
                              color: Colors.grey.shade200,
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
                              _statusLabel(track['status']?.toString() ?? ''),
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: isLatest
                                    ? FontWeight.w700
                                    : FontWeight.w600,
                                color: isLatest
                                    ? Color(0xFF1E1E1E)
                                    : Colors.grey.shade600,
                              ),
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                            Text(
                              track['keterangan']?.toString() ?? '',
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 11.5),
                                color: Colors.grey.shade500,
                                height: 1.4,
                              ),
                            ),
                            if (track['created_at'] != null) ...[
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 0.2),
                              ),
                              Text(
                                _formatTanggal(track['created_at'].toString()),
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 10.5),
                                  color: Colors.grey.shade400,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildInfoCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            _activePesanan.metodePengiriman == 'pickup'
                ? 'Informasi Pengambilan'
                : 'Informasi Pengiriman',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w600,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          if (_activePesanan.metodePengiriman == 'pickup') ...[
            _buildInfoRow(
              Icons.store_outlined,
              'Toko',
              _activePesanan.toko?.nama ?? '-',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _buildInfoRow(
              Icons.location_on_outlined,
              'Alamat',
              _activePesanan.toko?.alamat ?? '-',
            ),
          ] else ...[
            _buildInfoRow(
              Icons.location_on_outlined,
              'Alamat',
              LocationHelper.removePlusCodes(_activePesanan.alamatPengiriman),
            ),
          ],
          if (_activePesanan.catatan != null &&
              _activePesanan.catatan!.isNotEmpty) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _buildInfoRow(
              Icons.note_outlined,
              'Catatan',
              _activePesanan.catatan!,
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildInfoRow(IconData icon, String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(
          icon,
          size: ResponsiveHelper.sp(context, 18),
          color: Color(0xFF2A8A26),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
              Text(
                value,
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildItemsCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Daftar Barang',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w600,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          if (_details.isEmpty)
            Text('Tidak ada data barang', style: TextStyle(color: Colors.grey))
          else
            ListView.separated(
              shrinkWrap: true,
              physics: NeverScrollableScrollPhysics(),
              itemCount: _details.length,
              separatorBuilder: (_, __) => Divider(height: 16),
              itemBuilder: (context, index) => _buildItemRow(_details[index]),
            ),
        ],
      ),
    );
  }

  Widget _buildItemRow(DetailPesananModel detail) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(8),
          child: detail.barang?.foto != null && detail.barang!.foto!.isNotEmpty
              ? Image.network(
                  detail.barang!.foto!,
                  width: ResponsiveHelper.wp(context, 14.9).clamp(50.0, 64.0),
                  height: ResponsiveHelper.wp(context, 14.9).clamp(50.0, 64.0),
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => _placeholderImage(),
                )
              : _placeholderImage(),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                detail.barang?.nama ?? 'Barang #${detail.barangId}',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w600,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
              Text(
                '${_formatRupiah(detail.hargaSatuan)} × ${detail.jumlah}',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey,
                ),
              ),
            ],
          ),
        ),
        Text(
          _formatRupiah(detail.subtotal),
          style: TextStyle(
            fontSize: ResponsiveHelper.sp(context, 13),
            fontWeight: FontWeight.w600,
            color: Color(0xFF2A8A26),
          ),
        ),
      ],
    );
  }

  Widget _placeholderImage() {
    return Container(
      width: ResponsiveHelper.wp(context, 14.9).clamp(50.0, 64.0),
      height: ResponsiveHelper.wp(context, 14.9).clamp(50.0, 64.0),
      color: Colors.grey[200],
      child: Icon(Icons.inventory_2_outlined, color: Colors.grey),
    );
  }

  Widget _buildTotalCard() {
    final subtotal = _activePesanan.totalHarga - _activePesanan.ongkir;
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Rincian Pembayaran',
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w600,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          if (_activePesanan.metodePembayaran != null) ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Metode Pembayaran',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    color: Colors.grey,
                  ),
                ),
                Row(
                  children: [
                    Icon(
                      Icons.payment_rounded,
                      size: ResponsiveHelper.sp(context, 15),
                      color: Color(0xFF2A8A26),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                    Text(
                      _getMetodePembayaranLabel(
                        _activePesanan.metodePembayaran,
                      ),
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
            Divider(height: 1),
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          ],
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Subtotal Produk',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  color: Colors.grey,
                ),
              ),
              Text(
                _formatRupiah(subtotal),
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          if (_activePesanan.alamatPengiriman != 'Ambil di Toko') ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Biaya Pengiriman',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    color: Colors.grey,
                  ),
                ),
                Text(
                  _activePesanan.ongkir > 0
                      ? _formatRupiah(_activePesanan.ongkir)
                      : 'Gratis',
                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
            Divider(height: 1),
            SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
          ],
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Total Pembayaran',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 14),
                  fontWeight: FontWeight.w600,
                ),
              ),
              Text(
                _formatRupiah(_activePesanan.totalHarga),
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF2A8A26),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
