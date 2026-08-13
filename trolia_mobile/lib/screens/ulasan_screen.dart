import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'dart:typed_data';
import 'package:video_thumbnail/video_thumbnail.dart';
import '../helpers/notification_helper.dart';
import '../helpers/responsive_helper.dart';
import '../models/review_media.dart';
import '../providers/review_provider.dart';
import '../services/review_service.dart';
import '../services/storage_service.dart';

class UlasanScreen extends StatefulWidget {
  final int barangId;
  final int pesananId;
  final int userId;
  final String? barangName;

  const UlasanScreen({Key? key, required this.barangId, required this.pesananId, required this.userId, this.barangName}) : super(key: key);

  @override
  State<UlasanScreen> createState() => _UlasanScreenState();
}

class _UlasanScreenState extends State<UlasanScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  final StorageService _storageService = StorageService();
  final TextEditingController _komentarController = TextEditingController();
  final ValueNotifier<int> _ratingNotifier = ValueNotifier<int>(0);
  final ValueNotifier<bool> _isSubmittingNotifier = ValueNotifier<bool>(false);
  String _token = '';

  @override
  void dispose() {
    _komentarController.dispose();
    _ratingNotifier.dispose();
    _isSubmittingNotifier.dispose();
    super.dispose();
  }

  Future<void> _loadToken() async {
    final token = await _storageService.getToken() ?? '';
    if (!mounted) return;
    setState(() => _token = token);
  }

  @override
  void initState() {
    super.initState();
    _loadToken();
    _komentarController.addListener(() {
      if (!mounted) return;
      setState(() {});
    });
  }

  Future<void> _pickMedia(ReviewProvider provider, ReviewMediaType type) async {
    if (provider.selectedMedia.length >= 5) {
      NotificationHelper.showError('Maksimal 5 media per ulasan');
      return;
    }

    if (type == ReviewMediaType.image) {
      final images = await ReviewService.pickImages(maxCount: 5 - provider.selectedMedia.length);
      if (images.isNotEmpty) {
        provider.addMedia(images);
      }
      return;
    }

    final video = await ReviewService.pickVideo();
    if (video != null) {
      provider.addMedia([video]);
    }
  }

  Future<void> _submitReview(ReviewProvider provider) async {
    if (_token.isEmpty) {
      NotificationHelper.showError('Silakan login ulang');
      return;
    }

    final rating = _ratingNotifier.value;
    final komentar = _komentarController.text.trim();
    if (rating == 0 || komentar.length < 10) {
      NotificationHelper.showError('Beri rating dan komentar minimal 10 karakter');
      return;
    }

    if (!provider.isValidForSubmit()) {
      NotificationHelper.showError('Total ukuran media melebihi batas 50 MB');
      return;
    }

    _isSubmittingNotifier.value = true;
    final result = await ReviewService.uploadReview(
      token: _token,
      barangId: widget.barangId,
      userId: widget.userId,
      pesananId: widget.pesananId,
      rating: rating,
      komentar: komentar,
      media: provider.selectedMedia,
    );
    _isSubmittingNotifier.value = false;

    if (!mounted) return;
    if (result['success'] == true) {
      NotificationHelper.showSuccess('Ulasan berhasil dikirim ✓');
      provider.clearMedia();
      _komentarController.clear();
      _ratingNotifier.value = 0;
      Navigator.pop(context);
    } else {
      NotificationHelper.showError(result['message']?.toString() ?? 'Gagal mengirim ulasan');
    }
  }

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider(
      create: (_) => ReviewProvider(),
      child: Consumer<ReviewProvider>(
        builder: (context, provider, _) {
          return Scaffold(
            backgroundColor: const Color(0xFFF5F5F5),
            appBar: AppBar(
              backgroundColor: primaryGreen,
              title: const Text('Tulis Ulasan', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
              iconTheme: const IconThemeData(color: Colors.white),
            ),
            body: SafeArea(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(widget.barangName ?? 'Produk', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                    const SizedBox(height: 12),
                    _buildRatingSelector(),
                    const SizedBox(height: 16),
                    _buildKomentarField(),
                    const SizedBox(height: 16),
                    _buildMediaSection(provider),
                    const SizedBox(height: 16),
                    _buildSizeIndicator(provider),
                    const SizedBox(height: 24),
                    _buildSubmitButton(provider),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildRatingSelector() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Rating', style: TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 10),
          ValueListenableBuilder<int>(
            valueListenable: _ratingNotifier,
            builder: (context, rating, _) {
              return Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (index) {
                  final starIndex = index + 1;
                  return GestureDetector(
                    onTap: () => _ratingNotifier.value = starIndex,
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: Icon(
                        starIndex <= rating ? Icons.star_rounded : Icons.star_border_rounded,
                        color: const Color(0xFFFFC107),
                        size: 38,
                      ),
                    ),
                  );
                }),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildKomentarField() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Komentar', style: TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          TextField(
            controller: _komentarController,
            maxLines: 5,
            maxLength: 500,
            decoration: InputDecoration(
              hintText: 'Ceritakan pengalaman Anda tentang produk ini (minimal 10 karakter)',
              filled: true,
              fillColor: const Color(0xFFF5F5F5),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: BorderSide.none),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMediaSection(ReviewProvider provider) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Text('Media', style: TextStyle(fontWeight: FontWeight.w700)),
              const Spacer(),
              TextButton.icon(
                onPressed: provider.selectedMedia.length >= 5 ? null : () => _pickMedia(provider, ReviewMediaType.image),
                icon: const Icon(Icons.add_photo_alternate_outlined),
                label: const Text('Pilih Foto'),
              ),
              const SizedBox(width: 8),
              TextButton.icon(
                onPressed: provider.selectedMedia.length >= 5 ? null : () => _pickMedia(provider, ReviewMediaType.video),
                icon: const Icon(Icons.videocam_outlined),
                label: const Text('Pilih Video'),
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (provider.selectedMedia.isEmpty)
            Container(
              padding: const EdgeInsets.all(20),
              width: double.infinity,
              decoration: BoxDecoration(color: const Color(0xFFF5F5F5), borderRadius: BorderRadius.circular(10)),
              child: const Center(child: Text('Belum ada media yang dipilih', style: TextStyle(color: Colors.grey))),
            )
          else
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: provider.selectedMedia.length,
              gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: ResponsiveHelper.isTablet(context) ? 3 : 2,
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
              ),
              itemBuilder: (context, index) {
                final media = provider.selectedMedia[index];
                return Stack(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: Builder(
                        builder: (context) {
                          final isVideo = media.type == ReviewMediaType.video ||
                              media.file.path.toLowerCase().endsWith('.mp4') ||
                              media.file.path.toLowerCase().endsWith('.mov') ||
                              media.file.path.toLowerCase().endsWith('.mkv');
                          // Debug file path
                          // ignore: avoid_print
                          print('DEBUG: media.file.path = ${media.file.path}');
                          // ignore: avoid_print
                          print('DEBUG: isVideo = $isVideo');

                          if (isVideo) {
                            return FutureBuilder<Uint8List?>(
                              future: VideoThumbnail.thumbnailData(
                                video: media.file.path,
                                imageFormat: ImageFormat.PNG,
                                maxWidth: 400,
                                quality: 75,
                              ),
                              builder: (context, snapshot) {
                                if (snapshot.connectionState == ConnectionState.done && snapshot.hasData && snapshot.data != null) {
                                  return ClipRRect(
                                    borderRadius: BorderRadius.circular(10),
                                    child: Stack(
                                      fit: StackFit.expand,
                                      children: [
                                        Image.memory(snapshot.data!, fit: BoxFit.cover),
                                        Container(color: Colors.black.withOpacity(0.06)),
                                      ],
                                    ),
                                  );
                                }

                                return ClipRRect(
                                  borderRadius: BorderRadius.circular(10),
                                  child: Container(
                                    color: Colors.grey.shade200,
                                    child: const Center(
                                      child: Icon(Icons.videocam_outlined, size: 40, color: Colors.black54),
                                    ),
                                  ),
                                );
                              },
                            );
                          }

                          return ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: Image.file(media.file, fit: BoxFit.cover, width: double.infinity, height: double.infinity),
                          );
                        },
                      ),
                    ),
                    if (media.type == ReviewMediaType.video)
                      Positioned.fill(
                        child: Container(
                          decoration: BoxDecoration(borderRadius: BorderRadius.circular(10), color: Colors.black.withOpacity(0.15)),
                        ),
                      ),
                    if (media.type == ReviewMediaType.video)
                      const Positioned(
                        top: 0,
                        left: 0,
                        right: 0,
                        bottom: 0,
                        child: Center(
                          child: CircleAvatar(
                            radius: 22,
                            backgroundColor: Colors.white70,
                            child: Icon(Icons.play_arrow, color: Color(0xFF2A8A26), size: 28),
                          ),
                        ),
                      ),
                    Positioned(
                      top: 6,
                      right: 6,
                      child: GestureDetector(
                        onTap: () => provider.removeMedia(index),
                        child: Container(
                          decoration: const BoxDecoration(color: Colors.black54, shape: BoxShape.circle),
                          padding: const EdgeInsets.all(4),
                          child: const Icon(Icons.close, color: Colors.white, size: 16),
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
        ],
      ),
    );
  }

  Widget _buildSizeIndicator(ReviewProvider provider) {
    final sizeMB = provider.getTotalSizeMB();
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Ukuran File: ${sizeMB.toStringAsFixed(1)} / 50 MB', style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          LinearProgressIndicator(
            value: (sizeMB / 50).clamp(0.0, 1.0),
            backgroundColor: Colors.grey.shade200,
            color: primaryGreen,
          ),
        ],
      ),
    );
  }

  Widget _buildSubmitButton(ReviewProvider provider) {
    return Consumer<ReviewProvider>(
      builder: (context, provider, _) {
        final isValid = _ratingNotifier.value > 0 && _komentarController.text.trim().length >= 10 && provider.isValidForSubmit();
        return ValueListenableBuilder<bool>(
          valueListenable: _isSubmittingNotifier,
          builder: (context, isSubmitting, _) {
            return SizedBox(
              width: double.infinity,
              height: 50,
              child: ElevatedButton(
                onPressed: isSubmitting || !isValid ? null : () => _submitReview(provider),
                style: ElevatedButton.styleFrom(
                  backgroundColor: isValid ? primaryGreen : Colors.grey.shade300,
                  disabledBackgroundColor: Colors.grey.shade300,
                ),
                child: isSubmitting
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('Kirim Ulasan', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
              ),
            );
          },
        );
      },
    );
  }
}
