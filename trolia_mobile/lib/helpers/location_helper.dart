import 'package:geolocator/geolocator.dart';
import 'package:geocoding/geocoding.dart';

class LocationHelper {
  static final RegExp _plusCodePattern = RegExp(
    r'\b[23456789CFGHJMPQRVWX]{2,8}\+[23456789CFGHJMPQRVWX]{2,3}\b',
    caseSensitive: false,
  );

  /// Removes Open Location Codes from an address while preserving place names.
  static String removePlusCodes(String address) {
    return address
        .split(',')
        .map((part) => part.replaceAll(_plusCodePattern, '').trim())
        .where((part) => part.isNotEmpty)
        .join(', ');
  }

  /// Meminta izin lokasi dan mengambil posisi pengguna saat ini.
  /// Mengembalikan null jika izin ditolak atau lokasi tidak aktif.
  static Future<Position?> getCurrentPosition() async {
    bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      return null;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        return null;
      }
    }

    if (permission == LocationPermission.deniedForever) {
      return null;
    }

    try {
      return await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.medium,
      );
    } catch (e) {
      return null;
    }
  }

  /// Mengubah koordinat menjadi nama kota/kecamatan yang ringkas.
  /// Contoh hasil: "Bandung, Jawa Barat" atau "Cimahi Tengah"
  static Future<String?> getCityFromPosition(Position position) async {
    try {
      final placemarks = await placemarkFromCoordinates(
        position.latitude,
        position.longitude,
      );

      if (placemarks.isEmpty) return null;

      final place = placemarks.first;

      // Prioritas: kecamatan/sub-locality, lalu kota, lalu administrative area
      final subLocality = place.subLocality;
      final locality    = place.locality;
      final adminArea   = place.administrativeArea;

      if (subLocality != null && subLocality.isNotEmpty) {
        return subLocality;
      } else if (locality != null && locality.isNotEmpty) {
        return locality;
      } else if (adminArea != null && adminArea.isNotEmpty) {
        return adminArea;
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  /// Shortcut: ambil posisi lalu langsung dapat nama kota.
  /// Mengembalikan "Pilih Lokasi" jika gagal.
  static Future<String> getCurrentCityName() async {
    final position = await getCurrentPosition();
    if (position == null) return 'Pilih Lokasi';

    final city = await getCityFromPosition(position);
    return city ?? 'Pilih Lokasi';
  }
}