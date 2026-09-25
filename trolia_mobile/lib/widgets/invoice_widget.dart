import 'package:flutter/material.dart';
import 'package:barcode_widget/barcode_widget.dart';
import '../helpers/pesanan_format_helper.dart';
import '../models/pesanan_model.dart';
import '../models/detail_pesanan_model.dart';
import '../models/toko_model.dart';

class InvoiceWidget extends StatelessWidget {
  final PesananModel pesanan;
  final List<DetailPesananModel> details;
  final TokoModel? toko;

  const InvoiceWidget({
    Key? key,
    required this.pesanan,
    required this.details,
    this.toko,
  }) : super(key: key);

  static const Color primaryGreen = Color(0xFF2A8A26);

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  String _formatTanggal(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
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
      return '${wibDate.day} ${months[wibDate.month]} ${wibDate.year}';
    } catch (_) {
      return dateString;
    }
  }

  String _formatWaktu(String dateString) {
    try {
      final utcDate = DateTime.parse(dateString).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
      return '${wibDate.hour.toString().padLeft(2, '0')}:${wibDate.minute.toString().padLeft(2, '0')} WIB';
    } catch (_) {
      return '';
    }
  }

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

  String _getMetodePengirimanLabel(String? metode) {
    switch (metode) {
      case 'pickup':
        return 'Pickup';
      case 'delivery':
        return 'Delivery';
      default:
        return '-';
    }
  }

  String get _kodeTransaksi =>
      PesananFormatHelper.formatNomorTransaksi(pesanan.id, pesanan.createdAt);

  Widget _dashedLine() {
    return LayoutBuilder(
      builder: (context, constraints) {
        const dashWidth = 6.0;
        const dashSpace = 4.0;
        final count = (constraints.maxWidth / (dashWidth + dashSpace)).floor();
        return Row(
          children: List.generate(
            count,
            (_) => Container(
              width: dashWidth,
              height: 1,
              color: Colors.grey.shade300,
              margin: const EdgeInsets.only(right: dashSpace),
            ),
          ),
        );
      },
    );
  }

  Widget _rowInfo(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(
              label,
              style: const TextStyle(fontSize: 12, color: Colors.black87),
            ),
          ),
          const Text(': ', style: TextStyle(fontSize: 12)),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }

  Widget _footerContact(IconData icon, String value) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: Colors.black54),
        const SizedBox(height: 3),
        Text(
          value,
          style: const TextStyle(fontSize: 9.5, color: Colors.black54),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final isPickup = pesanan.alamatPengiriman == 'Ambil di Toko';
    final subtotal = pesanan.totalHarga - pesanan.ongkir;

    return Container(
      width: 360,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Center(
            child: Image.asset(
              'assets/icon/icon.png',
              height: 70,
              errorBuilder: (_, __, ___) => const Text(
                'trolia',
                style: TextStyle(
                  fontSize: 30,
                  fontWeight: FontWeight.w900,
                  color: Color(0xFF1E1E1E),
                ),
              ),
            ),
          ),
          const SizedBox(height: 10),
          Center(
            child: Text(
              toko?.nama ?? '-',
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: Colors.black87,
              ),
            ),
          ),
          const SizedBox(height: 4),
          Center(
            child: Text(
              toko?.alamat ?? '-',
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 11,
                color: Colors.black54,
                height: 1.4,
              ),
            ),
          ),
          const SizedBox(height: 2),
          Center(
            child: Text(
              'Telp. ${toko?.telepon ?? '-'}',
              style: const TextStyle(fontSize: 11, color: Colors.black54),
            ),
          ),
          const SizedBox(height: 16),
          _dashedLine(),
          const SizedBox(height: 16),
          const Center(
            child: Text(
              'STRUK PEMBELIAN',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.5,
              ),
            ),
          ),
          const SizedBox(height: 14),
          _rowInfo('No. Transaksi', _kodeTransaksi),
          _rowInfo('Tanggal', _formatTanggal(pesanan.createdAt)),
          _rowInfo('Waktu', _formatWaktu(pesanan.createdAt)),
          _rowInfo(
            'Metode Pembelian',
            _getMetodePengirimanLabel(pesanan.metodePengiriman),
          ),
          _rowInfo(
            'Metode Bayar',
            _getMetodePembayaranLabel(pesanan.metodePembayaran),
          ),
          const SizedBox(height: 8),
          _dashedLine(),
          const SizedBox(height: 14),
          const Row(
            children: [
              Expanded(
                flex: 3,
                child: Text(
                  'PRODUK',
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800),
                ),
              ),
              Expanded(
                flex: 1,
                child: Text(
                  'QTY',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800),
                ),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  'HARGA',
                  textAlign: TextAlign.right,
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ...details.map(
            (d) => Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    flex: 3,
                    child: Text(
                      d.barang?.nama ?? 'Barang #${d.barangId}',
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  Expanded(
                    flex: 1,
                    child: Text(
                      '${d.jumlah}',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 12.5),
                    ),
                  ),
                  Expanded(
                    flex: 2,
                    child: Text(
                      _formatRupiah(d.subtotal),
                      textAlign: TextAlign.right,
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          _dashedLine(),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Subtotal', style: TextStyle(fontSize: 12.5)),
              Text(
                _formatRupiah(subtotal),
                style: const TextStyle(fontSize: 12.5),
              ),
            ],
          ),
          const SizedBox(height: 6),
          if (isPickup) ...[
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.grey.shade50,
                border: Border.all(color: Colors.grey.shade200),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Info Pengambilan',
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    toko?.nama ?? pesanan.toko?.nama ?? '-',
                    style: const TextStyle(
                      fontSize: 12.2,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    toko?.alamat ?? pesanan.toko?.alamat ?? '-',
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: Colors.black54,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
          ] else ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Ongkir', style: TextStyle(fontSize: 12.5)),
                Text(
                  pesanan.ongkir > 0 ? _formatRupiah(pesanan.ongkir) : 'Gratis',
                  style: const TextStyle(fontSize: 12.5),
                ),
              ],
            ),
            const SizedBox(height: 10),
          ],
          _dashedLine(),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'TOTAL',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
              ),
              Text(
                _formatRupiah(pesanan.totalHarga),
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w900,
                  color: primaryGreen,
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              border: Border.all(color: Colors.grey.shade300),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Column(
              children: [
                Icon(
                  Icons.receipt_long_rounded,
                  size: 20,
                  color: Colors.black54,
                ),
                SizedBox(height: 6),
                Text(
                  'Terima kasih telah berbelanja di Trolia!',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
                ),
                SizedBox(height: 4),
                Text(
                  'Barang yang dibeli tidak dapat dikembalikan\nkecuali terdapat cacat produksi.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 10.5,
                    color: Colors.black54,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          _dashedLine(),
          const SizedBox(height: 18),
          Center(
            child: BarcodeWidget(
              barcode: Barcode.code128(),
              data: _kodeTransaksi,
              width: 220,
              height: 60,
              drawText: false,
            ),
          ),
          const SizedBox(height: 6),
          Center(
            child: Text(
              _kodeTransaksi,
              style: const TextStyle(
                fontSize: 11,
                letterSpacing: 1,
                color: Colors.black54,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
