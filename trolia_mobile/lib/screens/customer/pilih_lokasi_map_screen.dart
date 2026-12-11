import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';

class PilihLokasiMapScreen extends StatefulWidget {
  final double? initialLatitude;
  final double? initialLongitude;

  const PilihLokasiMapScreen({
    super.key,
    this.initialLatitude,
    this.initialLongitude,
  });

  @override
  State<PilihLokasiMapScreen> createState() => _PilihLokasiMapScreenState();
}

class _PilihLokasiMapScreenState extends State<PilihLokasiMapScreen> {
  final MapController _mapController = MapController();
  late final LatLng _initialCenter;
  LatLng _currentCenter = const LatLng(0, 0);
  String _alamat = 'Mencari alamat...';
  bool _isLoadingAlamat = false;
  bool _isSatelliteView = false;
  Timer? _debounceTimer;

  @override
  void initState() {
    super.initState();

    // Titik awal peta: gunakan data edit jika ada, jika tidak pakai default toko Trolia.
    _initialCenter = LatLng(
      widget.initialLatitude ?? -7.1183833,
      widget.initialLongitude ?? 108.2657425,
    );
    _currentCenter = _initialCenter;

    // Ambil alamat awal setelah widget pertama kali dibangun.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _updateAlamatUntukPusat(_currentCenter);
    });
  }

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }

  // Fungsi untuk mengatur alamat berdasarkan koordinat titik tengah peta.
  void _updateAlamatUntukPusat(LatLng center) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 500), () async {
      if (!mounted) return;

      setState(() {
        _isLoadingAlamat = true;
        _alamat = 'Mencari alamat...';
      });

      try {
        final placemarks = await placemarkFromCoordinates(
          center.latitude,
          center.longitude,
        );

        if (!mounted) return;

        if (placemarks.isNotEmpty) {
          final place = placemarks.first;
          final alamatLengkap = LocationHelper.removePlusCodes([
            place.street,
            place.subLocality,
            place.locality,
            place.subAdministrativeArea,
            place.administrativeArea,
            place.country,
          ].whereType<String>().where((value) => value.isNotEmpty).join(', '));

          setState(() {
            _alamat = alamatLengkap.isNotEmpty
                ? alamatLengkap
                : 'Alamat tidak ditemukan';
          });
        } else {
          setState(() {
            _alamat = 'Alamat tidak ditemukan';
          });
        }
      } catch (_) {
        if (!mounted) return;
        setState(() {
          _alamat = 'Gagal mengambil alamat';
        });
      } finally {
        if (mounted) {
          setState(() {
            _isLoadingAlamat = false;
          });
        }
      }
    });
  }

  // Fungsi untuk mengaktifkan lokasi GPS user saat ini.
  Future<void> _autoCenterKeLokasiUser() async {
    bool serviceEnabled;
    LocationPermission permission;

    serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Layanan lokasi belum aktif.')),
      );
      return;
    }

    permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        if (!mounted) return;
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(const SnackBar(content: Text('Izin lokasi ditolak.')));
        return;
      }
    }

    if (permission == LocationPermission.deniedForever) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Izin lokasi ditolak permanen.')),
      );
      return;
    }

    try {
      final position = await Geolocator.getCurrentPosition();
      final target = LatLng(position.latitude, position.longitude);

      if (!mounted) return;
      _mapController.move(target, 16);
      setState(() {
        _currentCenter = target;
      });
      _updateAlamatUntukPusat(target);
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Gagal mengambil lokasi saat ini.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Pilih Lokasi Pengiriman'),
        backgroundColor: const Color(0xFF2A8A26),
        foregroundColor: Colors.white,
      ),
      body: Stack(
        children: [
          // Peta utama yang mengisi layar.
          FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: _initialCenter,
              initialZoom: 16,
              onPositionChanged: (position, hasGesture) {
                if (hasGesture) {
                  setState(() {
                    _currentCenter = position.center ?? _currentCenter;
                  });
                  _updateAlamatUntukPusat(position.center ?? _currentCenter);
                }
              },
            ),
            children: [
              TileLayer(
                urlTemplate: _isSatelliteView
                    ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
                    : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.trolia_mobile',
              ),
            ],
          ),

          Positioned(
            right: ResponsiveHelper.wp(context, 4),
            top:
                ResponsiveHelper.topSafeAreaPadding(context) +
                ResponsiveHelper.hp(context, 2),
            child: Material(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              elevation: 3,
              child: InkWell(
                borderRadius: BorderRadius.circular(8),
                onTap: () {
                  setState(() {
                    _isSatelliteView = !_isSatelliteView;
                  });
                },
                child: Padding(
                  padding: const EdgeInsets.all(10),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        _isSatelliteView
                            ? Icons.map_rounded
                            : Icons.satellite_alt_rounded,
                        size: ResponsiveHelper.wp(context, 4.8),
                        color: const Color(0xFF2A8A26),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        _isSatelliteView ? 'Peta' : 'Satelit',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          fontWeight: FontWeight.w600,
                          color: Color(0xFF1E1E1E),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),

          // Marker lokasi yang tetap di tengah layar.
          Positioned.fill(
            child: IgnorePointer(
              child: Center(
                child: Transform.translate(
                  offset: const Offset(0, -20),
                  child: Icon(
                    Icons.location_on,
                    color: Colors.red,
                    size: ResponsiveHelper.wp(context, 10.67),
                  ),
                ),
              ),
            ),
          ),

          // Tombol auto-center ke lokasi user.
          Positioned(
            right: ResponsiveHelper.wp(context, 4),
            bottom: ResponsiveHelper.hp(context, 20),
            child: FloatingActionButton.small(
              backgroundColor: const Color(0xFF2A8A26),
              onPressed: _autoCenterKeLokasiUser,
              child: Icon(
                Icons.my_location,
                color: Colors.white,
                size: ResponsiveHelper.wp(context, 6.4),
              ),
            ),
          ),

          // Panel alamat dan tombol konfirmasi di bagian bawah.
          Positioned(
            left: 0,
            right: 0,
            bottom: 0,
            child: Container(
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(20),
                  topRight: Radius.circular(20),
                ),
              ),
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.hp(context, 2),
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.navigationBarHeight(context) +
                    ResponsiveHelper.hp(context, 2),
              ),
              child: Center(
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Icon(
                            Icons.location_on,
                            color: const Color(0xFF2A8A26),
                            size: ResponsiveHelper.wp(context, 6.4),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            'Lokasi yang dipilih',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: ResponsiveHelper.sp(context, 16),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          if (_isLoadingAlamat)
                            SizedBox(
                              width: ResponsiveHelper.wp(context, 4.27),
                              height: ResponsiveHelper.wp(context, 4.27),
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          else
                            Icon(
                              Icons.map,
                              size: ResponsiveHelper.wp(context, 4.27),
                              color: Colors.grey,
                            ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              _alamat,
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 14),
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),
                      SizedBox(
                        width: double.infinity,
                        height: ResponsiveHelper.hp(context, 6),
                        child: ElevatedButton(
                          onPressed: () {
                            Navigator.pop(context, {
                              'latitude': _currentCenter.latitude,
                              'longitude': _currentCenter.longitude,
                              'alamat': _alamat,
                            });
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2A8A26),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: Text(
                            'Gunakan Lokasi Ini',
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 14),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
