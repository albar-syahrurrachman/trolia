import 'dart:io';

import 'package:crop_your_image/crop_your_image.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image/image.dart' as img;
import 'package:path/path.dart' as path;
import 'package:path_provider/path_provider.dart';

const Color _primaryGreen = Color(0xFF2A8A26);

Uint8List _rotateImageBytes(Uint8List bytes) {
  final decodedImage = img.decodeImage(bytes);
  if (decodedImage == null) {
    throw const FormatException('Format foto tidak didukung.');
  }
  final rotatedImage = img.copyRotate(decodedImage, angle: 90);
  return Uint8List.fromList(img.encodeJpg(rotatedImage, quality: 90));
}

class ProfilePhotoCropScreen extends StatefulWidget {
  const ProfilePhotoCropScreen({
    super.key,
    required this.imageBytes,
    required this.fileExtension,
  });

  final Uint8List imageBytes;
  final String fileExtension;

  @override
  State<ProfilePhotoCropScreen> createState() => _ProfilePhotoCropScreenState();
}

class _ProfilePhotoCropScreenState extends State<ProfilePhotoCropScreen> {
  final CropController _cropController = CropController();
  late Uint8List _imageBytes = widget.imageBytes;
  late String _fileExtension = widget.fileExtension;
  Rect? _cropRect;
  double? _initialCropSize;
  double _zoom = 1;
  int _imageRevision = 0;
  bool _isCropReady = false;
  bool _isCropping = false;
  bool _isRotating = false;

  void _startCrop() {
    if (!_isCropReady || _isCropping) return;
    setState(() => _isCropping = true);
    try {
      _cropController.crop();
    } catch (_) {
      if (!mounted) return;
      setState(() => _isCropping = false);
      _showError('Gagal memotong foto. Silakan coba lagi.');
    }
  }

  Future<void> _rotateImage() async {
    if (!_isCropReady || _isCropping || _isRotating) return;
    setState(() => _isRotating = true);
    try {
      final rotatedBytes = await compute(_rotateImageBytes, _imageBytes);
      if (!mounted) return;
      setState(() {
        _imageBytes = rotatedBytes;
        _fileExtension = '.jpg';
        _zoom = 1;
        _cropRect = null;
        _initialCropSize = null;
        _isCropReady = false;
        _imageRevision++;
      });
    } catch (_) {
      if (!mounted) return;
      _showError('Gagal memutar foto. Silakan coba lagi.');
    } finally {
      if (mounted) setState(() => _isRotating = false);
    }
  }

  void _setZoom(double value) {
    final cropRect = _cropRect;
    final initialSize = _initialCropSize;
    if (!_isCropReady ||
        _isCropping ||
        _isRotating ||
        cropRect == null ||
        initialSize == null) {
      return;
    }
    final zoom = value.clamp(1.0, 2.5);
    setState(() => _zoom = zoom);
    final size = initialSize / zoom;
    try {
      _cropController.cropRect = Rect.fromCenter(
        center: cropRect.center,
        width: size,
        height: size,
      );
    } catch (_) {
      if (mounted) _showError('Gagal mengubah skala foto.');
    }
  }

  void _changeZoom(double delta) {
    _setZoom((_zoom + delta).clamp(1.0, 2.5));
  }

  Future<void> _handleCropResult(CropResult result) async {
    if (result is CropFailure) {
      if (!mounted) return;
      setState(() => _isCropping = false);
      _showError('Gagal memotong foto. Silakan coba lagi.');
      return;
    }
    if (result is! CropSuccess) return;

    try {
      final tempDirectory = await getTemporaryDirectory();
      final extension = _fileExtension.isEmpty ? '.jpg' : _fileExtension;
      final outputPath = path.join(
        tempDirectory.path,
        'profile_crop_${DateTime.now().microsecondsSinceEpoch}$extension',
      );
      final croppedFile = await File(
        outputPath,
      ).writeAsBytes(result.croppedImage, flush: true);
      if (!await croppedFile.exists()) {
        throw const FileSystemException('Cropped image was not saved');
      }
      if (mounted) Navigator.of(context).pop(croppedFile);
    } catch (_) {
      if (!mounted) return;
      setState(() => _isCropping = false);
      _showError('Gagal menyimpan hasil crop. Silakan coba lagi.');
    }
  }

  void _showError(String message) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Potong Foto Profil'),
        backgroundColor: _primaryGreen,
        foregroundColor: Colors.white,
        systemOverlayStyle: const SystemUiOverlayStyle(
          statusBarColor: _primaryGreen,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        elevation: 0,
      ),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: Crop(
                key: ValueKey(_imageRevision),
                image: _imageBytes,
                controller: _cropController,
                aspectRatio: 1,
                baseColor: Colors.black,
                maskColor: Colors.black.withValues(alpha: 0.6),
                progressIndicator: const CircularProgressIndicator(),
                interactive: true,
                onMoved: (cropRect, _) {
                  _cropRect = cropRect;
                  _initialCropSize ??= cropRect.width;
                },
                onStatusChanged: (status) {
                  if (!mounted) return;
                  final ready = status == CropStatus.ready;
                  if (_isCropReady != ready) {
                    setState(() => _isCropReady = ready);
                  }
                },
                onCropped: _handleCropResult,
              ),
            ),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.zoom_in, color: _primaryGreen),
                      const SizedBox(width: 8),
                      const Text(
                        'Skala',
                        style: TextStyle(fontWeight: FontWeight.w600),
                      ),
                      const Spacer(),
                      Text(
                        '${_zoom.toStringAsFixed(1)}×',
                        style: const TextStyle(
                          color: _primaryGreen,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                  Row(
                    children: [
                      IconButton(
                        tooltip: 'Perkecil',
                        onPressed: _isCropReady && !_isCropping && !_isRotating
                            ? () => _changeZoom(-0.1)
                            : null,
                        icon: const Icon(Icons.remove_circle_outline),
                      ),
                      Expanded(
                        child: Slider(
                          value: _zoom,
                          min: 1,
                          max: 2.5,
                          divisions: 15,
                          activeColor: _primaryGreen,
                          onChanged:
                              _isCropReady && !_isCropping && !_isRotating
                              ? _setZoom
                              : null,
                        ),
                      ),
                      IconButton(
                        tooltip: 'Perbesar',
                        onPressed: _isCropReady && !_isCropping && !_isRotating
                            ? () => _changeZoom(0.1)
                            : null,
                        icon: const Icon(Icons.add_circle_outline),
                      ),
                    ],
                  ),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed:
                              _isCropReady && !_isCropping && !_isRotating
                              ? _rotateImage
                              : null,
                          icon: _isRotating
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                )
                              : const Icon(Icons.rotate_right),
                          label: const Text('Putar'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: _primaryGreen,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        flex: 2,
                        child: FilledButton.icon(
                          onPressed:
                              _isCropReady && !_isCropping && !_isRotating
                              ? _startCrop
                              : null,
                          icon: _isCropping
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(Icons.crop),
                          label: Text(
                            _isCropping ? 'Memproses...' : 'Potong & Simpan',
                          ),
                          style: FilledButton.styleFrom(
                            backgroundColor: _primaryGreen,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
