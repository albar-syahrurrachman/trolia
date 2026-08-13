import 'package:http/http.dart' as http;
import 'dart:convert';
import '../utils/constants.dart';
import '../models/update_info_model.dart';

class UpdateInfoService {
  static Future<UpdateInfoModel> getLatestUpdate(String token) async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/notifications/latest-update'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        final jsonBody = json.decode(response.body);
        if (jsonBody is Map<String, dynamic>) {
          return UpdateInfoModel.fromJson(jsonBody);
        }
      }
    } catch (_) {
      // ignore and return fallback
    }
    return UpdateInfoModel(hasUpdate: false);
  }

  static Future<UpdateInfoModel> getPublicLatestUpdate() async {
    try {
      final response = await http.get(
        Uri.parse('${Constants.baseUrl}/app-update-check'),
        headers: {'Accept': 'application/json'},
      );
      if (response.statusCode == 200) {
        final jsonBody = json.decode(response.body);
        if (jsonBody is Map<String, dynamic>) {
          return UpdateInfoModel.fromJson(jsonBody);
        }
      }
    } catch (_) {
      // ignore, fallback ke hasUpdate: false supaya app tetap bisa dipakai kalau API down
    }
    return UpdateInfoModel(hasUpdate: false);
  }
}
