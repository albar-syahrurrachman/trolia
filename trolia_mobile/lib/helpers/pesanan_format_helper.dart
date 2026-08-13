class PesananFormatHelper {
  /// Format nomor transaksi pesanan dengan pola: TRL-YYYYMMDD-NNNNN
  /// Contoh: TRL-20260704-00021
  static String formatNomorTransaksi(int id, String createdAt) {
    String tanggalKode;
    try {
      final utcDate = DateTime.parse(createdAt).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
      final yyyy = wibDate.year.toString().padLeft(4, '0');
      final mm = wibDate.month.toString().padLeft(2, '0');
      final dd = wibDate.day.toString().padLeft(2, '0');
      tanggalKode = '$yyyy$mm$dd';
    } catch (_) {
      tanggalKode = '00000000';
    }
    return 'TRL-$tanggalKode-${id.toString().padLeft(5, '0')}';
  }
}
