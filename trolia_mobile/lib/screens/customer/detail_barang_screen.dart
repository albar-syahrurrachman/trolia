import 'dart:async';
import 'dart:io';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:flutter/services.dart';
import 'package:share_plus/share_plus.dart';
import 'package:path_provider/path_provider.dart';
import 'package:http/http.dart' as http;
import 'package:video_player/video_player.dart';
import 'package:video_thumbnail/video_thumbnail.dart';
import '../../utils/member_tier.dart';
import '../../helpers/responsive_helper.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/cart_helper.dart';
import '../../models/barang_model.dart';
import '../../services/storage_service.dart';
import '../../services/favorit_service.dart';
import '../../services/barang_service.dart';
import '../../services/review_service.dart';
import '../../providers/cart_provider.dart';
import '../../providers/user_provider.dart';
import '../all_reviews_screen.dart';
import '../../utils/constants.dart';
import 'checkout_screen.dart';
import 'pesanan_screen.dart';
import 'chat_screen.dart';

class DetailBarangScreen extends StatefulWidget {
  final BarangModel barang;
  const DetailBarangScreen({Key? key, required this.barang}) : super(key: key);

  @override
  State<DetailBarangScreen> createState() => _DetailBarangScreenState();
}

class _DetailBarangScreenState extends State<DetailBarangScreen> with WidgetsBindingObserver {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color pageBackground = Color(0xFFF2F2F2);

  // FIX: sebelumnya jarak konten ke sticky bottom bar pakai angka fixed
  // (SizedBox(height: 100)) yang cuma tebakan, gak selalu cukup untuk
  // menutupi tinggi asli tombol "+ Keranjang" di semua device (beda safe
  // area bottom antara gesture-nav vs 3-tombol vs device tanpa nav bar
  // sama sekali). Akibatnya card "Informasi Produk" bisa kelihatan
  // "kepotong"/ketutup sebagian oleh tombol sticky di beberapa device.
  //
  // Sekarang tinggi sticky bar dihitung dinamis di sini, lalu dipakai
  // SAMA PERSIS baik untuk padding internal sticky bar maupun untuk
  // spacer di akhir scroll content — jadi keduanya selalu konsisten,
  // di device manapun.
  double get _stickyButtonHeight => ResponsiveHelper.hp(context, 5.7).clamp(42.0, 54.0);

  double get _stickyBarTotalHeight {
    final bottomInset = ResponsiveHelper.bottomSafeAreaPadding(context);
    final bottomPad = bottomInset > 0
        ? bottomInset + ResponsiveHelper.hp(context, 0.5)
        : ResponsiveHelper.hp(context, 2.0);
    final topPad = ResponsiveHelper.hp(context, 1.5);
    return _stickyButtonHeight + topPad + bottomPad;
  }

  final StorageService _storageService = StorageService();
  final PageController _pageController = PageController(initialPage: 1000);
  // FIX: controller & state baru untuk header — dipakai supaya AppBar
  // transparan otomatis berubah jadi solid putih saat discroll, mencegah
  // konten (nama produk) "menembus" ke area App Bar yang transparan.
  final ScrollController _scrollController = ScrollController();
  double _headerOpacity = 0;
  int _currentFotoIndex = 0;
  Timer? _autoScrollTimer;

  String _token = '';
  String _memberTier = 'bronze';
  bool _isLoading = false;
  bool _isFavorit = false;
  bool _isLoadingFavorit = false;
  bool _deskripsiExpanded = false;
  bool _isShareLoading = false;

  // Review state
  List<dynamic> _reviews = [];
  bool _reviewsLoading = true;
  String? _reviewsError;
  int _reviewTotal = 0;
  Map<String, int> _reviewCounts = {
    'media': 0,
    '5': 0, '4': 0, '3': 0, '2': 0, '1': 0,
  };
  
  late BarangModel _barang;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _barang = widget.barang;
    _loadToken();
    print('DEBUG initState: called _loadToken()');
    _startAutoScroll();
    // FIX: listener scroll untuk fade-in background App Bar
    _scrollController.addListener(_onScroll);
  }

  void _onScroll() {
    // Header solid penuh setelah scroll 90px — nilai kecil & tetap supaya
    // transisinya konsisten di semua device, gak tergantung tinggi foto.
    final progress = (_scrollController.offset / 90).clamp(0.0, 1.0);
    if (progress != _headerOpacity) {
      setState(() => _headerOpacity = progress);
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startAutoScroll();
    } else if (state == AppLifecycleState.paused) {
      _autoScrollTimer?.cancel();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pageController.dispose();
    _scrollController.dispose();
    _autoScrollTimer?.cancel();
    super.dispose();
  }

  void _startAutoScroll() {
    _autoScrollTimer = Timer.periodic(const Duration(seconds: 3), (timer) {
      if (!mounted) return;
      final fotos = _barang.fotos;
      final allFotos = fotos.isNotEmpty
          ? fotos.map((f) => f.url).toList()
          : (_barang.foto != null ? [_barang.foto!] : <String>[]);
      if (allFotos.length <= 1) return;
      _pageController.nextPage(
        duration: const Duration(milliseconds: 400),
        curve: Curves.easeInOut,
      );
    });
  }

  Future<void> _loadToken() async {
    try {
      final token = await _storageService.getToken();
      final savedUser = context.read<UserProvider>().user;
      setState(() {
        _token = token ?? '';
        _memberTier = normalizeMemberTier(savedUser?['member_tier'] ?? savedUser?['memberTier'] ?? 'bronze');
      });
      print('DEBUG _loadToken(): token loaded = $_token');
      _checkFavorit();
      _fetchDetailBarang();
      print('DEBUG _loadToken(): About to call _loadReviews()');
      _loadReviews();
    } catch (e) {
      _showErrorNotif('Error loading token: $e');
    }
  }

  Future<void> _fetchDetailBarang() async {
    if (_token.isEmpty) return;
    setState(() => _isLoading = true);
    try {
      final response = await BarangService.getBarangDetail(_token, _barang.id);
      if (!mounted) return;
      
      if (response.containsKey('success') && response['success'] == false) {
        _showErrorNotif(response['message'] ?? 'Gagal mengambil detail produk');
        setState(() => _isLoading = false);
        return;
      }
      
      try {
        final barangDetail = BarangModel.fromJson(Map<String, dynamic>.from(response));
        setState(() {
          _barang = barangDetail;
          _isLoading = false;
        });
      } catch (e) {
        _showErrorNotif('Error parsing barang detail: $e');
        setState(() => _isLoading = false);
      }
    } catch (e) {
      _showErrorNotif('Error fetching barang detail: $e');
      setState(() => _isLoading = false);
    }
  }

  Future<void> _checkFavorit() async {
    if (_token.isEmpty) return;
    final result = await FavoritService.checkFavorit(_token, _barang.id);
    if (!mounted) return;
    setState(() => _isFavorit = result);
  }

  Future<void> _toggleFavorit() async {
    if (_token.isEmpty || _isLoadingFavorit) return;
    setState(() => _isLoadingFavorit = true);
    final result = await FavoritService.toggleFavorit(_token, _barang.id);
    if (!mounted) return;
    final bool newStatus = result['is_favorit'] == true;
    setState(() {
      _isFavorit = newStatus;
      _isLoadingFavorit = false;
    });
    if (_isFavorit) {
      NotificationHelper.showSuccess('${_barang.nama} ditambahkan ke favorit');
    } else {
      NotificationHelper.showWarning('${_barang.nama} dihapus dari favorit');
    }
  }

  Future<void> _loadReviews() async {
    print('DEBUG _loadReviews() CALLED!!!');
    if (_token.isEmpty) {
      print('DEBUG _loadReviews(): token KOSONG, return');
      return;
    }

    print('DEBUG _loadReviews(): token OK = $_token');
    setState(() => _reviewsLoading = true);

    try {
      print('DEBUG _loadReviews(): calling API...');
      final response = await ReviewService.getProductReviewsPreview(_token, _barang.id);
      print('DEBUG _loadReviews(): API response = $response');
      if (!mounted) return;

      if (response.containsKey('data')) {
        print('DEBUG _loadReviews(): data found, updating state');

        Map<String, int> counts = {
          'media': 0,
          '5': 0,
          '4': 0,
          '3': 0,
          '2': 0,
          '1': 0,
        };

        try {
          final countsData = response['counts'];
          if (countsData is Map) {
            countsData.forEach((key, value) {
              final keyString = key.toString();
              if (value is int) {
                counts[keyString] = value;
              } else if (value is String) {
                counts[keyString] = int.tryParse(value) ?? 0;
              }
            });
          }
        } catch (e) {
          print('DEBUG _loadReviews(): counts casting error = $e');
        }

        setState(() {
          _reviews = response['data'] ?? [];
          _reviewTotal = response['total'] ?? 0;
          _reviewCounts = counts;
          _reviewsLoading = false;
        });
      } else {
        print('DEBUG _loadReviews(): NO data in response');
        setState(() {
          _reviews = [];
          _reviewsLoading = false;
          _reviewsError = 'Gagal memuat ulasan';
        });
      }
    } catch (e) {
      print('DEBUG _loadReviews(): EXCEPTION = $e');
      if (!mounted) return;
      setState(() {
        _reviews = [];
        _reviewsLoading = false;
        _reviewsError = 'Error: $e';
      });
    }
  }

  Widget _buildReviewSection() {
    if (_reviewsLoading) {
      return Container(
        width: double.infinity,
        margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 2))],
        ),
        child: const Center(
          child: CircularProgressIndicator(color: primaryGreen),
        ),
      );
    }

    if (_reviewsError != null) {
      return SizedBox.shrink();
    }

    if (_reviews.isEmpty) {
      return Container(
        width: double.infinity,
        margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 2))],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            Icon(Icons.rate_review_outlined, size: 48, color: Colors.grey.shade300),
            const SizedBox(height: 12),
            Text(
              'Belum ada ulasan',
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 14),
                fontWeight: FontWeight.w600,
                color: Colors.grey.shade600,
              ),
            ),
          ],
        ),
      );
    }

    return Container(
      width: double.infinity,
      margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 2))],
      ),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Ulasan & Penilaian',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 15),
                  fontWeight: FontWeight.w800,
                  color: const Color(0xFF1E1E1E),
                ),
              ),
              GestureDetector(
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => AllReviewsScreen(barangId: _barang.id, title: _barang.nama),
                  ),
                ),
                child: Text(
                  'Lihat Lainnya',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    fontWeight: FontWeight.w600,
                    color: primaryGreen,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          ..._reviews.take(5).toList().asMap().entries.expand((entry) {
            final index = entry.key;
            final review = entry.value;
            final isLast = index == _reviews.take(5).length - 1;
            return [
              _buildReviewCard(review),
              if (!isLast) ...[
                Divider(height: 1, thickness: 1, color: Colors.grey.shade200),
                const SizedBox(height: 16),
              ],
            ];
          }),
        ],
      ),
    );
  }

  Widget _buildReviewCard(dynamic review) {
    final userName = review['user']?['name']?.toString() ?? 'User';
    final rating = review['rating'] ?? 0;
    final komentar = review['komentar'] ?? '';
    final fotos = (review['fotos'] as List<dynamic>?) ?? [];
    final createdAt = review['created_at'] ?? '';

    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 16,
                backgroundColor: Colors.grey.shade200,
                backgroundImage: review['user']?['photo'] != null
                    ? NetworkImage(review['user']['photo'])
                    : null,
                child: review['user']?['photo'] == null
                    ? Text(
                        (review['user']?['name']?.toString() ?? 'U')[0].toUpperCase(),
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      )
                    : null,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      userName,
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFF1E1E1E),
                      ),
                    ),
                    Row(
                      children: [
                        ...List.generate(
                          5,
                          (i) => Icon(
                            Icons.star_rounded,
                            color: i < rating ? const Color(0xFFFFC107) : Colors.grey.shade300,
                            size: 14,
                          ),
                        ),
                        const SizedBox(width: 6),
                        Text(
                          _formatRelativeTime(createdAt),
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey.shade500),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (komentar.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              komentar,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: Colors.grey.shade700,
                height: 1.4,
              ),
            ),
          ],
          if (fotos.isNotEmpty) ...[
            const SizedBox(height: 6),
            GridView.builder(
              padding: EdgeInsets.zero,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 4,
                crossAxisSpacing: 8,
                mainAxisSpacing: 8,
                childAspectRatio: 1.0,
              ),
              itemCount: fotos.length > 4 ? 5 : fotos.length,
              itemBuilder: (_, index) {
                final fotoPath = fotos[index]['foto_path']?.toString() ?? '';
                final fullUrl = fotoPath.startsWith('http')
                    ? fotoPath
                    : 'https://trolia.coglinetech.com/storage/$fotoPath';
                final isVideo = fotoPath.endsWith('.mp4') ||
                    fotoPath.endsWith('.mov') ||
                    fotoPath.endsWith('.mkv');

                Widget buildThumbnail() {
                  if (isVideo) {
                    return FutureBuilder<Uint8List?>(
                      future: VideoThumbnail.thumbnailData(
                        video: fullUrl,
                        imageFormat: ImageFormat.PNG,
                        maxWidth: 150,
                        quality: 75,
                      ),
                      builder: (context, snapshot) {
                        if (snapshot.hasData && snapshot.data != null) {
                          return Image.memory(
                            snapshot.data!,
                            width: double.infinity,
                            height: double.infinity,
                            fit: BoxFit.cover,
                          );
                        }
                        return Container(
                          width: double.infinity,
                          height: double.infinity,
                          color: Colors.grey.shade300,
                          child: const Icon(Icons.videocam, color: Colors.grey),
                        );
                      },
                    );
                  }
                  return Image.network(
                    fullUrl,
                    width: double.infinity,
                    height: double.infinity,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => Container(
                      width: double.infinity,
                      height: double.infinity,
                      color: Colors.grey.shade200,
                      child: const Icon(Icons.image_not_supported, color: Colors.grey),
                    ),
                  );
                }

                if (index == 4 && fotos.length > 4) {
                  return GestureDetector(
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => _PhotoPreviewModal(
                            fotos: fotos,
                            initialIndex: index,
                          ),
                        ),
                      );
                    },
                    child: Stack(
                      children: [
                        Positioned.fill(
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: buildThumbnail(),
                          ),
                        ),
                        Positioned.fill(
                          child: Container(
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(10),
                              color: Colors.black.withOpacity(0.4),
                            ),
                            child: Center(
                              child: Text(
                                '+${fotos.length - 4}',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                return GestureDetector(
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => _PhotoPreviewModal(
                          fotos: fotos,
                          initialIndex: index,
                        ),
                      ),
                    );
                  },
                  child: Stack(
                    children: [
                      Positioned.fill(
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: buildThumbnail(),
                        ),
                      ),
                      if (isVideo)
                        Positioned.fill(
                          child: Container(
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(10),
                              color: Colors.black.withOpacity(0.2),
                            ),
                            child: Center(
                              child: Container(
                                decoration: BoxDecoration(
                                  color: Colors.white.withOpacity(0.9),
                                  shape: BoxShape.circle,
                                ),
                                padding: const EdgeInsets.all(8),
                                child: const Icon(
                                  Icons.play_arrow,
                                  color: Color(0xFF2A8A26),
                                  size: 20,
                                ),
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                );
              },
            ),
          ],
        ],
      ),
    );
  }

  String _formatRelativeTime(String dateString) {
    try {
      final date = DateTime.parse(dateString);
      final now = DateTime.now();
      final diff = now.difference(date);
      
      if (diff.inSeconds < 60) return 'baru saja';
      if (diff.inMinutes < 60) return '${diff.inMinutes} menit lalu';
      if (diff.inHours < 24) return '${diff.inHours} jam lalu';
      if (diff.inDays < 7) return '${diff.inDays} hari lalu';
      
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return 'waktu lalu';
    }
  }

  String _formatRupiah(double price) {
    return 'Rp${price.toStringAsFixed(0).replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (m) => '.')}';
  }

  void _showErrorNotif(String msg) => NotificationHelper.showError(msg);

  Future<void> _shareProductWithPhoto() async {
    if (_isShareLoading) return;
    
    setState(() => _isShareLoading = true);
    
    try {
      // Ambil foto URL dari barang
      String? fotoUrl;
      if (_barang.fotos.isNotEmpty) {
        fotoUrl = _barang.fotos.first.url;
      } else if (_barang.foto != null && _barang.foto!.isNotEmpty) {
        fotoUrl = _barang.foto!;
      }
      
      // Jika tidak ada foto, fallback ke text only share
      if (fotoUrl == null || fotoUrl.isEmpty) {
        if (!mounted) return;
        setState(() => _isShareLoading = false);
        
        Share.share(
          '${_barang.nama} - ${_formatRupiah(_barang.harga)}\n\nLihat produk ini di Trolia: https://trolia.coglinetech.com/produk/${_barang.id}',
          subject: _barang.nama,
        );
        return;
      }
      
      // Download foto ke temporary directory
      final tempDir = await getTemporaryDirectory();
      final fileName = 'produk_${_barang.id}.jpg';
      final filePath = '${tempDir.path}/$fileName';
      
      // Download file
      final response = await http.get(Uri.parse(fotoUrl)).timeout(
        const Duration(seconds: 30),
        onTimeout: () => throw Exception('Download timeout'),
      );
      
      if (response.statusCode != 200) {
        throw Exception('Download failed with status ${response.statusCode}');
      }
      
      // Simpan ke file
      final file = File(filePath);
      await file.writeAsBytes(response.bodyBytes);
      
      if (!mounted) return;
      
      // Share dengan foto
      await Share.shareXFiles(
        [XFile(filePath)],
        text: '${_barang.nama} - ${_formatRupiah(_barang.harga)}\n\nLihat produk ini di Trolia: https://trolia.coglinetech.com/produk/${_barang.id}',
        subject: _barang.nama,
      );
      
      // Cleanup: hapus file temporary setelah share
      if (await file.exists()) {
        await file.delete().catchError((_) {});
      }
      
      if (!mounted) return;
      setState(() => _isShareLoading = false);
    } catch (e) {
      if (!mounted) return;
      
      // Fallback ke text only share jika ada error
      setState(() => _isShareLoading = false);
      NotificationHelper.showWarning('Share gagal dengan foto, mencoba share teks saja...');
      
      try {
        Share.share(
          '${_barang.nama} - ${_formatRupiah(_barang.harga)}\n\nLihat produk ini di Trolia: https://trolia.coglinetech.com/produk/${_barang.id}',
          subject: _barang.nama,
        );
      } catch (fallbackError) {
        _showErrorNotif('Share gagal: $fallbackError');
      }
    }
  }

  void _showSuccessDialog() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Icon(Icons.check_circle, size: 60, color: primaryGreen),
        content: Text('Pesanan Berhasil Dibuat!',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.w600)),
        actions: [
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: () {
                Navigator.pop(context);
                Navigator.of(context).pushAndRemoveUntil(
                  MaterialPageRoute(builder: (_) => const PesananScreen()),
                  (route) => false,
                );
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryGreen,
                padding: const EdgeInsets.symmetric(vertical: 12),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
              child: const Text('Lihat Pesanan', style: TextStyle(color: Colors.white)),
            ),
          ),
        ],
      ),
    );
  }

  // ── Build ──────────────────────────────────────────────────────────────────
  @override
  Widget build(BuildContext context) {
    // FIX: sebelumnya nav bar sistem (bilah bawah dengan tombol/gesture
    // indicator Android) memakai warna abu-abu default OS, gak nyambung
    // sama warna halaman. Sekarang disamakan dengan warna background
    // halaman ini (pageBackground) via AnnotatedRegion, konsisten dengan
    // pola yang sudah dipakai di halaman-halaman kurir sebelumnya.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.dark,
        statusBarBrightness: Brightness.light,
        systemNavigationBarColor: pageBackground,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: pageBackground,
        extendBodyBehindAppBar: true,
        appBar: _buildAppBar(),
        body: Stack(
          children: [
            SingleChildScrollView(
              controller: _scrollController,
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  // FIX: cap lebar konten di tablet/layar besar, konsisten
                  // dengan halaman lain — sebelumnya full-width sampai tepi.
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildFotoSection(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      _buildInfoCard(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      _buildDeskripsiCard(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      _buildInfoProdukCard(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      _buildReviewSection(),
                      // FIX: spacer sekarang = tinggi asli sticky bar + jarak
                      // napas tambahan, bukan angka fixed 100 yang cuma
                      // tebakan. Ini memastikan card terakhir tidak pernah
                      // ketutup sebagian oleh tombol "+ Keranjang".
                      SizedBox(height: _stickyBarTotalHeight + ResponsiveHelper.hp(context, 1.5)),
                    ],
                  ),
                ),
              ),
            ),
            if (_isLoading)
              Container(
                color: Colors.black.withOpacity(0.3),
                child: const Center(
                  child: CircularProgressIndicator(color: primaryGreen),
                ),
              ),
            Positioned(
              left: 0, right: 0, bottom: 0,
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: _buildStickyBottom(),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ── AppBar ─────────────────────────────────────────────────────────────────
  PreferredSizeWidget _buildAppBar() {
    final btnSize = ResponsiveHelper.wp(context, 10.1).clamp(34.0, 44.0);
    return AppBar(
      backgroundColor: Colors.transparent,
      elevation: 0,
      forceMaterialTransparency: true,
      systemOverlayStyle: SystemUiOverlayStyle.dark,
      automaticallyImplyLeading: false,
      flexibleSpace: Stack(
        children: [
          // FIX: background putih yang fade-in mengikuti scroll — mencegah
          // teks konten (nama produk) "menembus" ke area App Bar transparan
          // saat discroll, sekaligus kasih pemisah visual yang rapi.
          Positioned.fill(
            child: IgnorePointer(
              child: Opacity(
                opacity: _headerOpacity,
                child: Container(
                  color: Colors.white,
                  child: const SizedBox.expand(),
                ),
              ),
            ),
          ),
          SafeArea(
            child: Padding(
              padding: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.3),
                vertical: ResponsiveHelper.hp(context, 1.0),
              ),
              child: Row(
                children: [
                  _circleBtn(Icons.arrow_back, () => Navigator.of(context).pop(), size: btnSize),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  // Judul kecil, muncul (fade-in) setelah header jadi solid
                  Expanded(
                    child: Opacity(
                      opacity: _headerOpacity,
                      child: Text(
                        _barang.nama,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 15),
                          fontWeight: FontWeight.w700,
                          color: const Color(0xFF1E1E1E),
                        ),
                      ),
                    ),
                  ),
                  GestureDetector(
                    onTap: _shareProductWithPhoto,
                    child: Container(
                      width: btnSize, height: btnSize,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(color: Colors.black.withOpacity(0.1), blurRadius: 8, offset: const Offset(0, 2)),
                        ],
                      ),
                      child: _isShareLoading
                          ? Padding(
                              padding: EdgeInsets.all(btnSize * 0.21),
                              child: const CircularProgressIndicator(
                                strokeWidth: 2,
                                valueColor: AlwaysStoppedAnimation<Color>(primaryGreen),
                              ),
                            )
                          : Icon(Icons.share_outlined, size: btnSize * 0.47, color: const Color(0xFF1E1E1E)),
                    ),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  GestureDetector(
                    onTap: () => handleKeranjangTap(context),
                    child: Container(
                      width: btnSize + 2,
                      height: btnSize + 2,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.08),
                            blurRadius: 8,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: Center(
                        child: buildKeranjangIcon(context, iconColor: const Color(0xFF1E1E1E)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _circleBtn(IconData icon, VoidCallback onTap, {double size = 38}) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: size, height: size,
        decoration: BoxDecoration(
          color: Colors.white,
          shape: BoxShape.circle,
          boxShadow: [
            BoxShadow(color: Colors.black.withOpacity(0.1), blurRadius: 8, offset: const Offset(0, 2)),
          ],
        ),
        child: Icon(icon, size: size * 0.47, color: const Color(0xFF1E1E1E)),
      ),
    );
  }

  // ── Foto Section dengan Slideshow ──────────────────────────────────────────
  Widget _buildFotoSection() {
    final fotos = _barang.fotos;
    final double height = ResponsiveHelper.hp(context, 40);

    // Buat list semua foto: galeri dulu, kalau kosong pakai thumbnail
    List<String> allFotos = [];
    if (fotos.isNotEmpty) {
      allFotos = fotos.map((f) => f.url).toList();
    } else if (_barang.foto != null && _barang.foto!.isNotEmpty) {
      allFotos = [_barang.foto!];
    }

    if (allFotos.isEmpty) {
      return Container(
        width: double.infinity,
        height: height,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [Color(0xFFE8F5E9), Color(0xFFF9FFF9)],
          ),
        ),
        child: Icon(Icons.inventory_2_outlined, size: 60, color: Colors.grey.shade300),
      );
    }

    return Container(
      width: double.infinity,
      height: height,
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [Color(0xFFE8F5E9), Color(0xFFF9FFF9)],
        ),
      ),
      child: Stack(
        children: [
          // PageView slideshow
          PageView.builder(
            controller: _pageController,
            itemCount: allFotos.length > 1 ? null : 1,
            onPageChanged: (index) => setState(() => _currentFotoIndex = index % allFotos.length),
            itemBuilder: (_, index) {
              final realIndex = index % allFotos.length;
              return Image.network(
                allFotos[realIndex],
                fit: BoxFit.cover,
                width: double.infinity,
                height: double.infinity,
                errorBuilder: (_, __, ___) => Icon(
                  Icons.image_not_supported_outlined,
                  size: 60, color: Colors.grey.shade300,
                ),
              );
            },
          ),

          // Dot indicator (hanya tampil jika lebih dari 1 foto)
          if (allFotos.length > 1)
            Positioned(
              bottom: 12,
              left: 0, right: 0,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(allFotos.length, (index) {
                  return AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    width: _currentFotoIndex == index ? 16 : 6,
                    height: 6,
                    decoration: BoxDecoration(
                      color: _currentFotoIndex % allFotos.length == index
                          ? primaryGreen
                          : Colors.grey.shade400,
                      borderRadius: BorderRadius.circular(3),
                    ),
                  );
                }),
              ),
            ),
        ],
      ),
    );
  }

  // ── Info Card ──────────────────────────────────────────────────────────────
  Widget _buildInfoCard() {
    final rating = _barang.rating;
    final stok = _barang.stok;
    final tersedia = stok > 0;
    final jumlahUlasan = _barang.jumlahUlasan;
    final jumlahTerjual = _barang.jumlahTerjual;
    final memberTier = normalizeMemberTier(_memberTier);
    final hasDasarPrice = _barang.hargaDasar > 0 && _barang.hargaDasar != _barang.harga;
    final theme = getMemberTierTheme(memberTier);
    final badgeLabel = 'Harga khusus Member ${getMemberTierLabel(memberTier)}';
    final brandGreen = getMemberTierBrandGreen();

    return Container(
      width: double.infinity,
      margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 2)),
        ],
      ),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Nama + favorit
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Expanded(
                child: Text(
                  _barang.nama,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 18), fontWeight: FontWeight.w800,
                    height: 1.15, color: const Color(0xFF1E1E1E),
                  ),
                ),
              ),
              GestureDetector(
                onTap: _toggleFavorit,
                child: Container(
                  width: ResponsiveHelper.wp(context, 10.7).clamp(36.0, 46.0),
                  height: ResponsiveHelper.wp(context, 10.7).clamp(36.0, 46.0),
                  decoration: BoxDecoration(
                    color: _isFavorit ? Colors.red.shade50 : Colors.grey.shade100,
                    shape: BoxShape.circle,
                  ),
                  child: _isLoadingFavorit
                      ? const Padding(
                          padding: EdgeInsets.all(10),
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.red),
                        )
                      : Icon(
                          _isFavorit ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                          color: _isFavorit ? Colors.red : Colors.grey.shade400,
                          size: ResponsiveHelper.sp(context, 24),
                        ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 2),

          // Rating + terjual (data real)
          Row(
            children: [
              const Icon(Icons.star_rounded, color: Color(0xFFFFC107), size: 16),
              const SizedBox(width: 4),
              Text(
                rating > 0 ? rating.toStringAsFixed(1) : '0.0',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), fontWeight: FontWeight.w700, color: Colors.grey.shade700),
              ),
              Text(
                ' ($jumlahUlasan ulasan)',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade500),
              ),
              const SizedBox(width: 8),
              Container(width: 1, height: 12, color: Colors.grey.shade300),
              const SizedBox(width: 8),
              Icon(Icons.people_outline_rounded, size: 14, color: Colors.grey.shade500),
              const SizedBox(width: 4),
              Text(
                jumlahTerjual > 1000
                    ? '${(jumlahTerjual / 1000).toStringAsFixed(1)}K+ terjual'
                    : '$jumlahTerjual terjual',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade500),
              ),
            ],
          ),

          const SizedBox(height: 12),

          // Harga
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    _formatRupiah(_barang.harga),
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 26),
                      fontWeight: FontWeight.w900,
                      color: brandGreen,
                    ),
                  ),
                  if (hasDasarPrice) ...[
                    const SizedBox(width: 8),
                    Padding(
                      padding: const EdgeInsets.only(bottom: 4),
                      child: Text(
                        _formatRupiah(_barang.hargaDasar),
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 14),
                          fontWeight: FontWeight.w600,
                          color: Colors.grey.shade500,
                          decoration: TextDecoration.lineThrough,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [theme['bgStart'] as Color, theme['bgEnd'] as Color],
                    transform: const GradientRotation(135 * 3.141592653589793 / 180),
                  ),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.emoji_events_rounded, size: 14, color: theme['text'] as Color),
                    const SizedBox(width: 5),
                    Text(
                      badgeLabel,
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: theme['text'] as Color,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),

          const SizedBox(height: 10),

          // Badge Tersedia + stok
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: tersedia ? primaryGreen.withOpacity(0.1) : Colors.red.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  tersedia ? 'Tersedia' : 'Tidak Tersedia',
                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w700, color: tersedia ? primaryGreen : Colors.red),
                ),
              ),
              const SizedBox(width: 10),
              Text(
                tersedia ? 'Stok tersedia: $stok' : 'Stok habis',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600),
              ),
            ],
          ),

          const SizedBox(height: 14),

          // 2 card kecil
          Row(
            children: [
              Expanded(
                child: _buildFeatureCard(
                  icon: Icons.delivery_dining_rounded,
                  title: 'Pengiriman Instan',
                  subtitle: 'Gratis ongkir untuk area tertentu',
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildFeatureCard(
                  icon: Icons.verified_user_outlined,
                  title: 'Jaminan Produk',
                  subtitle: 'Dijamin kualitas terbaik dan aman digunakan',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildFeatureCard({required IconData icon, required String title, required String subtitle}) {
    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.7)),
      decoration: BoxDecoration(
        color: const Color(0xFFF9F9F9),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Icon(icon, color: primaryGreen, size: ResponsiveHelper.sp(context, 22)),
          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w700, color: const Color(0xFF1E1E1E))),
                const SizedBox(height: 2),
                Text(subtitle, style: TextStyle(fontSize: ResponsiveHelper.sp(context, 10), color: Colors.grey.shade500, height: 1.4)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ── Deskripsi Card ─────────────────────────────────────────────────────────
  Widget _buildDeskripsiCard() {
    final deskripsi = _barang.deskripsi ?? '';
    final hasDeskripsi = deskripsi.isNotEmpty;
    final isLong = deskripsi.length > 150;

    return Container(
      width: double.infinity,
      margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 2)),
        ],
      ),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Deskripsi Produk',
              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 15), fontWeight: FontWeight.w800, color: const Color(0xFF1E1E1E))),
          const SizedBox(height: 10),
          if (!hasDeskripsi)
            Text('Tidak ada deskripsi',
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade400, height: 1.6))
          else ...[
            Text(
              deskripsi,
              maxLines: _deskripsiExpanded || !isLong ? null : 4,
              overflow: _deskripsiExpanded || !isLong ? TextOverflow.visible : TextOverflow.ellipsis,
              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade700, height: 1.6),
            ),
            if (isLong) ...[
              const SizedBox(height: 8),
              GestureDetector(
                onTap: () => setState(() => _deskripsiExpanded = !_deskripsiExpanded),
                child: Row(
                  children: [
                    Text(
                      _deskripsiExpanded ? 'Lebih sedikit' : 'Lihat selengkapnya',
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w600, color: primaryGreen),
                    ),
                    const SizedBox(width: 4),
                    Icon(
                      _deskripsiExpanded ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                      color: primaryGreen, size: 18,
                    ),
                  ],
                ),
              ),
            ],
          ],
        ],
      ),
    );
  }

  // ── Informasi Produk Card (data real) ─────────────────────────────────────
  Widget _buildInfoProdukCard() {
    final kategoriNama = _barang.fotos.isNotEmpty
        ? (_barang.fotos.first.runtimeType.toString())
        : '-';

    final items = [
      {
        'icon': Icons.label_outline_rounded,
        'label': 'Merek',
        'value': _barang.merek ?? '-',
      },
      {
        'icon': Icons.scale_outlined,
        'label': 'Berat',
        'value': _barang.berat ?? '-',
      },
      {
        'icon': Icons.straighten_outlined,
        'label': 'Satuan',
        'value': _barang.satuan,
      },
      {
        'icon': Icons.category_outlined,
        'label': 'Kategori',
        'value': _barang.kategoriNama ?? '-',
      },
    ];

    return Container(
      width: double.infinity,
      margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 2)),
        ],
      ),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Informasi Produk',
              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 15), fontWeight: FontWeight.w800, color: const Color(0xFF1E1E1E))),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          ...items.map((item) => Padding(
            padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
            child: Row(
              children: [
                Icon(item['icon'] as IconData, size: ResponsiveHelper.sp(context, 18), color: Colors.grey.shade500),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                SizedBox(
                  width: ResponsiveHelper.wp(context, 21.3),
                  child: Text(item['label'] as String,
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade600)),
                ),
                Text(': ', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade400)),
                Expanded(
                  child: Text(item['value'] as String,
                      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w600, color: const Color(0xFF1E1E1E))),
                ),
              ],
            ),
          )),
        ],
      ),
    );
  }

  // ── Sticky Bottom Bar ──────────────────────────────────────────────────────
  Widget _buildStickyBottom() {
    final tersedia = _barang.stok > 0;
    final chatBtnSize = _stickyButtonHeight;

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 16, offset: const Offset(0, -4)),
        ],
      ),
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.hp(context, 1.5),
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.bottomSafeAreaPadding(context) > 0
            ? ResponsiveHelper.bottomSafeAreaPadding(context) + ResponsiveHelper.hp(context, 0.5)
            : ResponsiveHelper.hp(context, 2.0),
      ),
      child: Row(
        children: [
          GestureDetector(
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const ChatScreen())),
            child: Container(
              width: chatBtnSize, height: chatBtnSize,
              decoration: BoxDecoration(
                color: const Color(0xFFF0F0F0),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Colors.grey.shade200),
              ),
              child: Icon(Icons.chat_bubble_outline_rounded, size: ResponsiveHelper.sp(context, 22), color: Colors.grey.shade600),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: SizedBox(
              height: chatBtnSize,
              child: ElevatedButton.icon(
                onPressed: (_isLoading || !tersedia) ? null : () => handleTambahKeranjang(context, _barang),
                icon: Icon(
                  tersedia ? Icons.shopping_cart_outlined : Icons.remove_shopping_cart_outlined,
                  size: ResponsiveHelper.sp(context, 16),
                  color: Colors.white,
                ),
                label: Text(
                  tersedia ? '+ Keranjang' : 'Stok Habis',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                    color: Colors.white,
                  ),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: tersedia ? primaryGreen : Colors.grey.shade400,
                  disabledBackgroundColor: Colors.grey.shade400,
                  elevation: 0,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ── Bottom Sheet Pesan ─────────────────────────────────────────────────────
  void _showPesanSheet({bool beliSekarang = false}) {
    int qty = 1;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            return Container(
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
              ),
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(ctx, 4.3),
                ResponsiveHelper.hp(ctx, 2.0),
                ResponsiveHelper.wp(ctx, 4.3),
                MediaQuery.of(ctx).viewInsets.bottom + ResponsiveHelper.hp(ctx, 3.0),
              ),
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Center(
                      child: Container(
                        width: 40, height: 4,
                        decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(2)),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(ctx, 2.0)),
                    Row(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: SizedBox(
                            width: ResponsiveHelper.wp(ctx, 15).clamp(48.0, 64.0),
                            height: ResponsiveHelper.wp(ctx, 15).clamp(48.0, 64.0),
                            child: _barang.foto != null && _barang.foto!.isNotEmpty
                                ? Image.network(_barang.foto!, fit: BoxFit.cover)
                                : Container(
                                    color: Colors.grey.shade100,
                                    child: Icon(Icons.inventory_2_outlined, color: Colors.grey.shade300)),
                          ),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(ctx, 3.2)),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(_barang.nama,
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 14), fontWeight: FontWeight.w700, color: const Color(0xFF1E1E1E))),
                              const SizedBox(height: 4),
                              Text(_formatRupiah(_barang.harga * qty),
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 15), fontWeight: FontWeight.w800, color: primaryGreen)),
                            ],
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(ctx, 2.5)),
                    const Divider(height: 1, color: Color(0xFFF0F0F0)),
                    SizedBox(height: ResponsiveHelper.hp(ctx, 2.0)),
                    Text('Jumlah', style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 13), fontWeight: FontWeight.w700)),
                    SizedBox(height: ResponsiveHelper.hp(ctx, 1.2)),
                    Row(
                      children: [
                        _sheetQtyBtn(Icons.remove_rounded, () { if (qty > 1) setSheetState(() => qty--); }),
                        Container(
                          width: ResponsiveHelper.wp(ctx, 12.8), alignment: Alignment.center,
                          child: Text('$qty', style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 16), fontWeight: FontWeight.w700)),
                        ),
                        _sheetQtyBtn(Icons.add_rounded, () => setSheetState(() => qty++)),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(ctx, 2.5)),
                    SizedBox(
                      width: double.infinity,
                      height: ResponsiveHelper.hp(ctx, 6.2).clamp(46.0, 58.0),
                      child: ElevatedButton(
                        onPressed: () {
                          Navigator.pop(ctx);
                          Navigator.of(context).push(
                            MaterialPageRoute(
                              builder: (_) => CheckoutScreen(
                                selectedItems: [
                                  CartItem(barang: _barang, qty: qty),
                                ],
                              ),
                            ),
                          );
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: primaryGreen, elevation: 0,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: Text('Pesan Sekarang',
                            style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(ctx, 15), fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  Widget _sheetQtyBtn(IconData icon, VoidCallback onTap) {
    final size = ResponsiveHelper.wp(context, 9.1).clamp(30.0, 38.0);
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: size, height: size,
        decoration: BoxDecoration(
          border: Border.all(color: Colors.grey.shade300),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Icon(icon, size: ResponsiveHelper.sp(context, 16), color: primaryGreen),
      ),
    );
  }

  Widget _sheetTextField(TextEditingController ctrl, String hint, int minLines) {
    return TextField(
      controller: ctrl,
      minLines: minLines,
      maxLines: minLines + 2,
      style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: const Color(0xFF1E1E1E)),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade400),
        filled: true,
        fillColor: const Color(0xFFF9F9F9),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: Colors.grey.shade200),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: primaryGreen, width: 1.5),
        ),
      ),
    );
  }
}

class _PhotoPreviewModal extends StatefulWidget {
  final List<dynamic> fotos;
  final int initialIndex;

  const _PhotoPreviewModal({
    required this.fotos,
    this.initialIndex = 0,
  });

  @override
  State<_PhotoPreviewModal> createState() => _PhotoPreviewModalState();
}

class _PhotoPreviewModalState extends State<_PhotoPreviewModal> {
  late PageController _pageController;
  late int _currentIndex;
  final Map<int, VideoPlayerController> _videoControllers = {};
  final Map<int, Future<void>?> _videoInitializers = {};

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    _pageController = PageController(initialPage: _currentIndex);
  }

  @override
  void dispose() {
    for (final c in _videoControllers.values) {
      try {
        c.dispose();
      } catch (_) {}
    }
    _pageController.dispose();
    super.dispose();
  }

  Future<void> _ensureVideoInitialized(int index, String url) async {
    if (_videoInitializers[index] != null) return _videoInitializers[index]!;
    final controller = VideoPlayerController.network(url);
    _videoControllers[index] = controller;
    final init = controller.initialize().then((_) {
      controller.setLooping(false);
    });
    _videoInitializers[index] = init;
    await init;
  }

  Widget _buildVideoPlayer(String url, int index) {
    return FutureBuilder<void>(
      future: _ensureVideoInitialized(index, url),
      builder: (context, snapshot) {
        final controller = _videoControllers[index];
        if (snapshot.connectionState != ConnectionState.done || controller == null || !controller.value.isInitialized) {
          return const Center(child: CircularProgressIndicator());
        }

        return GestureDetector(
          onTap: () {
            if (controller.value.isPlaying) {
              controller.pause();
            } else {
              controller.play();
            }
            setState(() {});
          },
          child: Stack(
            children: [
              Center(
                child: AspectRatio(
                  aspectRatio: controller.value.aspectRatio > 0 ? controller.value.aspectRatio : 16 / 9,
                  child: VideoPlayer(controller),
                ),
              ),
              if (!controller.value.isPlaying)
                Center(
                  child: Container(
                    decoration: BoxDecoration(color: Colors.black.withOpacity(0.4), shape: BoxShape.circle),
                    padding: const EdgeInsets.all(12),
                    child: const Icon(Icons.play_arrow, color: Colors.white, size: 48),
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        leading: IconButton(
          icon: const Icon(Icons.close, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Center(
              child: Text(
                '${_currentIndex + 1} / ${widget.fotos.length}',
                style: const TextStyle(color: Colors.white, fontSize: 14),
              ),
            ),
          ),
        ],
      ),
      body: PageView.builder(
        controller: _pageController,
        onPageChanged: (index) {
          if (_videoControllers[_currentIndex]?.value.isPlaying == true) {
            _videoControllers[_currentIndex]?.pause();
          }
          setState(() => _currentIndex = index);
        },
        itemCount: widget.fotos.length,
        itemBuilder: (context, index) {
          final media = widget.fotos[index];
          final mediaPath = media['foto_path']?.toString() ?? '';
          final fullMediaUrl = mediaPath.startsWith('http')
              ? mediaPath
              : 'https://trolia.coglinetech.com/storage/$mediaPath';
          final isVideo = media['media_type']?.toString() == 'video' || mediaPath.endsWith('.mp4') || mediaPath.endsWith('.mov') || mediaPath.endsWith('.mkv');

          if (isVideo) {
            return Center(child: _buildVideoPlayer(fullMediaUrl, index));
          }

          return GestureDetector(
            onTap: () => Navigator.pop(context),
            child: Center(
              child: InteractiveViewer(
                minScale: 1.0,
                maxScale: 4.0,
                child: Image.network(
                  fullMediaUrl,
                  fit: BoxFit.contain,
                  errorBuilder: (_, __, ___) => const Center(
                    child: Icon(
                      Icons.image_not_supported,
                      color: Colors.white,
                      size: 48,
                    ),
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
