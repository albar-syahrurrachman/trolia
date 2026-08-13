import 'package:app_links/app_links.dart';
import 'dart:async';

class DeepLinkHelper {
  static final DeepLinkHelper _instance = DeepLinkHelper._internal();
  static final AppLinks _appLinks = AppLinks();

  // Stream controller untuk broadcast deep link events
  static final StreamController<Uri> _deepLinkStreamController =
      StreamController<Uri>.broadcast();

  factory DeepLinkHelper() {
    return _instance;
  }

  DeepLinkHelper._internal();

  /// Get stream of deep links
  static Stream<Uri> get deepLinkStream => _deepLinkStreamController.stream;

  /// Initialize deep link listener
  void setupDeepLinkListener() {
    // Listen to incoming links from deep linking
    _appLinks.uriLinkStream.listen(
      (Uri uri) async {
        print('Deep Link Received: $uri');
        _deepLinkStreamController.add(uri);
      },
      onError: (err) {
        print('Deep Link Error: $err');
      },
    );
  }

  /// Get initial deep link (when app is opened from a deep link)
  Future<Uri?> getInitialDeepLink() async {
    try {
      final initialLink = await _appLinks.getInitialAppLink();
      if (initialLink != null) {
        print('Initial Deep Link: $initialLink');
        _deepLinkStreamController.add(initialLink);
        return initialLink;
      }
    } catch (e) {
      print('Error getting initial deep link: $e');
    }
    return null;
  }

  void dispose() {
    _deepLinkStreamController.close();
  }
}

