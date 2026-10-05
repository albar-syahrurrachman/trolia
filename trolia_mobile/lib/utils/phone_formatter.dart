String formatPhoneLocal(String? phone) {
  if (phone == null || phone.isEmpty) return '-';
  if (phone.startsWith('62')) {
    return '0${phone.substring(2)}';
  }
  return phone;
}