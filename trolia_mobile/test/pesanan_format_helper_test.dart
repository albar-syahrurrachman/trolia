import 'package:flutter_test/flutter_test.dart';
import 'package:trolia_mobile/helpers/pesanan_format_helper.dart';

void main() {
  group('PesananFormatHelper.formatTanggalWaktu', () {
    test('formats UTC timestamps in WIB and handles date rollover', () {
      expect(
        PesananFormatHelper.formatTanggalWaktu('2026-12-10T18:15:00Z'),
        '11 Des, 01.15',
      );
    });

    test('keeps timestamps with a WIB offset on the same local time', () {
      expect(
        PesananFormatHelper.formatTanggalWaktu('2026-12-11T13:49:00+07:00'),
        '11 Des, 13.49',
      );
    });

    test('returns null for missing or invalid timestamps', () {
      expect(PesananFormatHelper.formatTanggalWaktu(null), isNull);
      expect(PesananFormatHelper.formatTanggalWaktu('  '), isNull);
      expect(PesananFormatHelper.formatTanggalWaktu('not-a-date'), isNull);
    });
  });
}
