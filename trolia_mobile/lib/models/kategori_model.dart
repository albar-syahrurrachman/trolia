class KategoriModel {
  final int id;
  final String nama;
  final String? deskripsi;
  final String? gambar;

  KategoriModel({
    required this.id,
    required this.nama,
    this.deskripsi,
    this.gambar,
  });

  factory KategoriModel.fromJson(Map<String, dynamic> json) {
    return KategoriModel(
      id: json['id'] as int? ?? 0,
      nama: json['nama'] as String? ?? '',
      deskripsi: json['deskripsi'] as String?,
      gambar: json['gambar'] as String?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nama': nama,
      'deskripsi': deskripsi,
      'gambar': gambar,
    };
  }
}
