import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'dart:async';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:trolia_mobile/firebase_options.dart';
import 'package:trolia_mobile/helpers/fcm_helper.dart';
import 'package:trolia_mobile/splash_screen.dart';
import 'package:trolia_mobile/helpers/notification_helper.dart';
import 'package:trolia_mobile/helpers/deep_link_helper.dart';
import 'package:trolia_mobile/models/barang_model.dart';
import 'package:trolia_mobile/models/kurir_pengiriman_model.dart';
import 'package:trolia_mobile/models/pesanan_model.dart';
import 'package:trolia_mobile/providers/alamat_provider.dart';
import 'package:trolia_mobile/providers/cart_provider.dart';
import 'package:trolia_mobile/providers/review_provider.dart';
import 'package:trolia_mobile/providers/user_provider.dart';
import 'package:trolia_mobile/services/profile_service.dart';
import 'package:trolia_mobile/services/auth_service.dart';
import 'package:trolia_mobile/screens/customer/customer_home_screen.dart';
import 'package:trolia_mobile/screens/customer/pemberitahuan_screen.dart';
import 'package:trolia_mobile/screens/customer/detail_barang_screen.dart';
import 'package:trolia_mobile/screens/customer/profile_detail_screen.dart';
import 'package:trolia_mobile/screens/customer/detail_pesanan_screen.dart';
import 'package:trolia_mobile/screens/auth/login_screen.dart';
import 'package:trolia_mobile/screens/kurir/detail_pengiriman_screen.dart';
import 'package:trolia_mobile/services/pesanan_service.dart';
import 'package:trolia_mobile/services/storage_service.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:trolia_mobile/screens/force_update_screen.dart';
import 'package:trolia_mobile/services/update_info_service.dart';
import 'package:trolia_mobile/utils/force_update_state.dart';
import 'package:trolia_mobile/utils/version_helper.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp(options: DefaultFirebaseOptions.currentPlatform);
  FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);
  await initializeDateFormatting('id_ID');

  // Initialize deep link listener
  DeepLinkHelper().setupDeepLinkListener();

  await SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);

  final userProvider = UserProvider();
  await userProvider.loadFromStorage();

  runApp(
    MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => AlamatProvider()),
        ChangeNotifierProvider(create: (_) => CartProvider()),
        ChangeNotifierProvider(create: (_) => ReviewProvider()),
        ChangeNotifierProvider.value(value: userProvider),
      ],
      child: const TroliaApp(),
    ),
  );
}

class TroliaApp extends StatefulWidget {
  const TroliaApp({Key? key}) : super(key: key);

  @override
  State<TroliaApp> createState() => _TroliaAppState();
}

class _TroliaAppState extends State<TroliaApp> with WidgetsBindingObserver {
  final DeepLinkHelper _deepLinkHelper = DeepLinkHelper();
  bool _isCheckingUpdate = false;
  Timer? _sessionHeartbeatTimer;
  bool _isLoggingOut = false;
  DateTime? _lastProfileResumeSync;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _startSessionHeartbeat();
    _initializeDeepLinks();
    FcmHelper.initialize(
      onMessageTap: (data) async {
        print('=== FCM DEBUG: onMessageTap dipanggil dengan data: $data ===');
        final type = data['type'];

        if (type == 'info_admin') {
          print('=== FCM DEBUG: navigasi ke PemberitahuanScreen tab Info ===');
          if (mounted &&
              NotificationHelper.navigatorKey.currentContext != null) {
            Navigator.of(
              NotificationHelper.navigatorKey.currentContext!,
            ).popUntil((route) => route.isFirst);
            Navigator.push(
              NotificationHelper.navigatorKey.currentContext!,
              MaterialPageRoute(
                builder: (_) => const PemberitahuanScreen(initialTabIndex: 1),
              ),
            );
          }
          return;
        }

        if (type == 'promo') {
          print('=== FCM DEBUG: navigasi ke tab Promo ===');
          if (mounted &&
              NotificationHelper.navigatorKey.currentContext != null) {
            Navigator.of(
              NotificationHelper.navigatorKey.currentContext!,
            ).popUntil((route) => route.isFirst);
            CustomerHomeScreen.bottomNavIndex.value = 1;
          }
          return;
        }

        final relatedType = data['related_type'];
        final relatedId = data['related_id'];

        if (relatedType != 'pesanan' || relatedId == null) {
          print('=== FCM DEBUG: relatedType/relatedId tidak valid, keluar ===');
          return;
        }

        final user = context.read<UserProvider>().user;
        print('=== FCM DEBUG: user data = $user ===');
        String? role;
        if (user != null) {
          if (user['role'] is String) {
            role = user['role'] as String;
          } else if (user['roles'] is List &&
              (user['roles'] as List).isNotEmpty) {
            final first = (user['roles'] as List).first;
            if (first is String) {
              role = first;
            } else if (first is Map && first['name'] is String) {
              role = first['name'] as String;
            }
          }
        }

        final pesananId = int.tryParse(relatedId.toString());
        if (pesananId == null) return;

        print('=== FCM DEBUG: role terdeteksi = $role ===');
        if (role == 'kurir') {
          print('=== FCM DEBUG: navigasi ke DetailPengirimanScreen ===');
          _navigateToPengirimanDetail(pesananId);
        } else {
          print('=== FCM DEBUG: navigasi ke DetailPesananScreen customer ===');
          _navigateToPesananDetail(pesananId);
        }
      },
    );
    DeepLinkHelper.deepLinkStream.listen((uri) {
      _handleDeepLink(uri);
    });
  }

  void _initializeDeepLinks() async {
    final initialLink = await _deepLinkHelper.getInitialDeepLink();
    if (initialLink != null && mounted) {
      _handleInitialDeepLink(initialLink);
    }
  }

  void _handleInitialDeepLink(Uri uri) {
    _handleDeepLink(uri);
  }

  void _handleDeepLink(Uri uri) {
    if (uri.host == 'trolia.coglinetech.com' &&
        uri.pathSegments.length == 2 &&
        uri.pathSegments[0] == 'produk') {
      final id = int.tryParse(uri.pathSegments[1]);
      if (id != null) _navigateToProduct(id);
    }
    if (uri.scheme == 'trolia' &&
        (uri.host == 'email-verified' || uri.path.contains('email-verified'))) {
      Future.delayed(const Duration(milliseconds: 1000), () {
        if (mounted && NotificationHelper.navigatorKey.currentContext != null) {
          Navigator.push(
            NotificationHelper.navigatorKey.currentContext!,
            MaterialPageRoute(
              builder: (context) => const ProfileDetailScreen(),
            ),
          );
          NotificationHelper.showSuccess('Email berhasil diverifikasi!');
        }
      });
    }
    if (uri.scheme == 'trolia' &&
        (uri.host == 'sso-login' || uri.path.contains('sso-login'))) {
      final ticket = uri.queryParameters['ticket'];
      if (ticket != null && ticket.isNotEmpty) {
        _handleSsoLogin(ticket);
      }
    }
  }

  Future<void> _handleSsoLogin(String ticket) async {
    try {
      final response = await AuthService().loginViaSso(ticket);
      if (response['success'] == true && response.containsKey('access_token')) {
        final storageService = StorageService();
        await storageService.saveToken(response['access_token']);
        FcmHelper.sendTokenToBackend();

        final context = NotificationHelper.navigatorKey.currentContext;
        if (response.containsKey('user') &&
            mounted &&
            context != null &&
            context.mounted) {
          final user = Map<String, dynamic>.from(response['user'] as Map);
          if (response.containsKey('roles')) {
            user['roles'] = (response['roles'] as List)
                .map((e) => e.toString())
                .toList();
          }
          await context.read<UserProvider>().setUser(user);
          if (!mounted || !context.mounted) return;
          NotificationHelper.showSuccess('Login SSO Berhasil!');
          Navigator.of(context).pushAndRemoveUntil(
            MaterialPageRoute(builder: (_) => const CustomerHomeScreen()),
            (route) => false,
          );
        }
      } else {
        NotificationHelper.showError(
          response['message'] ?? 'Gagal login via SSO.',
        );
      }
    } catch (e) {
      print('SSO Login Error: $e');
    }
  }

  Future<void> _navigateToProduct(int id) async {
    try {
      final response = await http.get(
        Uri.parse('https://trolia.coglinetech.com/api/produk/$id'),
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final barang = BarangModel.fromJson(data);
        if (mounted && NotificationHelper.navigatorKey.currentContext != null) {
          Navigator.push(
            NotificationHelper.navigatorKey.currentContext!,
            MaterialPageRoute(
              builder: (_) => DetailBarangScreen(barang: barang),
            ),
          );
        }
      }
    } catch (e) {
      print('Error navigating to product: $e');
    }
  }

  Future<void> _navigateToPengirimanDetail(int pesananId) async {
    try {
      final storageService = StorageService();
      final token = await storageService.getToken();
      if (token == null) return;

      final data = await PesananService.getPengirimanByPesananId(
        token,
        pesananId,
      );
      final pengiriman = KurirPengirimanModel.fromJson(data);

      if (mounted && NotificationHelper.navigatorKey.currentContext != null) {
        Navigator.push(
          NotificationHelper.navigatorKey.currentContext!,
          MaterialPageRoute(
            builder: (_) =>
                DetailPengirimanScreen(pengiriman: pengiriman, token: token),
          ),
        );
      }
    } catch (e) {
      print('Error navigating to pengiriman detail: $e');
    }
  }

  Future<void> _navigateToPesananDetail(int pesananId) async {
    try {
      final storageService = StorageService();
      final token = await storageService.getToken();
      if (token == null) return;

      final data = await PesananService.getPesananDetail(token, pesananId);
      final pesanan = PesananModel.fromJson(data);

      if (mounted && NotificationHelper.navigatorKey.currentContext != null) {
        Navigator.of(
          NotificationHelper.navigatorKey.currentContext!,
        ).popUntil((route) => route.isFirst);
        Navigator.push(
          NotificationHelper.navigatorKey.currentContext!,
          MaterialPageRoute(
            builder: (_) => DetailPesananScreen(pesanan: pesanan),
          ),
        );
      }
    } catch (e) {
      print('=== FCM DEBUG: Error navigating to pesanan detail: $e ===');
    }
  }

  @override
  void dispose() {
    _sessionHeartbeatTimer?.cancel();
    _deepLinkHelper.dispose();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _checkForceUpdateOnResume();
      _silentSyncProfileOnResume();
      _checkSessionValidity();
    }
  }

  void _startSessionHeartbeat() {
    _sessionHeartbeatTimer?.cancel();
    _sessionHeartbeatTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _checkSessionValidity();
    });
  }

  Future<void> _checkSessionValidity() async {
    if (_isLoggingOut) return;

    final storageService = StorageService();
    final token = await storageService.getToken();
    if (token == null || token.isEmpty) return;

    final navContext = NotificationHelper.navigatorKey.currentContext;
    if (navContext == null || !navContext.mounted) return;

    try {
      final result = await ProfileService().getProfile(token);
      final statusCode = result['statusCode'] as int?;
      if ((statusCode == 401 || statusCode == 404) && navContext.mounted) {
        await _forceLogoutSession(navContext);
      }
    } catch (_) {
      // Ignore temporary connection errors so offline users remain signed in.
    }
  }

  Future<void> _forceLogoutSession(BuildContext navContext) async {
    if (_isLoggingOut) return;
    _isLoggingOut = true;
    _sessionHeartbeatTimer?.cancel();

    try {
      final storageService = StorageService();
      await storageService.clearToken();
      if (navContext.mounted) {
        await navContext.read<UserProvider>().clearUser();
      }
      if (navContext.mounted) {
        NotificationHelper.showError(
          'Akun Anda telah dihapus atau sesi telah berakhir.',
        );
        Navigator.of(navContext).pushAndRemoveUntil(
          MaterialPageRoute(builder: (_) => const LoginScreen()),
          (route) => false,
        );
      }
    } finally {
      _isLoggingOut = false;
      if (mounted) _startSessionHeartbeat();
    }
  }

  Future<void> _silentSyncProfileOnResume() async {
    final now = DateTime.now();
    if (_lastProfileResumeSync != null &&
        now.difference(_lastProfileResumeSync!).inSeconds < 15) {
      return;
    }
    _lastProfileResumeSync = now;

    try {
      final storageService = StorageService();
      final token = await storageService.getToken();
      if (token == null || token.isEmpty) return;

      final navContext = NotificationHelper.navigatorKey.currentContext;
      if (navContext == null || !navContext.mounted) return;

      final result = await ProfileService().getProfile(token);
      if (result['statusCode'] == 200 && result['data'] is Map) {
        final profileData = Map<String, dynamic>.from(result['data'] as Map);
        if (navContext.mounted) {
          await navContext.read<UserProvider>().setUser(profileData);
        }
      }
    } catch (_) {
      // Silent fallback: jangan memunculkan error atau mengganggu UI pengguna
    }
  }

  Future<void> _checkForceUpdateOnResume() async {
    if (_isCheckingUpdate || ForceUpdateState.isShown) return;
    _isCheckingUpdate = true;
    try {
      final packageInfo = await PackageInfo.fromPlatform();
      final installedVersion = packageInfo.version;
      final updateInfo = await UpdateInfoService.getPublicLatestUpdate();

      if (updateInfo.hasUpdate &&
          updateInfo.versiAplikasi != null &&
          isVersionOutdated(installedVersion, updateInfo.versiAplikasi!)) {
        final navContext = NotificationHelper.navigatorKey.currentContext;
        if (navContext != null && navContext.mounted) {
          ForceUpdateState.isShown = true;
          Navigator.of(navContext).push(
            MaterialPageRoute(
              settings: const RouteSettings(name: '/force-update'),
              builder: (_) => ForceUpdateScreen(
                title: updateInfo.title ?? 'Update Tersedia',
                message:
                    updateInfo.message ??
                    'Silakan update aplikasi ke versi terbaru.',
                linkDownload: updateInfo.linkDownload ?? '',
              ),
            ),
          );
        }
      }
    } catch (_) {
      // ignore, jangan ganggu app kalau pengecekan gagal
    } finally {
      _isCheckingUpdate = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Trolia',
      debugShowCheckedModeBanner: false,
      navigatorKey: NotificationHelper.navigatorKey,
      builder: (context, child) {
        final mediaQuery = MediaQuery.of(context);
        return MediaQuery(
          data: mediaQuery.copyWith(
            textScaler: mediaQuery.textScaler.clamp(
              minScaleFactor: 0.85,
              maxScaleFactor: 1.25,
            ),
          ),
          child: child ?? const SizedBox.shrink(),
        );
      },
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFF2DB523)),
        textSelectionTheme: const TextSelectionThemeData(
          cursorColor: Color(0xFF2DB523),
          selectionColor: Color(0x662DB523),
          selectionHandleColor: Color(0xFF2DB523),
        ),
      ),
      home: const SplashScreen(),
    );
  }
}
