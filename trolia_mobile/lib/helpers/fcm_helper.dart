import 'dart:convert';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'package:trolia_mobile/services/storage_service.dart';
import 'package:trolia_mobile/utils/constants.dart';

@pragma('vm:entry-point')
void notificationTapBackgroundHandler(NotificationResponse response) async {
  WidgetsFlutterBinding.ensureInitialized();
  final payload = response.payload;
  print('=== FCM DEBUG: Local notif tapped in background, payload: $payload ===');
  if (payload != null && payload.isNotEmpty) {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('pending_notification_payload', payload);
      print('=== FCM DEBUG: payload berhasil disimpan ke SharedPreferences ===');
    } catch (e) {
      print('=== FCM DEBUG: Error saving pending notification: $e ===');
    }
  }
}

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  print('Background message received: ${message.messageId}');
}

class FcmHelper {
  static final FirebaseMessaging _messaging = FirebaseMessaging.instance;
  static final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'trolia_default_channel_v2',
    'Notifikasi Trolia',
    description: 'Channel untuk notifikasi umum Trolia',
    importance: Importance.high,
    playSound: true,
    sound: RawResourceAndroidNotificationSound('notif_mobile'),
  );

  static Future<void> initialize({
    required Function(Map<String, dynamic> data) onMessageTap,
  }) async {
    // Request permission (Android 13+ dan iOS)
    NotificationSettings settings = await _messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );
    print('=== FCM DEBUG: Permission status: ${settings.authorizationStatus} ===');

    // Setup local notifications untuk foreground
    const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: androidSettings);

    await _localNotifications.initialize(
      initSettings,
      onDidReceiveNotificationResponse: (details) {
        final payload = details.payload;
        if (payload != null && payload.isNotEmpty) {
          try {
            final data = jsonDecode(payload) as Map<String, dynamic>;
            onMessageTap(data);
          } catch (e) {
            print('Error parsing notification payload: $e');
          }
        }
      },
    );

    await _localNotifications
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(_channel);

    // Handler saat notifikasi masuk ketika app di foreground
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      _showLocalNotification(message);
    });

    // Handler saat user tap notifikasi dan app terbuka dari background
    FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
      onMessageTap(message.data);
    });

    // Cek apakah app di-launch dari cold-start karena tap notifikasi lokal
    try {
      final launchDetails = await _localNotifications.getNotificationAppLaunchDetails();
      print('=== FCM DEBUG: didNotificationLaunchApp = ${launchDetails?.didNotificationLaunchApp} ===');
      if (launchDetails != null && launchDetails.didNotificationLaunchApp) {
        final payload = launchDetails.notificationResponse?.payload;
        print('=== FCM DEBUG: launch payload = $payload ===');
        if (payload != null && payload.isNotEmpty) {
          final data = jsonDecode(payload) as Map<String, dynamic>;
          Future.delayed(const Duration(milliseconds: 2500), () {
            print('=== FCM DEBUG: memanggil onMessageTap dari launch details ===');
            onMessageTap(data);
          });
        }
      }
    } catch (e) {
      print('=== FCM DEBUG: Error checking launch details: $e ===');
    }

    // Cek apakah ada notifikasi lokal yang di-tap saat app dalam kondisi terminated
    try {
      final prefs = await SharedPreferences.getInstance();
      final pendingPayload = prefs.getString('pending_notification_payload');
      print('=== FCM DEBUG: pending_notification_payload = $pendingPayload ===');
      if (pendingPayload != null && pendingPayload.isNotEmpty) {
        await prefs.remove('pending_notification_payload');
        final data = jsonDecode(pendingPayload) as Map<String, dynamic>;
        Future.delayed(const Duration(milliseconds: 2500), () {
          print('=== FCM DEBUG: memanggil onMessageTap dari pending payload ===');
          onMessageTap(data);
        });
      }
    } catch (e) {
      print('=== FCM DEBUG: Error checking pending notification: $e ===');
    }

    // Cek apakah app dibuka dari kondisi terminated via notifikasi
    RemoteMessage? initialMessage = await _messaging.getInitialMessage();
    if (initialMessage != null) {
      Future.delayed(const Duration(milliseconds: 2500), () {
        onMessageTap(initialMessage.data);
      });
    }

    listenTokenRefresh((newToken) {
      sendTokenToBackend();
    });
  }

  static Future<void> _showLocalNotification(RemoteMessage message) async {
    final notification = message.notification;
    if (notification == null) return;

    await _localNotifications.show(
      notification.hashCode,
      notification.title,
      notification.body,
      NotificationDetails(
        android: AndroidNotificationDetails(
          _channel.id,
          _channel.name,
          channelDescription: _channel.description,
          importance: Importance.high,
          priority: Priority.high,
          icon: '@mipmap/ic_launcher',
          playSound: true,
          sound: const RawResourceAndroidNotificationSound('notif_mobile'),
        ),
      ),
      payload: jsonEncode(message.data),
    );
  }

  static Future<String?> getToken() async {
    return await _messaging.getToken();
  }

  static void listenTokenRefresh(Function(String token) onRefresh) {
    _messaging.onTokenRefresh.listen(onRefresh);
  }

  static Future<void> sendTokenToBackend() async {
    print('=== FCM DEBUG: sendTokenToBackend() dipanggil ===');
    try {
      final storageService = StorageService();
      final authToken = await storageService.getToken();
      print('=== FCM DEBUG: authToken = ${authToken != null ? "ADA" : "NULL"} ===');
      if (authToken == null) return;

      final fcmToken = await getToken();
      print('=== FCM DEBUG: fcmToken = ${fcmToken != null ? fcmToken.substring(0, 20) + "..." : "NULL"} ===');
      if (fcmToken == null) return;

      final response = await http.post(
        Uri.parse('${Constants.baseUrl}/fcm/token'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer $authToken',
        },
        body: jsonEncode({
          'token': fcmToken,
          'device_type': 'android',
        }),
      );
      print('=== FCM DEBUG: Response status: ${response.statusCode} ===');
      print('=== FCM DEBUG: Response body: ${response.body} ===');
    } catch (e) {
      print('=== FCM DEBUG: ERROR: $e ===');
    }
  }
}
