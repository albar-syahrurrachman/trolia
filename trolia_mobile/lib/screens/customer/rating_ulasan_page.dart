import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../models/pesanan_model.dart';
import '../../services/ulasan_service.dart';
import '../../services/storage_service.dart';
import '../../providers/user_provider.dart';
import '../../helpers/notification_helper.dart';
import '../../utils/constants.dart';
import '../ulasan_screen.dart';

class RatingUlasanPage extends StatefulWidget {
  final PesananModel pesanan;

  const RatingUlasanPage({Key? key, required this.pesanan}) : super(key: key);

  @override
  State<RatingUlasanPage> createState() => _RatingUlasanPageState();
}

class _RatingUlasanPageState extends State<RatingUlasanPage> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color kBgGrey = Color(0xFFF5F5F5);

  final StorageService _storageService = StorageService();

  List<Map<String, dynamic>> _items = [];
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _loadItems();
  }

  Future<void> _loadItems() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final token = await _storageService.getToken() ?? '';
      final result = await UlasanService.getItemsForReview(token, widget.pesanan.id);
      if (!mounted) return;
      if (result['success'] == true) {
        setState(() {
          _items = (result['items'] as List<dynamic>)
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _isLoading = false;
        });
      } else {
        setState(() {
          _errorMessage = result['message']?.toString() ?? 'Gagal memuat data';
          _isLoading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Terjadi kesalahan: $e';
        _isLoading = false;
      });
    }
  }

  String _buildImageUrl(String? foto) {
    if (foto == null || foto.isEmpty) return '';
    if (foto.startsWith('http')) return foto;
    return '${Constants.baseUrl.replaceAll('/api', '')}/storage/$foto';
  }

  Future<void> _navigateToReviewScreen(Map<String, dynamic> item) async {
    final user = context.read<UserProvider>().user;
    final userId = int.tryParse(user?['id']?.toString() ?? '0') ?? 0;

    if (!mounted) return;

    await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => UlasanScreen(
          barangId: item['barang_id'] as int,
          pesananId: widget.pesanan.id,
          userId: userId,
          barangName: item['nama']?.toString(),
        ),
      ),
    );

    if (mounted) {
      await _loadItems();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kBgGrey,
      appBar: AppBar(
        elevation: 0,
        backgroundColor: primaryGreen,
        title: const Text(
          'Beri Penilaian dan Ulasan',
          style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 18),
        ),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: primaryGreen))
          : _errorMessage != null
              ? _buildError()
              : _buildList(),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.error_outline, size: 60, color: Colors.red),
            const SizedBox(height: 16),
            Text(_errorMessage!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.red)),
            const SizedBox(height: 16),
            ElevatedButton(
              onPressed: _loadItems,
              style: ElevatedButton.styleFrom(backgroundColor: primaryGreen),
              child: const Text('Coba Lagi', style: TextStyle(color: Colors.white)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildList() {
    if (_items.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 32),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.star_border_rounded, size: 100, color: Colors.grey.shade300),
              const SizedBox(height: 24),
              const Text(
                'Tidak ada produk untuk diulas',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
              ),
            ],
          ),
        ),
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: _items.length,
      separatorBuilder: (_, __) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final item = _items[index];
        final sudahDiulas = item['sudah_diulas'] == true;
        final imageUrl = _buildImageUrl(item['foto']?.toString());
        final rating = item['rating'] as int?;

        return Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            boxShadow: [
              BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 8, offset: const Offset(0, 2)),
            ],
          ),
          child: Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: SizedBox(
                  width: 60,
                  height: 60,
                  child: imageUrl.isNotEmpty
                      ? Image.network(imageUrl, fit: BoxFit.cover,
                          errorBuilder: (_, __, ___) => Container(
                              color: Colors.grey.shade100,
                              child: Icon(Icons.inventory_2_outlined, color: Colors.grey.shade300)))
                      : Container(
                          color: Colors.grey.shade100,
                          child: Icon(Icons.inventory_2_outlined, color: Colors.grey.shade300)),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item['nama']?.toString() ?? 'Produk',
                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                    ),
                    const SizedBox(height: 4),
                    if (sudahDiulas && rating != null)
                      Row(
                        children: List.generate(5, (i) => Icon(
                              i < rating ? Icons.star_rounded : Icons.star_border_rounded,
                              color: const Color(0xFFFFC107),
                              size: 16,
                            )),
                      )
                    else
                      Text('Jumlah: ${item['jumlah']}',
                          style: TextStyle(fontSize: 11.5, color: Colors.grey.shade500)),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              sudahDiulas
                  ? Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: primaryGreen.withOpacity(0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Text('Sudah diulas',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: primaryGreen)),
                    )
                  : OutlinedButton(
                      onPressed: () => _navigateToReviewScreen(item),
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(color: primaryGreen),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                      child: const Text('Nilai', style: TextStyle(color: primaryGreen, fontSize: 12, fontWeight: FontWeight.w700)),
                    ),
            ],
          ),
        );
      },
    );
  }
}
