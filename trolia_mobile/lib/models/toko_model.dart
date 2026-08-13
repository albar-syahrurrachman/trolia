class TokoModel {
  final int id;
  final String nama;
  final String alamat;
  final String? telepon;
  final double latitude;
  final double longitude;
  final String? jamBuka;
  final String? jamTutup;

  TokoModel({
    required this.id,
    required this.nama,
    required this.alamat,
    this.telepon,
    required this.latitude,
    required this.longitude,
    this.jamBuka,
    this.jamTutup,
  });

  factory TokoModel.fromJson(Map<String, dynamic> json) {
    return TokoModel(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      nama: json['nama'] ?? '-',
      alamat: json['alamat'] ?? '-',
      telepon: json['telepon'],
      latitude: double.tryParse(json['latitude']?.toString() ?? '') ?? 0.0,
      longitude: double.tryParse(json['longitude']?.toString() ?? '') ?? 0.0,
      jamBuka: json['jam_buka'],
      jamTutup: json['jam_tutup'],
    );
  }
}
