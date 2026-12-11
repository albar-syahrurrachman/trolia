import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:image_picker/image_picker.dart';
import 'package:latlong2/latlong.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/pesanan_format_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import 'dart:io';
import 'dart:async';
import '../../models/kurir_pengiriman_model.dart';
import '../../services/pesanan_service.dart';

class DetailPengirimanScreen extends StatefulWidget {
  final KurirPengirimanModel pengiriman;
  final String token;

  const DetailPengirimanScreen({
    Key? key,
    required this.pengiriman,
    required this.token,
  }) : super(key: key);

  @override
  State<DetailPengirimanScreen> createState() => _DetailPengirimanScreenState();
}

class _DetailPengirimanScreenState extends State<DetailPengirimanScreen> with WidgetsBindingObserver {
  late String _currentStatus;
  static const Color primaryGreen = Color(0xFF2A8A26);
  bool _isUpdating = false;
  bool _isResponding = false;
  Timer? _pollingTimer;
  File? _buktiPhoto;
  final TextEditingController _catatanController = TextEditingController();
  final ImagePicker _picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _currentStatus = widget.pengiriman.status;
    _catatanController.text = widget.pengiriman.catatan ?? '';
    _startPolling();
  }

  void _startPolling() {
    _pollingTimer?.cancel();
    if (_currentStatus == 'selesai' || _currentStatus == 'ditolak') return;
    _pollingTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      _refreshStatus();
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startPolling();
      _refreshStatus();
    } else if (state == AppLifecycleState.paused) {
      _pollingTimer?.cancel();
    }
  }

  Future<void> _refreshStatus() async {
    try {
      final data = await PesananService.getPengirimanDetail(widget.token, widget.pengiriman.id);
      final newStatus = data['status'] as String? ?? _currentStatus;
      if (!mounted) return;
      if (newStatus != _currentStatus) {
        setState(() {
          _currentStatus = newStatus;
        });
        if (newStatus == 'selesai' || newStatus == 'ditolak') {
          _pollingTimer?.cancel();
        }
      }
    } catch (e) {
      // Gagal polling, biarkan saja, coba lagi di polling berikutnya
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pollingTimer?.cancel();
    _catatanController.dispose();
    super.dispose();
  }

  String _nextStatus(String current) {
    switch (current) {
      case 'diterima':
        return 'menuju_lokasi';
      case 'menuju_lokasi':
        return 'tiba';
      case 'tiba':
        return 'selesai';
      default:
        return current;
    }
  }

  String _nextStatusLabel(String current) {
    switch (current) {
      case 'diterima':
        return 'Tandai Menuju Lokasi';
      case 'menuju_lokasi':
        return 'Tandai Tiba di Lokasi';
      case 'tiba':
        return 'Tandai Selesai';
      default:
        return '';
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'menunggu_konfirmasi':
        return Colors.amber.shade700;
      case 'diterima':
        return const Color(0xFF2A8A26);
      case 'ditolak':
        return Colors.red;
      case 'menuju_lokasi':
        return Colors.orange;
      case 'tiba':
        return Colors.blue;
      case 'selesai':
        return Colors.green;
      default:
        return Colors.grey;
    }
  }

  String _statusLabel(String status) {
    switch (status) {
      case 'menunggu_konfirmasi':
        return 'Menunggu Konfirmasi';
      case 'diterima':
        return 'Diterima';
      case 'ditolak':
        return 'Ditolak';
      case 'menuju_lokasi':
        return 'Menuju Lokasi';
      case 'tiba':
        return 'Tiba di Lokasi';
      case 'selesai':
        return 'Selesai';
      default:
        return status;
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (match) => '.',
    )}';
  }

  Future<void> _pickPhoto() async {
    final XFile? image = await _picker.pickImage(
      source: ImageSource.camera,
      imageQuality: 70,
    );
    if (image != null) {
      setState(() => _buktiPhoto = File(image.path));
    }
  }

  Future<void> _updateStatus() async {
    if (_currentStatus == 'selesai') return;

    final next = _nextStatus(_currentStatus);

    // Kalau mau tiba, wajib ada foto bukti
    if (next == 'tiba' && _buktiPhoto == null) {
      NotificationHelper.showWarning('Harap ambil foto bukti pengiriman terlebih dahulu');
      return;
    }

    setState(() => _isUpdating = true);

    try {
      await PesananService.updateStatusPengiriman(
        widget.token,
        widget.pengiriman.id,
        next,
        catatan: _catatanController.text.isNotEmpty ? _catatanController.text : null,
        fotoBukti: _buktiPhoto,
      );

      setState(() {
        _currentStatus = next;
        _isUpdating = false;
      });

      if (next == 'selesai') {
        _pollingTimer?.cancel();
      }

      NotificationHelper.showSuccess('Status diupdate: ${_statusLabel(next)}');
    } catch (e) {
      setState(() => _isUpdating = false);
      NotificationHelper.showError('Gagal update: $e');
    }
  }

  Future<void> _respondTugas(String status) async {
    setState(() => _isResponding = true);
    try {
      await PesananService.respondPengiriman(widget.token, widget.pengiriman.id, status);
      setState(() {
        _currentStatus = status;
        _isResponding = false;
      });

      if (status == 'diterima') {
        _startPolling();
      } else {
        _pollingTimer?.cancel();
      }

      if (mounted) {
        if (status == 'diterima') {
          NotificationHelper.showSuccess('Tugas diterima');
        } else {
          NotificationHelper.showWarning('Tugas ditolak');
        }
      }
    } catch (e) {
      setState(() => _isResponding = false);
      if (mounted) {
        NotificationHelper.showError('Gagal merespon: $e');
      }
    }
  }

  Future<void> _confirmTolak() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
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
                color: Colors.red.withOpacity(0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.cancel_outlined, color: Colors.red, size: 18),
            ),
            const SizedBox(width: 12),
            Text(
              'Tolak Tugas?',
              style: TextStyle(fontSize: ResponsiveHelper.sp(dialogContext, 16), fontWeight: FontWeight.w800),
            ),
          ],
        ),
        content: Text(
          'Kamu yakin ingin menolak tugas pengiriman ini? Tindakan ini tidak bisa dibatalkan.',
          style: TextStyle(fontSize: ResponsiveHelper.sp(dialogContext, 13), color: Colors.grey.shade600),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            style: TextButton.styleFrom(
              foregroundColor: Colors.grey.shade700,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            ),
            child: Text('Batal', style: TextStyle(fontSize: ResponsiveHelper.sp(dialogContext, 13), fontWeight: FontWeight.w700)),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              elevation: 0,
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            child: Text(
              'Ya, Tolak',
              style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(dialogContext, 13), fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
    if (confirm == true) {
      _respondTugas('ditolak');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey[100],
      appBar: AppBar(
        // FIX: sebelumnya judul AppBar adalah "Pengiriman TRL-2026080..."
        // yang kepanjangan dan selalu kepotong di HP mana pun. Sekarang
        // judul diringkas jadi "Detail Pengiriman" (fixed, selalu muat),
        // dengan ID pesanan penuh ditampilkan sebagai subjudul kecil di
        // bawahnya. ID lengkap tetap ada juga di card "Info Pesanan".
        titleSpacing: 0,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              'Detail Pengiriman',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 17),
                fontWeight: FontWeight.w700,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            Text(
              PesananFormatHelper.formatNomorTransaksi(widget.pengiriman.pesananId, widget.pengiriman.createdAt),
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 11.5),
                fontWeight: FontWeight.w400,
                color: Colors.white.withOpacity(0.85),
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
        backgroundColor: const Color(0xFF2A8A26),
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: SafeArea(
        top: false,
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4),
            ResponsiveHelper.wp(context, 4),
            ResponsiveHelper.wp(context, 4),
            // Tambahan padding bawah menghormati gesture-nav/tombol nav
            // supaya tombol aksi (Terima/Tolak/Update) tidak mepet tepi layar.
            ResponsiveHelper.wp(context, 4) + ResponsiveHelper.bottomSafeAreaPadding(context),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _buildStatusCard(),
              const SizedBox(height: 12),
              _buildPesananCard(),
              const SizedBox(height: 12),
              _buildLokasiPelangganCard(),
              const SizedBox(height: 12),
              _buildDetailProdukCard(),
              const SizedBox(height: 12),
              if (_currentStatus == 'menunggu_konfirmasi')
                _buildKonfirmasiCard()
              else if (_currentStatus == 'ditolak')
                _buildDitolakCard()
              else if (_currentStatus != 'selesai') ...[
                _buildCatatanCard(),
                const SizedBox(height: 12),
                if (_nextStatus(_currentStatus) == 'tiba') ...[
                  _buildBuktiCard(),
                  const SizedBox(height: 12),
                ],
                _buildUpdateButton(),
              ] else
                _buildSelesaiCard(),
            ],
          ),
        ),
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
          Text('Status Pengiriman', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey)),
          const SizedBox(height: 8),
          // Progress steps
          _buildStatusStepper(),
        ],
      ),
    );
  }

  // Catatan: _buildStep() dan _buildStepLine() di file sebelumnya tidak
  // pernah dipanggil (dead code) — logic stepper yang benar-benar dipakai
  // ada di _buildStatusStepper() di bawah. Dihapus supaya tidak
  // membingungkan; kalau dibutuhkan lagi bisa dibuat ulang.

  int _getCurrentStepIndex() {
    final statuses = ['menuju_lokasi', 'tiba', 'selesai'];
    if (['menunggu_konfirmasi', 'ditolak'].contains(_currentStatus)) return -1;
    final idx = statuses.indexOf(_currentStatus);
    return idx < 0 ? -1 : idx;
  }

  Widget _buildStatusStepper() {
    final steps = ['Menuju Lokasi', 'Tiba di Lokasi', 'Selesai'];
    final currentStepIndex = _getCurrentStepIndex();
    // Ukuran lingkaran step & label ikut scale ke lebar layar supaya tetap
    // proporsional di HP kecil maupun tablet.
    final circleSize = ResponsiveHelper.wp(context, 8.5).clamp(28.0, 40.0);
    final labelWidth = ResponsiveHelper.wp(context, 18.7).clamp(60.0, 90.0);

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: List.generate(steps.length * 2 - 1, (index) {
        if (index.isOdd) {
          final stepBeforeIndex = index ~/ 2;
          final isActive = stepBeforeIndex < currentStepIndex;
          return Expanded(
            child: Container(
              height: 2,
              margin: EdgeInsets.only(top: circleSize / 2),
              color: isActive ? primaryGreen : Colors.grey.shade300,
            ),
          );
        } else {
          final stepIndex = index ~/ 2;
          final isActive = stepIndex <= currentStepIndex;
          return Column(
            children: [
              Container(
                width: circleSize,
                height: circleSize,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: isActive ? primaryGreen : Colors.grey.shade300,
                ),
                child: isActive
                    ? Icon(Icons.check, color: Colors.white, size: circleSize * 0.55)
                    : null,
              ),
              const SizedBox(height: 6),
              SizedBox(
                width: labelWidth,
                child: Text(
                  steps[stepIndex],
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 11),
                    color: isActive ? primaryGreen : Colors.grey.shade400,
                    fontWeight: isActive ? FontWeight.w600 : FontWeight.w400,
                  ),
                ),
              ),
            ],
          );
        }
      }),
    );
  }

  Widget _buildPesananCard() {
    final pesanan = widget.pengiriman.pesanan;
    final namaPembeli = pesanan?.namaPembeli?.trim();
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
          Text('Info Pesanan', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w600)),
          const SizedBox(height: 12),
          if (pesanan != null) ...[
            _infoRow(Icons.tag, 'ID Pesanan', PesananFormatHelper.formatNomorTransaksi(pesanan.id, pesanan.createdAt)),
            const SizedBox(height: 8),
            _infoRow(
              Icons.person_outline,
              'Nama Pembeli',
              namaPembeli == null || namaPembeli.isEmpty
                  ? 'Tidak tersedia'
                  : namaPembeli,
            ),
            const SizedBox(height: 8),
            _infoRow(
              Icons.location_on_outlined,
              'Alamat',
              LocationHelper.removePlusCodes(pesanan.alamatPengiriman),
            ),
            if (pesanan.metodePembayaran != null && pesanan.metodePembayaran!.isNotEmpty) ...[
              const SizedBox(height: 8),
              _infoBadgeRow(
                Icons.credit_card,
                'Metode Pembayaran',
                _buildMetodePembayaranBadge(pesanan.metodePembayaran),
              ),
            ],
            const SizedBox(height: 8),
            Builder(builder: (_) {
              final subtotalProduk = (pesanan.detailPesanan)
                  .fold<double>(0.0, (sum, item) => sum + (item.subtotal));

              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _infoRow(Icons.payments_outlined, 'Subtotal Produk', _formatRupiah(subtotalProduk)),
                  const SizedBox(height: 8),
                  _infoRow(Icons.local_shipping_outlined, 'Biaya Pengiriman', _formatRupiah(pesanan.ongkir)),
                  const SizedBox(height: 8),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(Icons.payments_outlined, size: 18, color: Color(0xFF2A8A26)),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Total Pembayaran', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey)),
                            Text(
                              _formatRupiah(pesanan.totalHarga),
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 14),
                                fontWeight: FontWeight.w700,
                                color: const Color(0xFF2A8A26),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ],
              );
            }),
            if (pesanan.catatan != null && pesanan.catatan!.isNotEmpty) ...[
              const SizedBox(height: 8),
              _infoRow(Icons.note_outlined, 'Catatan', pesanan.catatan!),
            ],
          ] else
            Text('Data pesanan tidak tersedia', style: TextStyle(color: Colors.grey, fontSize: ResponsiveHelper.sp(context, 13))),
        ],
      ),
    );
  }

  Widget _buildLokasiPelangganCard() {
    final pesanan = widget.pengiriman.pesanan;
    if (pesanan == null) {
      return const SizedBox();
    }

    final hasCoordinates = pesanan.latitude != null && pesanan.longitude != null;
    final destination = hasCoordinates
        ? LatLng(pesanan.latitude!, pesanan.longitude!)
        : null;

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
          Text('Lokasi Pelanggan', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w600)),
          const SizedBox(height: 12),
          if (hasCoordinates && destination != null) ...[
            SizedBox(
              // Tinggi peta proporsional ke tinggi layar (bukan fixed 180px)
              // supaya di tablet petanya tidak terlihat kekecilan.
              height: ResponsiveHelper.hp(context, 22).clamp(160.0, 260.0),
              child: Stack(
                children: [
                  Positioned.fill(
                    child: FlutterMap(
                      options: MapOptions(
                        initialCenter: destination,
                        initialZoom: 15,
                        interactionOptions: const InteractionOptions(
                          flags:
                              InteractiveFlag.drag |
                              InteractiveFlag.flingAnimation |
                              InteractiveFlag.pinchZoom |
                              InteractiveFlag.doubleTapZoom,
                        ),
                      ),
                      children: [
                        TileLayer(
                          urlTemplate:
                              'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                          userAgentPackageName: 'com.coglinetech.trolia',
                        ),
                        MarkerLayer(
                          markers: [
                            Marker(
                              point: destination,
                              width: 40,
                              height: 40,
                              child: const Icon(
                                Icons.location_on,
                                color: Color(0xFF2A8A26),
                                size: 32,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Positioned(
                    left: 4,
                    right: 4,
                    bottom: 4,
                    child: IgnorePointer(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 6,
                          vertical: 3,
                        ),
                        
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _openGoogleMaps,
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryGreen,
                foregroundColor: Colors.white,
                padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.7)),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text(
                'Buka di Google Maps',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openGoogleMaps() async {
    final pesanan = widget.pengiriman.pesanan;
    if (pesanan == null) return;

    final Uri url;
    if (pesanan.latitude != null && pesanan.longitude != null) {
      url = Uri.parse('https://www.google.com/maps/dir/?api=1&destination=${pesanan.latitude},${pesanan.longitude}');
    } else {
      final encodedAddress = Uri.encodeComponent(pesanan.alamatPengiriman);
      url = Uri.parse('https://www.google.com/maps/dir/?api=1&destination=$encodedAddress');
    }

    if (!await launchUrl(url, mode: LaunchMode.externalApplication)) {
      if (mounted) {
        NotificationHelper.showError('Gagal membuka Google Maps');
      }
    }
  }

  Widget _infoRow(IconData icon, String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 18, color: const Color(0xFF2A8A26)),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey)),
              Text(value, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13))),
            ],
          ),
        ),
      ],
    );
  }

  Widget _infoBadgeRow(IconData icon, String label, Widget badge) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 18, color: const Color(0xFF2A8A26)),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey)),
              const SizedBox(height: 4),
              badge,
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildMetodePembayaranBadge(String? metode) {
    final isCod = metode?.toLowerCase() == 'cash';
    final label = isCod ? 'COD (Belum Bayar)' : 'Transfer Manual (Sudah Bayar)';
    final accentColor = isCod ? const Color(0xFFEF9F27) : const Color(0xFF639922);
    final borderColor = isCod ? const Color(0xFFFAC775) : const Color(0xFFC0DD97);
    final icon = isCod ? Icons.payments_outlined : Icons.check_circle_outline;

    return Container(
      padding: const EdgeInsets.fromLTRB(8, 5, 12, 5),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: borderColor, width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 15, color: accentColor),
          const SizedBox(width: 6),
          Text(
            label,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w500, color: const Color(0xFF2C2C2A)),
          ),
        ],
      ),
    );
  }

  Widget _buildDetailProdukCard() {
    final pesanan = widget.pengiriman.pesanan;
    final items = pesanan?.detailPesanan ?? [];
    final thumbSize = ResponsiveHelper.wp(context, 11.7).clamp(40.0, 56.0);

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
            'Detail Produk (${items.length} item)',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 12),
          if (items.isEmpty)
            Text('Tidak ada produk pada pesanan ini.', style: TextStyle(color: Colors.grey, fontSize: ResponsiveHelper.sp(context, 13))),
          ...List.generate(items.length, (index) {
            final detail = items[index];
            final foto = detail.barang?.foto;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: SizedBox(
                        width: thumbSize,
                        height: thumbSize,
                        child: foto != null && foto.isNotEmpty
                            ? Image.network(
                                foto,
                                fit: BoxFit.cover,
                                errorBuilder: (_, __, ___) => Container(
                                  color: Colors.grey[100],
                                  child: const Icon(Icons.image_not_supported, color: Colors.grey),
                                ),
                              )
                            : Container(
                                color: Colors.grey[100],
                                child: const Icon(Icons.image, color: Colors.grey),
                              ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            detail.barang?.nama ?? 'Produk tidak tersedia',
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w600),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 4),
                          Text(
                            _formatRupiah(detail.hargaSatuan),
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: Colors.grey[100],
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        'x${detail.jumlah}',
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), fontWeight: FontWeight.w700),
                      ),
                    ),
                  ],
                ),
                if (index < items.length - 1) const SizedBox(height: 12),
              ],
            );
          }),
        ],
      ),
    );
  }

  Widget _buildCatatanCard() {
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
          Text('Catatan (Opsional)', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w600)),
          const SizedBox(height: 8),
          TextField(
            controller: _catatanController,
            minLines: 2,
            maxLines: 4,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
            decoration: InputDecoration(
              hintText: 'Tambahkan catatan pengiriman...',
              hintStyle: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: Color(0xFF2A8A26), width: 2),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBuktiCard() {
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
          Text('Foto Bukti Pengiriman', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w600)),
          const SizedBox(height: 4),
          Text('Wajib diisi untuk menandai tiba di lokasi', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey)),
          const SizedBox(height: 12),
          GestureDetector(
            onTap: _pickPhoto,
            child: Container(
              width: double.infinity,
              // Tinggi area foto proporsional ke tinggi layar, dengan batas
              // atas-bawah supaya tetap wajar di HP kecil maupun tablet.
              height: ResponsiveHelper.hp(context, 19).clamp(140.0, 220.0),
              decoration: BoxDecoration(
                color: Colors.grey[100],
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: _buktiPhoto != null ? const Color(0xFF2A8A26) : Colors.grey[300]!,
                  width: _buktiPhoto != null ? 2 : 1,
                ),
              ),
              child: _buktiPhoto != null
                  ? ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Image.file(_buktiPhoto!, fit: BoxFit.cover),
                    )
                  : Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.camera_alt_outlined, size: ResponsiveHelper.wp(context, 10.7), color: Colors.grey),
                        const SizedBox(height: 8),
                        Text('Tap untuk ambil foto', style: TextStyle(color: Colors.grey, fontSize: ResponsiveHelper.sp(context, 13))),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildUpdateButton() {
    return SizedBox(
      width: double.infinity,
      child: ElevatedButton(
        onPressed: _isUpdating ? null : _updateStatus,
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFF2A8A26),
          disabledBackgroundColor: Colors.grey[400],
          padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2.2)),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        ),
        child: _isUpdating
            ? const SizedBox(
                height: 20,
                width: 20,
                child: CircularProgressIndicator(
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                  strokeWidth: 2,
                ),
              )
            : Text(
                _nextStatusLabel(_currentStatus),
                style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.bold),
              ),
      ),
    );
  }

  Widget _buildSelesaiCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 5.3)),
      decoration: BoxDecoration(
        color: Colors.green[50],
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.green),
      ),
      child: Column(
        children: [
          Icon(Icons.check_circle, size: ResponsiveHelper.wp(context, 12.8), color: Colors.green),
          const SizedBox(height: 8),
          Text(
            'Pengiriman Selesai',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.bold, color: Colors.green),
          ),
          const SizedBox(height: 4),
          Text(
            'Terima kasih telah menyelesaikan pengiriman ini',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey),
          ),
        ],
      ),
    );
  }

  Widget _buildKonfirmasiCard() {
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
            'Ada tugas pengiriman baru',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 4),
          Text(
            'Terima atau tolak tugas pengiriman ini?',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: _isResponding ? null : _confirmTolak,
                  style: OutlinedButton.styleFrom(
                    side: const BorderSide(color: Colors.red),
                    disabledForegroundColor: Colors.grey[400],
                    padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2)),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                  child: _isResponding
                      ? const SizedBox(
                          height: 18,
                          width: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.red),
                          ),
                        )
                      : Text('Tolak', style: TextStyle(color: Colors.red, fontWeight: FontWeight.w600, fontSize: ResponsiveHelper.sp(context, 14))),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: ElevatedButton(
                  onPressed: _isResponding ? null : () => _respondTugas('diterima'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF2A8A26),
                    disabledBackgroundColor: Colors.grey[400],
                    padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2)),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                  child: _isResponding
                      ? const SizedBox(
                          height: 18,
                          width: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                          ),
                        )
                      : Text('Terima Tugas', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: ResponsiveHelper.sp(context, 14))),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildDitolakCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 5.3)),
      decoration: BoxDecoration(
        color: Colors.red[50],
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.red),
      ),
      child: Column(
        children: [
          Icon(Icons.cancel, size: ResponsiveHelper.wp(context, 12.8), color: Colors.red),
          const SizedBox(height: 8),
          Text(
            'Tugas Ditolak',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.bold, color: Colors.red),
          ),
          const SizedBox(height: 4),
          Text(
            'Tugas pengiriman ini telah ditolak',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey),
          ),
        ],
      ),
    );
  }
}