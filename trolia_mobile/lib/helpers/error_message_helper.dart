import 'dart:async';
import 'dart:io';

/// Mengubah exception teknis menjadi pesan error yang ramah bagi pengguna.
String friendlyErrorMessage(
  Object error, {
  String fallback = 'Terjadi kendala saat memuat data. Silakan coba lagi.',
}) {
  if (error is SocketException) {
    return 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
  }
  if (error is TimeoutException) {
    return 'Koneksi melebihi batas waktu. Silakan coba lagi.';
  }
  if (error is FormatException) {
    return 'Format data dari server tidak sesuai. Silakan coba lagi.';
  }

  final raw = error.toString().trim();
  final lower = raw.toLowerCase();

  if (lower.contains('socketexception') ||
      lower.contains('clientexception') ||
      lower.contains('failed host lookup') ||
      lower.contains('connection refused') ||
      lower.contains('network is unreachable')) {
    return 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
  }
  if (lower.contains('timeoutexception') || lower.contains('timed out')) {
    return 'Koneksi melebihi batas waktu. Silakan coba lagi.';
  }
  if (lower.contains('500') ||
      lower.contains('502') ||
      lower.contains('503') ||
      lower.contains('internal server error')) {
    return 'Server sedang mengalami gangguan. Silakan coba beberapa saat lagi.';
  }

  if (raw.startsWith('Exception: ')) {
    final cleaned = raw.substring('Exception: '.length).trim();
    if (cleaned.isNotEmpty &&
        !cleaned.toLowerCase().contains('exception') &&
        !cleaned.contains('http://') &&
        !cleaned.contains('https://') &&
        cleaned.length <= 140) {
      return cleaned;
    }
  }

  return fallback;
}
