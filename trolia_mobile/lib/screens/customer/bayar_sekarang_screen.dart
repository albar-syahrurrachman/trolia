import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import '../../models/pesanan_model.dart';
import '../../services/pesanan_service.dart';
import '../../services/storage_service.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/pesanan_format_helper.dart';
import 'customer_home_screen.dart';

class BayarSekarangScreen extends StatefulWidget {
  final PesananModel pesanan;

  const BayarSekarangScreen({Key? key, required this.pesanan}) : super(key: key);

  @override
  State<BayarSekarangScreen> createState() => _BayarSekarangScreenState();
}

class _BayarSekarangScreenState extends State<BayarSekarangScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();
  String _selectedMetode = '';
  bool _isLoadingRekening = true;
  bool _isSubmitting = false;
  String? _rekeningError;
  List<dynamic> _rekenings = [];
  File? _selectedImage;

  @override
  void initState() {
    super.initState();
    _loadRekenings();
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
      setState(() {
        _isLoadingRekening = false;
      });
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (m) => '.',
    )}';
  }

  Future<void> _pickImage() async {
    try {
      final picker = ImagePicker();
      final picked = await picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 80,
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

  Future<void> _submitTransfer() async {
    if (_selectedImage == null) {
      NotificationHelper.showWarning('Silakan pilih gambar bukti transfer terlebih dahulu');
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        throw Exception('Token tidak ditemukan');
      }
      await PesananService.submitPembayaranTransfer(
        token,
        widget.pesanan.id,
        widget.pesanan.totalHarga,
        _selectedImage!,
      );
      NotificationHelper.showSuccess('Bukti transfer berhasil dikirim');
      CustomerHomeScreen.notifRefreshTrigger.value++;
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      NotificationHelper.showError('Gagal mengirim bukti transfer: $e');
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Future<void> _submitCOD() async {
    setState(() => _isSubmitting = true);

    try {
      final token = await _storageService.getToken();
      if (token == null || token.isEmpty) {
        throw Exception('Token tidak ditemukan');
      }
      await PesananService.submitPembayaranCod(
        token,
        widget.pesanan.id,
        widget.pesanan.totalHarga,
      );
      NotificationHelper.showSuccess('Pesanan COD berhasil dikonfirmasi');
      CustomerHomeScreen.notifRefreshTrigger.value++;
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      NotificationHelper.showError('Gagal konfirmasi COD: $e');
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  void _copyToClipboard(String text) {
    Clipboard.setData(ClipboardData(text: text));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kBgGrey,
      appBar: _buildAppBar(),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildInfoPesanan(),
            const SizedBox(height: 14),
            _buildPilihMetode(),
            if (_selectedMetode.isNotEmpty) ...[
              const SizedBox(height: 14),
              _buildDetailPembayaran(),
            ],
          ],
        ),
      ),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    return AppBar(
      backgroundColor: primaryGreen,
      elevation: 0,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back_rounded, color: Colors.white),
        onPressed: () => Navigator.pop(context),
      ),
      title: const Text(
        'Bayar Sekarang',
        style: TextStyle(
            color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800),
      ),
    );
  }

  Widget _buildInfoPesanan() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 8,
              offset: const Offset(0, 2)),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.receipt_rounded,
                    size: 18, color: primaryGreen),
              ),
              const SizedBox(width: 10),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Pesanan ${PesananFormatHelper.formatNomorTransaksi(widget.pesanan.id, widget.pesanan.createdAt)}',
                    style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF1E1E1E)),
                  ),
                  Text(
                    'Menunggu Pembayaran',
                    style: TextStyle(
                        fontSize: 11,
                        color: Colors.orange.shade700,
                        fontWeight: FontWeight.w600),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Total Pembayaran',
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
              Text(
                _formatRupiah(widget.pesanan.totalHarga),
                style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: primaryGreen),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildPilihMetode() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Pilih Metode Pembayaran',
          style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: Color(0xFF1E1E1E)),
        ),
        const SizedBox(height: 10),
        _metodeCard(
          value: 'transfer',
          icon: Icons.account_balance_rounded,
          label: 'Transfer Manual',
          subtitle: 'Upload bukti transfer setelah transaksi manual',
        ),
        const SizedBox(height: 8),
        _metodeCard(
          value: 'cash',
          icon: Icons.money_rounded,
          label: 'COD (Bayar di Tempat)',
          subtitle: 'Bayar tunai saat pesanan tiba',
        ),
      ],
    );
  }

  Widget _metodeCard({
    required String value,
    required IconData icon,
    required String label,
    required String subtitle,
  }) {
    final isSelected = _selectedMetode == value;
    return GestureDetector(
      onTap: () => setState(() => _selectedMetode = value),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected ? primaryGreen : Colors.grey.shade200,
            width: isSelected ? 2 : 1,
          ),
          boxShadow: [
            BoxShadow(
                color: Colors.black.withOpacity(0.04),
                blurRadius: 6,
                offset: const Offset(0, 2)),
          ],
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: isSelected
                    ? primaryGreen.withOpacity(0.1)
                    : Colors.grey.shade100,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon,
                  color: isSelected ? primaryGreen : Colors.grey.shade500,
                  size: 22),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(label,
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: isSelected
                              ? const Color(0xFF1E1E1E)
                              : Colors.grey.shade700)),
                  const SizedBox(height: 2),
                  Text(subtitle,
                      style: TextStyle(
                          fontSize: 11.5, color: Colors.grey.shade500)),
                ],
              ),
            ),
            Container(
              width: 20,
              height: 20,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(
                    color: isSelected ? primaryGreen : Colors.grey.shade300,
                    width: 2),
                color: isSelected ? primaryGreen : Colors.transparent,
              ),
              child: isSelected
                  ? const Icon(Icons.check_rounded,
                      color: Colors.white, size: 13)
                  : null,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDetailPembayaran() {
    if (_selectedMetode == 'transfer') return _buildTransferManualDetail();
    if (_selectedMetode == 'cash') return _buildCodInfo();
    return const SizedBox.shrink();
  }

  Widget _buildTransferManualDetail() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 8,
              offset: const Offset(0, 2)),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Transfer Manual',
              style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF1E1E1E))),
          const SizedBox(height: 14),
          if (_isLoadingRekening)
            const Center(child: CircularProgressIndicator(color: primaryGreen))
          else if (_rekeningError != null)
            Text(_rekeningError!, style: const TextStyle(color: Colors.red))
          else if (_rekenings.isEmpty)
            Text('Belum ada rekening tujuan yang aktif.',
                style: TextStyle(color: Colors.grey.shade700))
          else
            ..._rekenings.map((rekening) {
              final namaBank = (rekening['nama_bank'] ?? '-').toString();
              final nomor = rekening['nomor_rekening'] ?? '-';
              final atasNama = rekening['atas_nama'] ?? '-';
              final isBri = namaBank.trim().toUpperCase() == 'BRI';
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: kBgGrey,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          isBri
                              ? Image.asset('assets/images/bri.png', width: 22, height: 22)
                              : Icon(Icons.account_balance, size: 20, color: primaryGreen),
                          const SizedBox(width: 8),
                          Text(
                            isBri ? 'BANK BRI' : namaBank,
                            style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: isBri ? const Color(0xFF00529C) : const Color(0xFF1E1E1E)),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          Expanded(
                            child: Text(nomor,
                                style: const TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w700,
                                    color: primaryGreen)),
                          ),
                          GestureDetector(
                            onTap: () => _copyToClipboard(nomor),
                            child: Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: primaryGreen,
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: const Icon(Icons.copy_rounded,
                                  color: Colors.white, size: 16),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text('a.n. $atasNama',
                          style: TextStyle(
                              fontSize: 12, color: Colors.grey.shade600)),
                    ],
                  ),
                ),
              );
            }).toList(),
          const SizedBox(height: 14),
          const Text('Upload Bukti Transfer',
              style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF1E1E1E))),
          const SizedBox(height: 10),
          GestureDetector(
            onTap: _pickImage,
            child: Container(
              width: double.infinity,
              height: 180,
              decoration: BoxDecoration(
                color: kBgGrey,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: Colors.grey.shade300),
              ),
              child: _selectedImage != null
                  ? ClipRRect(
                      borderRadius: BorderRadius.circular(14),
                      child: Image.file(
                        _selectedImage!,
                        fit: BoxFit.cover,
                        width: double.infinity,
                      ),
                    )
                  : Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.cloud_upload_rounded,
                            size: 40, color: Colors.grey.shade500),
                        const SizedBox(height: 10),
                        Text('Ketuk untuk pilih gambar bukti transfer',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                                fontSize: 12, color: Colors.grey.shade600)),
                      ],
                    ),
            ),
          ),
          const SizedBox(height: 18),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _isSubmitting ? null : _submitTransfer,
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryGreen,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12)),
                elevation: 0,
              ),
              child: _isSubmitting
                  ? const SizedBox(
                      width: 20, height: 20,
                      child: CircularProgressIndicator(
                          color: Colors.white, strokeWidth: 2.2))
                  : const Text('Kirim Bukti Transfer',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 14,
                          fontWeight: FontWeight.w700)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCodInfo() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 8,
              offset: const Offset(0, 2)),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('COD (Bayar di Tempat)',
              style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF1E1E1E))),
          const SizedBox(height: 14),
          _buildInfoRow(Icons.check_circle_rounded,
              'Siapkan uang pas sebesar ${_formatRupiah(widget.pesanan.totalHarga)}'),
          _buildInfoRow(Icons.check_circle_rounded,
              'Pembayaran dilakukan saat pesanan tiba di lokasi kamu'),
          _buildInfoRow(Icons.check_circle_rounded,
              'Pastikan kamu berada di alamat pengiriman saat pesanan datang'),
          const SizedBox(height: 18),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _isSubmitting ? null : _submitCOD,
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryGreen,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12)),
                elevation: 0,
              ),
              child: _isSubmitting
                  ? const SizedBox(
                      width: 20, height: 20,
                      child: CircularProgressIndicator(
                          color: Colors.white, strokeWidth: 2.2))
                  : const Text('Konfirmasi Pesanan COD',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 14,
                          fontWeight: FontWeight.w700)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoRow(IconData icon, String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: primaryGreen, size: 18),
          const SizedBox(width: 10),
          Expanded(
            child: Text(text,
                style: TextStyle(
                    fontSize: 13,
                    color: Colors.grey.shade700,
                    height: 1.5)),
          ),
        ],
      ),
    );
  }
}
