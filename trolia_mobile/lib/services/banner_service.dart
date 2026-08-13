import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';

class BannerService {
  static Future<List<dynamic>> getBanners(String token) async {
    final response = await http
        .get(
          Uri.parse('${Constants.baseUrl}/banner'),
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        )
        .timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      return json.decode(response.body) as List<dynamic>;
    } else {
      throw Exception('Gagal mengambil banner: ${response.statusCode}');
    }
  }
}
