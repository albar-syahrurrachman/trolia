import 'pesanan_model.dart';

class KurirPengirimanModel {
  final int id;
  final int pesananId;
  final int kurirId;
  final String status;
  final String? catatan;
  final String createdAt;
  final String? updatedAt;
  final PesananModel? pesanan;

  KurirPengirimanModel({
    required this.id,
    required this.pesananId,
    required this.kurirId,
    required this.status,
    this.catatan,
    required this.createdAt,
    this.updatedAt,
    this.pesanan,
  });

  factory KurirPengirimanModel.fromJson(Map<String, dynamic> json) {
    return KurirPengirimanModel(
      id: json['id'] as int,
      pesananId: json['pesanan_id'] as int,
      kurirId: json['kurir_id'] as int,
      status: json['status'] as String? ?? 'menunggu_konfirmasi',
      catatan: json['catatan'] as String?,
      createdAt: json['created_at'] as String? ?? '',
      updatedAt: json['updated_at'] as String? ?? json['updatedAt'] as String?,
      pesanan: json['pesanan'] != null
          ? PesananModel.fromJson(json['pesanan'] as Map<String, dynamic>)
          : null,
    );
  }
}