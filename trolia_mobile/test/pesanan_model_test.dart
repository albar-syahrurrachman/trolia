import 'package:flutter_test/flutter_test.dart';
import 'package:trolia_mobile/models/pesanan_model.dart';

void main() {
  group('PesananModel buyer name', () {
    test('reads the buyer name from the courier detail response', () {
      final pesanan = PesananModel.fromJson({
        'id': 42,
        'user_id': 7,
        'nama_pembeli': 'Ipay',
        'status': 'dikirim',
        'total_harga': 3000,
        'alamat_pengiriman': 'Panjalu',
        'created_at': '2026-12-11T00:00:00Z',
      });

      expect(pesanan.namaPembeli, 'Ipay');
    });

    test('keeps buyer name null when the response has no buyer name', () {
      final pesanan = PesananModel.fromJson({
        'id': 42,
        'user_id': 7,
        'status': 'dikirim',
        'total_harga': 3000,
        'alamat_pengiriman': 'Panjalu',
        'created_at': '2026-12-11T00:00:00Z',
      });

      expect(pesanan.namaPembeli, isNull);
    });
  });
}
