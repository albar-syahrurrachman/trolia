import 'dart:convert';
import 'package:http/http.dart' as http;
import '../utils/constants.dart';

class OngkirService {
	/// Hitung ongkos kirim berdasarkan koordinat tujuan.
	/// Mengembalikan Map berisi: success, ongkir, jarak_km, atau error message.
	static Future<Map<String, dynamic>> hitungOngkir(
		String token, {
		required double latitude,
		required double longitude,
	}) async {
		try {
			final response = await http.post(
				Uri.parse('${Constants.baseUrl}/hitung-ongkir'),
				headers: {
					'Authorization': 'Bearer $token',
					'Accept': 'application/json',
					'Content-Type': 'application/json',
				},
				body: jsonEncode({
					'latitude': latitude,
					'longitude': longitude,
				}),
			).timeout(const Duration(seconds: 15));

			final decoded = jsonDecode(response.body);

			if (response.statusCode == 200 && decoded['success'] == true) {
				return {
					'success': true,
					'ongkir': (decoded['data']['ongkir'] as num).toDouble(),
					'jarak_km': (decoded['data']['jarak_km'] as num).toDouble(),
				};
			}

			return {
				'success': false,
				'message': decoded['message']?.toString() ?? 'Gagal menghitung ongkir',
			};
		} catch (e) {
			return {
				'success': false,
				'message': 'Terjadi kesalahan: $e',
			};
		}
	}
}