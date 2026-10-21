import 'package:firebase_core/firebase_core.dart' show FirebaseOptions;
import 'package:flutter/foundation.dart'
    show defaultTargetPlatform, kIsWeb, TargetPlatform;

class DefaultFirebaseOptions {
  static FirebaseOptions get currentPlatform {
    if (kIsWeb) {
      throw UnsupportedError(
        'DefaultFirebaseOptions have not been configured for web - '
        'this app only targets Android for now.',
      );
    }
    switch (defaultTargetPlatform) {
      case TargetPlatform.android:
        return android;
      default:
        throw UnsupportedError(
          'DefaultFirebaseOptions are not supported for this platform.',
        );
    }
  }

  static const FirebaseOptions android = FirebaseOptions(
    apiKey: 'AIzaSyDTj0a2FpK31_xeUPzbb1I7AY-xXQUvjIA',
    appId: '1:395322383549:android:b877524b5616f201e9ebd4',
    messagingSenderId: '395322383549',
    projectId: 'trolia-8e4ca',
    storageBucket: 'trolia-8e4ca.firebasestorage.app',
  );
}
