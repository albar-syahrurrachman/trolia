import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'dart:typed_data';
import 'package:video_thumbnail/video_thumbnail.dart';
import 'package:path/path.dart' as path;
import 'package:path_provider/path_provider.dart';
import '../models/review_media.dart';
import '../utils/constants.dart';

class ReviewService {
  static Future<List<ReviewMedia>> pickImages({int maxCount = 5}) async {
    final picker = ImagePicker();
    final pickedFiles = await picker.pickMultiImage(imageQuality: 85);
    final media = <ReviewMedia>[];

    for (final pickedFile in pickedFiles) {
      if (media.length >= maxCount) break;
      final file = File(pickedFile.path);
      media.add(ReviewMedia(file: file, type: ReviewMediaType.image, size: file.lengthSync()));
    }

    return media;
  }

  static Future<ReviewMedia?> pickVideo() async {
    final picker = ImagePicker();
    final pickedFile = await picker.pickVideo(source: ImageSource.gallery);
    if (pickedFile == null) return null;
    final file = File(pickedFile.path);
    return ReviewMedia(file: file, type: ReviewMediaType.video, size: file.lengthSync());
  }

  static Future<File> compressImage(File image) async {
    final tempDir = await getTemporaryDirectory();
    final targetPath = path.join(tempDir.path, 'review_${DateTime.now().millisecondsSinceEpoch}${path.extension(image.path)}');
    final bytes = await image.readAsBytes();
    return File(targetPath).writeAsBytes(bytes);
  }

  static Future<Map<String, dynamic>> getProductReviewsPreview(String token, int barangId) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/products/$barangId/reviews/preview'),
        headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 20));

      final decoded = jsonDecode(response.body.isEmpty ? '{}' : response.body);
      if (response.statusCode == 200) {
        return {
          'success': true,
          'data': decoded['data'] ?? [],
          'total': decoded['total'] ?? 0,
          'counts': decoded['counts'] ?? {},
        };
      }
      return {'success': false, 'message': decoded['message']?.toString() ?? 'Gagal memuat ulasan'};
    } catch (e) {
      return {'success': false, 'message': 'Terjadi kesalahan: $e'};
    }
  }

  static Future<Map<String, dynamic>> getProductReviewsAll(String token, int barangId, {int rating = 0, bool withMedia = false, String sortBy = 'latest', int page = 1, int perPage = 10}) async {
    try {
      final query = <String, String>{'page': page.toString(), 'per_page': perPage.toString(), 'sort_by': sortBy};
      if (rating > 0) query['rating'] = rating.toString();
      if (withMedia) query['with_media'] = '1';
      final uri = Uri.parse('${Constants.baseUrl}/products/$barangId/reviews/all').replace(queryParameters: query);
      final response = await http.get(uri, headers: {'Authorization': 'Bearer $token', 'Accept': 'application/json'}).timeout(const Duration(seconds: 20));
      final decoded = jsonDecode(response.body.isEmpty ? '{}' : response.body);
      if (response.statusCode == 200) {
        return {
          'success': true,
          'data': decoded['data'] ?? [],
          'pagination': decoded['pagination'] ?? {},
        };
      }
      return {'success': false, 'message': decoded['message']?.toString() ?? 'Gagal memuat ulasan'};
    } catch (e) {
      return {'success': false, 'message': 'Terjadi kesalahan: $e'};
    }
  }

  static Future<Map<String, dynamic>> uploadReview({
    required String token,
    required int barangId,
    required int userId,
    required int pesananId,
    required int rating,
    required String komentar,
    required List<ReviewMedia> media,
  }) async {
    try {
      final request = http.MultipartRequest('POST', Uri.parse('${Constants.baseUrl}/reviews/submit'));
      request.headers['Authorization'] = 'Bearer $token';
      request.headers['Accept'] = 'application/json';
      request.fields['barang_id'] = barangId.toString();
      request.fields['user_id'] = userId.toString();
      request.fields['pesanan_id'] = pesananId.toString();
      request.fields['rating'] = rating.toString();
      request.fields['komentar'] = komentar;

      for (final item in media) {
        request.files.add(await http.MultipartFile.fromPath('media[]', item.file.path, filename: path.basename(item.file.path)));
      }

      final response = await request.send().timeout(const Duration(seconds: 45));
      final body = await response.stream.bytesToString();
      final decoded = jsonDecode(body.isEmpty ? '{}' : body);

      if (response.statusCode >= 200 && response.statusCode < 300) {
        return {'success': true, 'data': decoded['data'], 'message': decoded['message']?.toString() ?? 'Ulasan berhasil dikirim'};
      }

      return {'success': false, 'message': decoded['message']?.toString() ?? 'Gagal mengirim ulasan'};
    } catch (e) {
      return {'success': false, 'message': 'Terjadi kesalahan: $e'};
    }
  }

  static Future<Uint8List?> getVideoThumbnail(String videoPath) async {
    try {
      final thumbnail = await VideoThumbnail.thumbnailData(
        video: videoPath,
        imageFormat: ImageFormat.PNG,
        maxWidth: 400,
        quality: 75,
      );
      return thumbnail;
    } catch (e) {
      // ignore: avoid_print
      print('Error generating video thumbnail: $e');
      return null;
    }
  }
}
