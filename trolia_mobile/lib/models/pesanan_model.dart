import 'detail_pesanan_model.dart';
import 'toko_model.dart';

class PesananModel {
  final int id;
  final int userId;
  final String? namaPembeli;
  final String status;
  final double totalHarga;
  final String alamatPengiriman;
  final String? catatan;
  final String createdAt;
  final int? firstProductId;
  final String? firstProductName;
  final String? firstProductFoto;
  final int firstProductQty;
  final int totalProducts;
  final String? metodePembayaran;
  final double ongkir;
  final double? latitude;
  final double? longitude;
  final String? kodePengambilan;
  final String? siapDiambilAt;
  final String? alasanPembatalan;
  final String? dibatalkanOleh;
  final String? dibatalkanAt;
  final String? metodePengiriman;
  final TokoModel? toko;
  final bool luarJamOperasional;
  final List<DetailPesananModel> detailPesanan;

  PesananModel({
    required this.id,
    required this.userId,
    this.namaPembeli,
    required this.status,
    required this.totalHarga,
    required this.alamatPengiriman,
    this.catatan,
    required this.createdAt,
    this.firstProductId,
    this.firstProductName,
    this.firstProductFoto,
    this.firstProductQty = 0,
    this.totalProducts = 0,
    this.metodePembayaran,
    this.ongkir = 0,
    this.latitude,
    this.longitude,
    this.kodePengambilan,
    this.siapDiambilAt,
    this.alasanPembatalan,
    this.dibatalkanOleh,
    this.dibatalkanAt,
    this.metodePengiriman,
    this.toko,
    this.luarJamOperasional = false,
    this.detailPesanan = const [],
  });

  /// Create PesananModel from JSON
  factory PesananModel.fromJson(Map<String, dynamic> json) {
    final metode = (json['metode'] ?? json['metode_pembayaran'] ?? '')
        .toString()
        .toLowerCase();

    return PesananModel(
      id: json['id'] as int? ?? 0,
      userId: json['user_id'] as int? ?? 0,
      namaPembeli: json['nama_pembeli']?.toString(),
      status: json['status'] as String? ?? '',
      totalHarga:
          double.tryParse(json['total_harga']?.toString() ?? '0') ?? 0.0,
      alamatPengiriman: json['alamat_pengiriman'] as String? ?? '',
      catatan: json['catatan'] as String?,
      createdAt: json['created_at'] as String? ?? '',
      firstProductId: json['first_product_id'] as int?,
      firstProductName: json['first_product_name'] as String?,
      firstProductFoto: json['first_product_foto'] as String?,
      firstProductQty: json['first_product_qty'] as int? ?? 0,
      totalProducts: json['total_products'] as int? ?? 0,
      metodePembayaran: metode,
      ongkir: double.tryParse(json['ongkir']?.toString() ?? '0') ?? 0.0,
      latitude: json['latitude'] != null
          ? double.tryParse(json['latitude'].toString())
          : null,
      longitude: json['longitude'] != null
          ? double.tryParse(json['longitude'].toString())
          : null,
      kodePengambilan: json['kode_pengambilan'] as String?,
      siapDiambilAt: json['siap_diambil_at'] as String?,
      alasanPembatalan: json['alasan_pembatalan'] as String?,
      dibatalkanOleh: json['dibatalkan_oleh'] as String?,
      dibatalkanAt: json['dibatalkan_at'] as String?,
      metodePengiriman: json['metode_pengiriman'] as String?,
      toko: json['toko'] != null
          ? TokoModel.fromJson(Map<String, dynamic>.from(json['toko'] as Map))
          : null,
      luarJamOperasional:
          json['luar_jam_operasional'] == true ||
          json['luar_jam_operasional'] == 1,
      detailPesanan: (json['detail_pesanan'] as List<dynamic>? ?? [])
          .map(
            (item) => DetailPesananModel.fromJson(item as Map<String, dynamic>),
          )
          .toList(),
    );
  }

  /// Convert PesananModel to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'user_id': userId,
      'nama_pembeli': namaPembeli,
      'status': status,
      'total_harga': totalHarga,
      'alamat_pengiriman': alamatPengiriman,
      'catatan': catatan,
      'created_at': createdAt,
      'first_product_id': firstProductId,
      'first_product_name': firstProductName,
      'first_product_foto': firstProductFoto,
      'first_product_qty': firstProductQty,
      'total_products': totalProducts,
      'metode_pembayaran': metodePembayaran,
      'ongkir': ongkir,
      'latitude': latitude,
      'longitude': longitude,
      'kode_pengambilan': kodePengambilan,
      'siap_diambil_at': siapDiambilAt,
      'alasan_pembatalan': alasanPembatalan,
      'dibatalkan_oleh': dibatalkanOleh,
      'dibatalkan_at': dibatalkanAt,
      'metode_pengiriman': metodePengiriman,
      'luar_jam_operasional': luarJamOperasional,
      'toko': toko != null
          ? {
              'id': toko!.id,
              'nama': toko!.nama,
              'alamat': toko!.alamat,
              'telepon': toko!.telepon,
              'latitude': toko!.latitude,
              'longitude': toko!.longitude,
              'jam_buka': toko!.jamBuka,
              'jam_tutup': toko!.jamTutup,
            }
          : null,
    };
  }
}
