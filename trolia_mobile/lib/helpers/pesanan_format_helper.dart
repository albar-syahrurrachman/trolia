class PesananFormatHelper {
  static String? formatTanggalWaktu(String? timestamp) {
    if (timestamp == null || timestamp.trim().isEmpty) return null;

    final parsed = DateTime.tryParse(timestamp);
    if (parsed == null) return null;

    final waktuWib = parsed.toUtc().add(const Duration(hours: 7));
    const namaBulan = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    final hari = waktuWib.day.toString().padLeft(2, '0');
    final jam = waktuWib.hour.toString().padLeft(2, '0');
    final menit = waktuWib.minute.toString().padLeft(2, '0');
    return '$hari ${namaBulan[waktuWib.month - 1]}, $jam.$menit';
  }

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
