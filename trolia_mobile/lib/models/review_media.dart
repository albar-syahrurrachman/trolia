import 'dart:io';

enum ReviewMediaType { image, video }

class ReviewMedia {
  final File file;
  final ReviewMediaType type;
  final int size;

  ReviewMedia({required this.file, required this.type, required this.size});
}
