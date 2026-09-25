class BarangFotoModel {
  final int id;
  final String url;
  final int urutan;

  BarangFotoModel({
    required this.id,
    required this.url,
    required this.urutan,
  });

  factory BarangFotoModel.fromJson(Map<String, dynamic> json) {
    return BarangFotoModel(
      id: json['id'] != null ? json['id'] as int : 0,
      url: json['url'] as String? ?? '',
      urutan: json['urutan'] as int? ?? 0,
    );
  }
}

class BarangModel {
  final int id;
  final String nama;
  final String? deskripsi;
  final double harga;
  final double hargaDasar;
  final double? hargaDiskon;
  final bool diskonAktif;
  final int? diskonPersen;
  final String satuan;
  final String? foto;
  final bool isAktif;
  final int kategoriBarangId;
  final String? merek;
  final String? berat;
  final String? dimensi;
  final double rating;
  final int jumlahUlasan;
  final int jumlahTerjual;
  final int stok;
  final String? kategoriNama;
  final List<BarangFotoModel> fotos;

  BarangModel({
    required this.id,
    required this.nama,
    this.deskripsi,
    required this.harga,
    this.hargaDasar = 0,
    this.hargaDiskon,
    this.diskonAktif = false,
    this.diskonPersen,
    required this.satuan,
    this.foto,
    required this.isAktif,
    required this.kategoriBarangId,
    this.merek,
    this.berat,
    this.dimensi,
    this.rating = 0,
    this.jumlahUlasan = 0,
    this.jumlahTerjual = 0,
    this.stok = 0,
    this.kategoriNama,
    this.fotos = const [],
  });

  factory BarangModel.fromJson(Map<String, dynamic> json) {
    String? fotoRaw = json['foto'] as String?;
    String? fotoUrl;
    if (fotoRaw != null && fotoRaw.isNotEmpty) {
      if (fotoRaw.startsWith('http')) {
        fotoUrl = fotoRaw;
      } else {
        fotoUrl = 'https://trolia.coglinetech.com/storage/$fotoRaw';
      }
    }

    List<BarangFotoModel> fotosList = [];
    if (json['fotos'] != null) {
      fotosList = (json['fotos'] as List)
          .map((f) => BarangFotoModel.fromJson(f))
          .toList();
    }

    return BarangModel(
      id: json['id'] as int? ?? 0,
      nama: json['nama'] as String? ?? '',
      deskripsi: json['deskripsi'] as String?,
      harga: double.tryParse(json['harga']?.toString() ?? '0') ?? 0.0,
      hargaDasar: double.tryParse(json['harga_dasar']?.toString() ?? json['harga']?.toString() ?? '0') ?? 0.0,
      hargaDiskon: json['harga_diskon'] != null
          ? double.tryParse(json['harga_diskon'].toString())
          : null,
      diskonAktif: json['diskon_aktif'] == true || json['diskon_aktif'] == 1,
      diskonPersen: json['diskon_persen'] != null
          ? int.tryParse(json['diskon_persen'].toString())
          : null,
      satuan: json['satuan'] as String? ?? '',
      foto: fotoUrl,
      isAktif: json['is_aktif'] == 1 || json['is_aktif'] == true,
      kategoriBarangId: json['kategori_barang_id'] as int? ?? 0,
      merek: json['merek'] as String?,
      berat: json['berat'] as String?,
      dimensi: json['dimensi'] as String?,
      rating: double.tryParse(json['rating']?.toString() ?? '0') ?? 0,
      jumlahUlasan: json['jumlah_ulasan'] as int? ?? 0,
      jumlahTerjual: json['jumlah_terjual'] as int? ?? 0,
      stok: json['stok'] as int? ?? 0,
      kategoriNama: json['kategori'] != null
          ? json['kategori']['nama'] as String?
          : null,
      fotos: fotosList,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nama': nama,
      'deskripsi': deskripsi,
      'harga': harga,
      'harga_dasar': hargaDasar,
      'harga_diskon': hargaDiskon,
      'diskon_aktif': diskonAktif,
      'diskon_persen': diskonPersen,
      'satuan': satuan,
      'foto': foto,
      'is_aktif': isAktif,
      'kategori_barang_id': kategoriBarangId,
      'merek': merek,
      'berat': berat,
      'dimensi': dimensi,
      'rating': rating,
      'jumlah_ulasan': jumlahUlasan,
      'jumlah_terjual': jumlahTerjual,
      'stok': stok,
      'kategori_nama': kategoriNama,
    };
  }
}