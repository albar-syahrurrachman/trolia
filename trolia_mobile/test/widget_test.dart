// This is a basic Flutter widget test.
//
// To perform an interaction with a widget in your test, use the WidgetTester
// utility in the flutter_test package. For example, you can send tap and scroll
// gestures. You can also use WidgetTester to find child widgets in the widget
// tree, read text, and verify that the values of widget properties are correct.

import 'package:flutter_test/flutter_test.dart';

import 'package:trolia_mobile/screens/customer/checkout_screen.dart';

void main() {
  test('shipping row is shown only for delivery and total ignores shipping for pickup', () {
    expect(CheckoutScreen.shouldShowShippingRow('delivery'), isTrue);
    expect(CheckoutScreen.shouldShowShippingRow('pickup'), isFalse);

    expect(
      CheckoutScreen.calculateTotalPembayaran(
        subtotal: 100000,
        metodePengiriman: 'delivery',
        ongkir: 15000,
      ),
      115000,
    );

    expect(
      CheckoutScreen.calculateTotalPembayaran(
        subtotal: 100000,
        metodePengiriman: 'pickup',
        ongkir: 15000,
      ),
      100000,
    );
  });
}
