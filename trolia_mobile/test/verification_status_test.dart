import 'package:flutter_test/flutter_test.dart';
import 'package:trolia_mobile/utils/verification_status.dart';

void main() {
  group('pendingVerificationMessage', () {
    test('prompts for email when it is not verified', () {
      expect(
        pendingVerificationMessage({'is_email_verified': false}),
        'Verifikasi email kamu',
      );
    });

    test('hides warning when email is verified', () {
      expect(pendingVerificationMessage({'is_email_verified': true}), isNull);
    });

    test('supports legacy email timestamp and string boolean values', () {
      expect(
        pendingVerificationMessage({
          'email_verified_at': '2026-10-05T12:00:00Z',
        }),
        isNull,
      );
      expect(
        pendingVerificationMessage({'is_email_verified': '0'}),
        'Verifikasi email kamu',
      );
    });
  });
}
