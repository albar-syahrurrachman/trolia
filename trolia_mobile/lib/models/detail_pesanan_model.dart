import 'barang_model.dart';

class DetailPesananModel {
  final int id;
  final int pesananId;
  final int barangId;
  final int jumlah;
  final double hargaSatuan;
  final double subtotal;
  final BarangModel? barang;

  DetailPesananModel({
    required this.id,
    required this.pesananId,
    required this.barangId,
    required this.jumlah,
    required this.hargaSatuan,
    required this.subtotal,
    this.barang,
  });

  factory DetailPesananModel.fromJson(Map<String, dynamic> json) {
    return DetailPesananModel(
      id: json['id'] as int? ?? 0,
      pesananId: json['pesanan_id'] as int? ?? 0,
      barangId: json['barang_id'] as int? ?? 0,
      jumlah: json['jumlah'] as int? ?? 1,
      hargaSatuan: double.tryParse(json['harga_satuan']?.toString() ?? '0') ?? 0.0,
      subtotal: double.tryParse(json['subtotal']?.toString() ?? '0') ?? 0.0,
      barang: json['barang'] != null
          ? BarangModel.fromJson(json['barang'] as Map<String, dynamic>)
          : null,
    );
  }
}