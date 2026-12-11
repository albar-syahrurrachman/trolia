import 'package:flutter_test/flutter_test.dart';

import '../lib/helpers/location_helper.dart';

void main() {
  group('LocationHelper.removePlusCodes', () {
    test('removes a leading Plus Code and keeps the readable address', () {
      expect(
        LocationHelper.removePlusCodes(
          'V7J8+JC6, Panjalu, Kecamatan Panjalu, Kabupaten Ciamis',
        ),
        'Panjalu, Kecamatan Panjalu, Kabupaten Ciamis',
      );
    });

    test('removes a Plus Code embedded in an address component', () {
      expect(
        LocationHelper.removePlusCodes(
          'Jalan Utama V7J8+JC6, Panjalu',
        ),
        'Jalan Utama, Panjalu',
      );
    });

    test('preserves addresses without Plus Codes', () {
      const address = 'Panjalu, Kabupaten Ciamis';
      expect(LocationHelper.removePlusCodes(address), address);
    });
  });
}
