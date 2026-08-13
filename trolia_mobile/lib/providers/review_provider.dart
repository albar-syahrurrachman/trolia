import 'dart:io';
import 'package:flutter/foundation.dart';
import '../models/review_media.dart';

class ReviewProvider extends ChangeNotifier {
  final List<ReviewMedia> _selectedMedia = [];

  List<ReviewMedia> get selectedMedia => List.unmodifiable(_selectedMedia);

  void addMedia(List<ReviewMedia> media) {
    for (final item in media) {
      if (_selectedMedia.length >= 5) break;
      if (!_selectedMedia.any((existing) => existing.file.path == item.file.path)) {
        _selectedMedia.add(item);
      }
    }
    // Debug assist when testing reactive submit state
    // ignore: avoid_print
    print('DEBUG: addMedia - selectedMedia.length = ${_selectedMedia.length}');
    // ignore: avoid_print
    print('DEBUG: isValidForSubmit = ${isValidForSubmit()}');
    notifyListeners();
  }

  void removeMedia(int index) {
    if (index < 0 || index >= _selectedMedia.length) return;
    _selectedMedia.removeAt(index);
    // ignore: avoid_print
    print('DEBUG: removeMedia - selectedMedia.length = ${_selectedMedia.length}');
    // ignore: avoid_print
    print('DEBUG: isValidForSubmit = ${isValidForSubmit()}');
    notifyListeners();
  }

  void clearMedia() {
    _selectedMedia.clear();
    // ignore: avoid_print
    print('DEBUG: clearMedia - selectedMedia.length = ${_selectedMedia.length}');
    // ignore: avoid_print
    print('DEBUG: isValidForSubmit = ${isValidForSubmit()}');
    notifyListeners();
  }

  double getTotalSizeMB() {
    final bytes = _selectedMedia.fold<int>(0, (sum, item) => sum + item.file.lengthSync());
    return bytes / (1024 * 1024);
  }

  bool isValidForSubmit() {
    return _selectedMedia.isNotEmpty && getTotalSizeMB() <= 50.0;
  }
}
