import 'package:flutter/material.dart';
import 'dart:typed_data';
import 'package:video_player/video_player.dart';
import '../helpers/notification_helper.dart';
import '../services/review_service.dart';
import '../services/storage_service.dart';
import '../utils/constants.dart';

class AllReviewsScreen extends StatefulWidget {
  final int barangId;
  final String? title;

  const AllReviewsScreen({Key? key, required this.barangId, this.title}) : super(key: key);

  @override
  State<AllReviewsScreen> createState() => _AllReviewsScreenState();
}

class PhotoPreviewModal extends StatefulWidget {
  final List<dynamic> fotos;
  final int initialIndex;

  const PhotoPreviewModal({Key? key, required this.fotos, required this.initialIndex}) : super(key: key);

  @override
  State<PhotoPreviewModal> createState() => _PhotoPreviewModalState();
}

class _PhotoPreviewModalState extends State<PhotoPreviewModal> {
  late PageController _pageController;
  late int _currentIndex;
  final Map<int, VideoPlayerController> _videoControllers = {};
  final Map<int, Future<void>?> _initializers = {};

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    _pageController = PageController(initialPage: widget.initialIndex);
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
    if (_initializers[index] != null) return _initializers[index]!;
    final controller = VideoPlayerController.network(url);
    _videoControllers[index] = controller;
    final init = controller.initialize().then((_) {
      controller.setLooping(false);
    });
    _initializers[index] = init;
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
    return Dialog(
      backgroundColor: Colors.black.withOpacity(0.9),
      insetPadding: EdgeInsets.zero,
      child: Stack(
        children: [
          PageView.builder(
            controller: _pageController,
            onPageChanged: (index) {
              // pause previous video if any
              final prev = _videoControllers[_currentIndex];
              try {
                prev?.pause();
              } catch (_) {}
              setState(() => _currentIndex = index);
            },
            itemCount: widget.fotos.length,
            itemBuilder: (context, index) {
              final media = widget.fotos[index];
              final mediaPath = media['foto_path']?.toString() ?? '';
              final fullMediaUrl = mediaPath.startsWith('http')
                  ? mediaPath
                  : '${Constants.baseUrl.replaceAll('/api', '')}/storage/$mediaPath';
              final isVideo = media['media_type']?.toString() == 'video' || mediaPath.endsWith('.mp4') || mediaPath.endsWith('.mov') || mediaPath.endsWith('.mkv');

              if (isVideo) {
                return _buildVideoPlayer(fullMediaUrl, index);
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
                      errorBuilder: (_, __, ___) => const Icon(Icons.image_not_supported, color: Colors.white, size: 48),
                    ),
                  ),
                ),
              );
            },
          ),

          Positioned(
            top: 24,
            right: 24,
            child: GestureDetector(
              onTap: () => Navigator.pop(context),
              child: Container(
                decoration: BoxDecoration(color: Colors.black.withOpacity(0.5), shape: BoxShape.circle),
                padding: const EdgeInsets.all(8),
                child: const Icon(Icons.close, color: Colors.white, size: 24),
              ),
            ),
          ),

          Positioned(
            bottom: 24,
            left: 0,
            right: 0,
            child: Center(
              child: Container(
                decoration: BoxDecoration(color: Colors.black.withOpacity(0.6), borderRadius: BorderRadius.circular(20)),
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                child: Text(
                  '${_currentIndex + 1} / ${widget.fotos.length}',
                  style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _AllReviewsScreenState extends State<AllReviewsScreen> with SingleTickerProviderStateMixin {
  final StorageService _storageService = StorageService();
  final List<int> _ratings = [0, 5, 4, 3, 2, 1];
  final List<String> _tabs = ['Terbaru', '⭐5', '⭐4', '⭐3', '⭐2', '⭐1'];
  late TabController _tabController;
  List<dynamic> _reviews = [];
  bool _isLoading = true;
  int _page = 1;
  bool _hasMore = true;
  String _token = '';
  Map<String, dynamic> _reviewCounts = {};

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _tabs.length, vsync: this);
    _tabController.addListener(() {
      if (!_tabController.indexIsChanging) {
        _loadReviews(reset: true);
      }
    });
    _loadToken();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadToken() async {
    final token = await _storageService.getToken() ?? '';
    if (!mounted) return;
    setState(() => _token = token);
    await _loadReviewCounts();
    _loadReviews(reset: true);
  }

  Future<void> _loadReviewCounts() async {
    if (_token.isEmpty) return;
    final result = await ReviewService.getProductReviewsPreview(_token, widget.barangId);
    if (!mounted) return;
    if (result['success'] == true) {
      setState(() => _reviewCounts = result['counts'] as Map<String, dynamic>? ?? {});
    }
  }

  Future<void> _loadReviews({bool reset = false}) async {
    if (_token.isEmpty) return;
    if (reset) {
      setState(() {
        _isLoading = true;
        _page = 1;
        _reviews = [];
        _hasMore = true;
      });
    }

    final rating = _ratings[_tabController.index];
    final withMedia = _tabController.index == 0;
    final result = await ReviewService.getProductReviewsAll(
      _token,
      widget.barangId,
      rating: rating,
      withMedia: withMedia,
      page: _page,
      perPage: 10,
      sortBy: 'latest',
    );
    if (!mounted) return;
    if (result['success'] == true) {
      final data = result['data'] as List<dynamic>? ?? [];
      setState(() {
        _reviews = reset ? data : [..._reviews, ...data];
        _hasMore = data.length >= 10;
        _isLoading = false;
      });
    } else {
      setState(() => _isLoading = false);
      NotificationHelper.showError(result['message']?.toString() ?? 'Gagal memuat ulasan');
    }
  }

  String _formatCount(dynamic value) {
    if (value == null) return '0';
    final count = int.tryParse(value.toString()) ?? 0;
    if (count >= 1000) {
      return '${(count / 1000).toStringAsFixed((count % 1000 == 0) ? 0 : 1)} rb';
    }
    return count.toString();
  }

  String _formatRelativeTime(String? createdAt) {
    if (createdAt == null || createdAt.isEmpty) return '';

    try {
      final date = DateTime.parse(createdAt);
      final now = DateTime.now();
      final diff = now.difference(date);

      if (diff.inDays > 365) {
        return '${(diff.inDays / 365).floor()} tahun lalu';
      } else if (diff.inDays > 30) {
        return '${(diff.inDays / 30).floor()} bulan lalu';
      } else if (diff.inDays > 0) {
        return '${diff.inDays} hari lalu';
      } else if (diff.inHours > 0) {
        return '${diff.inHours} jam lalu';
      } else if (diff.inMinutes > 0) {
        return '${diff.inMinutes} menit lalu';
      } else {
        return 'Baru saja';
      }
    } catch (e) {
      return '';
    }
  }

  void _openFullScreenPhotoPreview(List<dynamic> fotos, int initialIndex) {
    showDialog(
      context: context,
      barrierColor: Colors.black.withOpacity(0.9),
      builder: (context) => PhotoPreviewModal(
        fotos: fotos,
        initialIndex: initialIndex,
      ),
    );
  }

  Widget _buildFilterSection() {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 16),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            _buildFilterChip(
              icon: Icons.image_outlined,
              label: 'Foto & Video',
              count: '(${_formatCount(_reviewCounts['media'] ?? 0)})',
              isActive: _tabController.index == 0,
              onTap: () {
                _tabController.animateTo(0);
              },
            ),
            const SizedBox(width: 8),
            _buildFilterChip(
              icon: Icons.star_rounded,
              label: '5',
              count: '(${_formatCount(_reviewCounts['stars']?['5'] ?? 0)})',
              isActive: _tabController.index == 1,
              onTap: () {
                _tabController.animateTo(1);
              },
              starCount: 5,
            ),
            const SizedBox(width: 8),
            _buildFilterChip(
              icon: Icons.star_rounded,
              label: '4',
              count: '(${_formatCount(_reviewCounts['stars']?['4'] ?? 0)})',
              isActive: _tabController.index == 2,
              onTap: () {
                _tabController.animateTo(2);
              },
              starCount: 4,
            ),
            const SizedBox(width: 8),
            _buildFilterChip(
              icon: Icons.star_rounded,
              label: '3',
              count: '(${_formatCount(_reviewCounts['stars']?['3'] ?? 0)})',
              isActive: _tabController.index == 3,
              onTap: () {
                _tabController.animateTo(3);
              },
              starCount: 3,
            ),
            const SizedBox(width: 8),
            _buildFilterChip(
              icon: Icons.star_rounded,
              label: '2',
              count: '(${_formatCount(_reviewCounts['stars']?['2'] ?? 0)})',
              isActive: _tabController.index == 4,
              onTap: () {
                _tabController.animateTo(4);
              },
              starCount: 2,
            ),
            const SizedBox(width: 8),
            _buildFilterChip(
              icon: Icons.star_rounded,
              label: '1',
              count: '(${_formatCount(_reviewCounts['stars']?['1'] ?? 0)})',
              isActive: _tabController.index == 5,
              onTap: () {
                _tabController.animateTo(5);
              },
              starCount: 1,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFilterChip({
    required IconData icon,
    required String label,
    required String count,
    required bool isActive,
    required VoidCallback onTap,
    int? starCount,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: isActive ? const Color(0xFF2A8A26) : Colors.white,
          border: Border.all(
            color: isActive ? const Color(0xFF2A8A26) : Colors.grey.shade300,
            width: 1,
          ),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (starCount != null) ...[
              Row(
                mainAxisSize: MainAxisSize.min,
                children: List.generate(
                  starCount,
                  (i) => Icon(
                    Icons.star_rounded,
                    color: isActive ? Colors.white : const Color(0xFFFFC107),
                    size: 14,
                  ),
                ),
              ),
            ] else ...[
              Icon(
                icon,
                color: isActive ? Colors.white : Colors.grey.shade700,
                size: 16,
              ),
              const SizedBox(width: 4),
              Text(
                label,
                style: TextStyle(
                  color: isActive ? Colors.white : Colors.grey.shade700,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
            const SizedBox(width: 4),
            Text(
              count,
              style: TextStyle(
                color: isActive ? Colors.white : Colors.grey.shade600,
                fontSize: 11,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: Text(widget.title ?? 'Ulasan & Penilaian'),
        backgroundColor: const Color(0xFF2A8A26),
        foregroundColor: Colors.white,
        elevation: 1,
      ),
      body: Column(
        children: [
          _buildFilterSection(),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator(color: Color(0xFF2A8A26)))
                : _reviews.isEmpty
                    ? Container(
                        color: Colors.white,
                        width: double.infinity,
                        child: Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            mainAxisSize: MainAxisSize.max,
                            children: [
                              Icon(
                                Icons.rate_review_outlined,
                                size: 48,
                                color: Colors.grey.shade400,
                              ),
                              const SizedBox(height: 16),
                              Text(
                                'Belum ada ulasan',
                                style: TextStyle(
                                  color: Colors.grey.shade600,
                                  fontSize: 14,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'Jadilah yang pertama memberikan ulasan',
                                style: TextStyle(
                                  color: Colors.grey.shade500,
                                  fontSize: 12,
                                ),
                              ),
                            ],
                          ),
                        ),
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: _reviews.length + (_hasMore ? 1 : 0),
                        separatorBuilder: (_, __) => const SizedBox(height: 12),
                        itemBuilder: (context, index) {
                          if (index == _reviews.length) {
                            return Padding(
                              padding: const EdgeInsets.symmetric(vertical: 16),
                              child: Center(
                                child: ElevatedButton(
                                  onPressed: () {
                                    _page += 1;
                                    _loadReviews();
                                  },
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF2A8A26),
                                  ),
                                  child: const Text('Muat Lebih Banyak'),
                                ),
                              ),
                            );
                          }

                          final review = _reviews[index];
                          final fotos = (review['fotos'] as List<dynamic>?) ?? [];

                          return Card(
                            color: Colors.grey.shade50,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            elevation: 0,
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      CircleAvatar(
                                        radius: 16,
                                        backgroundColor: Colors.grey.shade200,
                                        backgroundImage: (() {
                                          final photo = review['user']?['foto_profil'] ?? review['user']?['photo'];
                                          if (photo != null && photo.toString().isNotEmpty) {
                                            final photoUrl = photo.toString();
                                            return NetworkImage(
                                              photoUrl.startsWith('http')
                                                  ? photoUrl
                                                  : '${Constants.baseUrl.replaceAll('/api', '')}/storage/$photoUrl',
                                            );
                                          }
                                          return null;
                                        })(),
                                        child: (() {
                                          final photo = review['user']?['foto_profil'] ?? review['user']?['photo'];
                                          if (photo == null || photo.toString().isEmpty) {
                                            return Text(
                                              (review['user']?['name']?.toString() ?? 'User')[0].toUpperCase(),
                                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12, color: Colors.black87),
                                            );
                                          }
                                          return null;
                                        })(),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              review['user']?['name']?.toString() ?? 'User',
                                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                            ),
                                            const SizedBox(height: 2),
                                            Text(
                                              _formatRelativeTime(review['created_at']?.toString() ?? ''),
                                              style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                                            ),
                                          ],
                                        ),
                                      ),
                                      Row(
                                        children: List.generate(
                                          5,
                                          (i) => Icon(
                                            i < (review['rating'] as int? ?? 0) ? Icons.star_rounded : Icons.star_border_rounded,
                                            color: const Color(0xFFFFC107),
                                            size: 14,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  Text(
                                    review['komentar']?.toString() ?? '',
                                    style: const TextStyle(fontSize: 13, color: Colors.black87),
                                  ),
                                  if (fotos.isNotEmpty) ...[
                                    const SizedBox(height: 8),
                                    GridView.builder(
                                      shrinkWrap: true,
                                      physics: const NeverScrollableScrollPhysics(),
                                      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                                        crossAxisCount: 2,
                                        crossAxisSpacing: 8,
                                        mainAxisSpacing: 8,
                                        childAspectRatio: 1.0,
                                      ),
                                      itemCount: fotos.length,
                                      itemBuilder: (context, index) {
                                        final foto = fotos[index];
                                        final path = foto['foto_path']?.toString() ?? '';
                                        final fullImageUrl = path.startsWith('http')
                                            ? path
                                            : '${Constants.baseUrl.replaceAll('/api', '')}/storage/$path';
                                        final isVideo = foto['media_type']?.toString() == 'video';
                                        return GestureDetector(
                                          onTap: isVideo ? null : () => _openFullScreenPhotoPreview(fotos, index),
                                          child: ClipRRect(
                                            borderRadius: BorderRadius.circular(10),
                                            child: Stack(
                                              children: [
                                                if (isVideo)
                                                  Positioned.fill(
                                                    child: FutureBuilder<Uint8List?>(
                                                      future: ReviewService.getVideoThumbnail(fullImageUrl),
                                                      builder: (context, snapshot) {
                                                        if (snapshot.hasData && snapshot.data != null) {
                                                          return Image.memory(
                                                            snapshot.data!,
                                                            fit: BoxFit.cover,
                                                            width: double.infinity,
                                                            height: double.infinity,
                                                          );
                                                        }
                                                        return Container(
                                                          width: double.infinity,
                                                          height: double.infinity,
                                                          color: Colors.grey.shade200,
                                                          child: const Center(
                                                            child: Icon(Icons.videocam_rounded, size: 36, color: Colors.grey),
                                                          ),
                                                        );
                                                      },
                                                    ),
                                                  )
                                                else
                                                  Positioned.fill(
                                                    child: Image.network(
                                                      fullImageUrl,
                                                      fit: BoxFit.cover,
                                                      width: double.infinity,
                                                      height: double.infinity,
                                                      errorBuilder: (_, __, ___) => Container(
                                                        width: double.infinity,
                                                        height: double.infinity,
                                                        color: Colors.grey.shade200,
                                                        child: const Center(child: Icon(Icons.image_not_supported, color: Colors.grey)),
                                                      ),
                                                    ),
                                                  ),

                                                // Play icon overlay for video
                                                if (isVideo)
                                                  Positioned.fill(
                                                    child: Container(
                                                      decoration: BoxDecoration(borderRadius: BorderRadius.circular(10), color: Colors.black.withOpacity(0.25)),
                                                      child: Center(
                                                        child: Container(
                                                          decoration: BoxDecoration(color: Colors.white.withOpacity(0.95), shape: BoxShape.circle),
                                                          padding: const EdgeInsets.all(8),
                                                          child: const Icon(Icons.play_arrow, color: Color(0xFF2A8A26), size: 28),
                                                        ),
                                                      ),
                                                    ),
                                                  ),
                                              ],
                                            ),
                                          ),
                                        );
                                      },
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                  ],
                ),
    );
  }
}
