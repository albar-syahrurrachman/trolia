class AlamatModel {
  final int id;
  final String label;
  final String namaPenerima;
  final String nomorWhatsapp;
  final String alamatLengkap;
  final bool isUtama;
  final double? latitude;
  final double? longitude;
  final DateTime? createdAt;
  final DateTime? updatedAt;

  AlamatModel({
    required this.id,
    required this.label,
    required this.namaPenerima,
    required this.nomorWhatsapp,
    required this.alamatLengkap,
    required this.isUtama,
    this.latitude,
    this.longitude,
    this.createdAt,
    this.updatedAt,
  });

  factory AlamatModel.fromJson(Map<String, dynamic> json) {
    return AlamatModel(
      id: json['id'] as int,
      label: json['label']?.toString() ?? 'Lainnya',
      namaPenerima: json['nama_penerima']?.toString() ?? '',
      nomorWhatsapp: json['nomor_whatsapp']?.toString() ?? '',
      alamatLengkap: json['alamat_lengkap']?.toString() ?? '',
      isUtama: json['is_utama'] == 1 || json['is_utama'] == true,
      latitude: json['latitude'] != null
          ? double.tryParse(json['latitude'].toString())
          : null,
      longitude: json['longitude'] != null
          ? double.tryParse(json['longitude'].toString())
          : null,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'].toString())
          : null,
      updatedAt: json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'].toString())
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'label': label,
      'nama_penerima': namaPenerima,
      'nomor_whatsapp': nomorWhatsapp,
      'alamat_lengkap': alamatLengkap,
      'is_utama': isUtama ? 1 : 0,
      'latitude': latitude,
      'longitude': longitude,
      'created_at': createdAt?.toIso8601String(),
      'updated_at': updatedAt?.toIso8601String(),
    };
  }

  AlamatModel copyWith({
    int? id,
    String? label,
    String? namaPenerima,
    String? nomorWhatsapp,
    String? alamatLengkap,
    bool? isUtama,
    double? latitude,
    double? longitude,
    DateTime? createdAt,
    DateTime? updatedAt,
  }) {
    return AlamatModel(
      id: id ?? this.id,
      label: label ?? this.label,
      namaPenerima: namaPenerima ?? this.namaPenerima,
      nomorWhatsapp: nomorWhatsapp ?? this.nomorWhatsapp,
      alamatLengkap: alamatLengkap ?? this.alamatLengkap,
      isUtama: isUtama ?? this.isUtama,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
    );
  }
}
