bool _isVerified(Map? user, String key, List<String> timestampKeys) {
  final value = user?[key];
  if (value != null) {
    if (value is bool) return value;
    if (value is num) return value != 0;
    return const {'1', 'true', 'yes', 'verified'}.contains(
      value.toString().trim().toLowerCase(),
    );
  }

  return timestampKeys.any((timestampKey) {
    final timestamp = user?[timestampKey];
    return timestamp != null && timestamp.toString().trim().isNotEmpty;
  });
}

bool isEmailVerified(Map? user) =>
    _isVerified(user, 'is_email_verified', ['email_verified_at']);

String? pendingVerificationMessage(Map? user) {
  return isEmailVerified(user) ? null : 'Verifikasi email kamu';
}
