class UpdateInfoModel {
  final bool hasUpdate;
  final String? title;
  final String? message;
  final String? versiAplikasi;
  final String? linkDownload;
  final String? createdAt;

  UpdateInfoModel({
    required this.hasUpdate,
    this.title,
    this.message,
    this.versiAplikasi,
    this.linkDownload,
    this.createdAt,
  });

  factory UpdateInfoModel.fromJson(Map<String, dynamic> json) {
    bool parseHasUpdate(dynamic value) {
      if (value is bool) return value;
      if (value is num) return value != 0;
      if (value is String) {
        final lower = value.toLowerCase().trim();
        return lower == 'true' || lower == '1';
      }
      return false;
    }

    return UpdateInfoModel(
      hasUpdate: parseHasUpdate(json['has_update']),
      title: json['title']?.toString(),
      message: json['message']?.toString(),
      versiAplikasi: json['versi_aplikasi']?.toString(),
      linkDownload: json['link_download']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}
