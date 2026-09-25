import 'package:flutter_test/flutter_test.dart';
import 'package:trolia_mobile/utils/member_tier.dart';

void main() {
  group('member tier normalization', () {
    test('returns bronze for null or empty values', () {
      expect(normalizeMemberTier(null), 'bronze');
      expect(normalizeMemberTier(''), 'bronze');
      expect(normalizeMemberTier('  '), 'bronze');
    });

    test('normalizes supported tiers to lowercase', () {
      expect(normalizeMemberTier('Silver'), 'silver');
      expect(normalizeMemberTier('GOLD'), 'gold');
      expect(normalizeMemberTier('bronze'), 'bronze');
    });

    test('unknown tiers fall back to bronze', () {
      expect(normalizeMemberTier('platinum'), 'bronze');
    });
  });
}
