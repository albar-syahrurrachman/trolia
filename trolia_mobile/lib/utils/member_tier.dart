import 'package:flutter/material.dart';

String normalizeMemberTier(dynamic value) {
  final tier = (value ?? '').toString().trim().toLowerCase();
  if (tier.isEmpty) return 'bronze';
  return ['bronze', 'silver', 'gold'].contains(tier) ? tier : 'bronze';
}

String getMemberTierLabel(String tier) {
  final normalized = normalizeMemberTier(tier);
  return normalized[0].toUpperCase() + normalized.substring(1);
}

Map<String, dynamic> getMemberTierTheme(String tier) {
  final normalized = normalizeMemberTier(tier);

  switch (normalized) {
    case 'silver':
      return {
        'bgStart': const Color(0xFFB0B8C1),
        'bgEnd': const Color(0xFFE2E6EA),
        'text': const Color(0xFF23282E),
        'accent': const Color(0xFF7A838C),
      };
    case 'gold':
      return {
        'bgStart': const Color(0xFFEF9F27),
        'bgEnd': const Color(0xFFFAC775),
        'text': const Color(0xFF412402),
        'accent': const Color(0xFFB36A00),
      };
    case 'bronze':
    default:
      return {
        'bgStart': const Color(0xFFF0997B),
        'bgEnd': const Color(0xFFD85A30),
        'text': const Color(0xFF4A1B0C),
        'accent': const Color(0xFFB94E2C),
      };
  }
}

Color getMemberTierBrandGreen() => const Color(0xFF2A8A26);
