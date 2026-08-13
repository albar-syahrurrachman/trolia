import 'package:package_info_plus/package_info_plus.dart';

class AppVersionHelper {
  static String? _cachedVersion;

  static Future<String> getVersion() async {
    if (_cachedVersion != null) return _cachedVersion!;
    final packageInfo = await PackageInfo.fromPlatform();
    _cachedVersion = packageInfo.version;
    return _cachedVersion!;
  }
}
