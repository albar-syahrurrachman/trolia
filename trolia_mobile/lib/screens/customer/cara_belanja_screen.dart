import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'dart:convert';
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/alamat_model.dart';
import '../../providers/alamat_provider.dart';
import '../../utils/constants.dart';
import 'tambah_edit_alamat_page.dart';
import '../../models/toko_model.dart';

class CaraBelanjaScreen extends StatefulWidget {
  final int initialTab;
  const CaraBelanjaScreen({Key? key, this.initialTab = 0}) : super(key: key);

  @override
  State<CaraBelanjaScreen> createState() => _CaraBelanjaScreenState();
}

class _CaraBelanjaScreenState extends State<CaraBelanjaScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color lightGreenBg = Color(0xFFE8F5E9);
  static const Color labelColor = Color(0xFF1E1E1E);
  static const Color subtitleColor = Color(0xFF8A8A8A);
  static const Color pageBackground = Color(0xFFF5F5F5);
  late bool _isDelivery;

  List<TokoModel> _daftarToko = [];
  bool _isLoadingToko = true;
  String? _errorToko;

  @override
  void initState() {
    super.initState();
    _isDelivery = widget.initialTab == 0;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<AlamatProvider>(context, listen: false).fetchAlamat();
      _fetchToko();
    });
  }

  Future<void> _fetchToko() async {
    setState(() {
      _isLoadingToko = true;
      _errorToko = null;
    });
    try {
      final response = await http.get(Uri.parse('${Constants.baseUrl}/toko'));
      if (response.statusCode == 200) {
        final List data = json.decode(response.body);
        setState(() {
          _daftarToko = data.map((e) => TokoModel.fromJson(e)).toList();
          _isLoadingToko = false;
        });
      } else {
        setState(() {
          _errorToko = 'Gagal memuat data toko';
          _isLoadingToko = false;
        });
      }
    } catch (e) {
      setState(() {
        _errorToko = 'Tidak dapat terhubung ke server';
        _isLoadingToko = false;
      });
    }
  }

  Future<void> _bukaGoogleMaps(double lat, double lng, String namaToko) async {
    final geoUrl = Uri.parse(
        'geo:0,0?q=$lat,$lng(${Uri.encodeComponent(namaToko)})');

    final googleMapsUrl = Uri.parse(
        'https://www.google.com/maps/search/?api=1&query=$lat,$lng');

    try {
      if (await canLaunchUrl(geoUrl)) {
        await launchUrl(geoUrl, mode: LaunchMode.externalApplication);
        return;
      }
    } catch (_) {
      // lanjut ke fallback di bawah
    }

    if (await canLaunchUrl(googleMapsUrl)) {
      await launchUrl(googleMapsUrl, mode: LaunchMode.externalApplication);
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Tidak dapat membuka Google Maps')),
        );
      }
    }
  }

  IconData _getIconForLabel(String label) {
    switch (label.toLowerCase()) {
      case 'rumah':
        return Icons.home_rounded;
      case 'kantor':
        return Icons.business_rounded;
      default:
        return Icons.location_on_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem (bilah bawah Android) sekarang menyesuaikan
    // warna background halaman ini (pageBackground), bukan abu-abu
    // default OS — konsisten dengan pola di halaman-halaman lain.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: pageBackground,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: pageBackground,
        appBar: AppBar(
          elevation: 0,
          backgroundColor: primaryGreen,
          leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => Navigator.of(context).pop(),
          ),
          title: Text(
            'Metode Pembelian',
            style: TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              fontSize: ResponsiveHelper.sp(context, 18),
            ),
          ),
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            // Cap lebar konten di tablet/layar besar, konsisten dengan
            // halaman lain.
            constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
            child: Column(
              children: [
                // Toggle Delivery / Pickup
                Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 4.3),
                    vertical: ResponsiveHelper.hp(context, 1.5),
                  ),
                  child: Container(
                    height: ResponsiveHelper.hp(context, 5.5).clamp(40.0, 50.0),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF0F0F0),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      children: [
                        _toggleTab('Delivery', true),
                        _toggleTab('Pickup', false),
                      ],
                    ),
                  ),
                ),
                Expanded(
                  child: _isDelivery ? _buildDeliveryContent() : _buildPickupContent(),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _toggleTab(String label, bool isDelivery) {
    final isActive = _isDelivery == isDelivery;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _isDelivery = isDelivery),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          margin: const EdgeInsets.all(4),
          decoration: BoxDecoration(
            color: isActive ? Colors.white : Colors.transparent,
            borderRadius: BorderRadius.circular(9),
            boxShadow: isActive
                ? [BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 6, offset: const Offset(0, 2))]
                : [],
          ),
          child: Center(
            child: Text(
              label,
              style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13.5),
                fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
                color: isActive ? primaryGreen : Colors.grey.shade500,
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildDeliveryContent() {
    return Consumer<AlamatProvider>(
      builder: (context, provider, _) {
        if (provider.isLoading) {
          return const Center(
            child: CircularProgressIndicator(color: primaryGreen),
          );
        }

        if (provider.daftarAlamat.isEmpty) {
          return LayoutBuilder(
            builder: (context, constraints) {
              return SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                child: ConstrainedBox(
                  constraints: BoxConstraints(minHeight: constraints.maxHeight),
                  child: Center(
                    child: Padding(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.location_off_outlined, size: ResponsiveHelper.wp(context, 21.3), color: Colors.grey.shade300),
                          SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                          Text(
                            'Belum ada alamat terdaftar',
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 15), fontWeight: FontWeight.w700, color: labelColor),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          Text(
                            'Ayo daftarkan alamat pengiriman Anda. Belanjaanmu bisa dikirim ke alamat rumah, kantor atau sekolah',
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12.5), color: Colors.grey.shade500, height: 1.5),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
                          SizedBox(
                            width: double.infinity,
                            height: ResponsiveHelper.hp(context, 5.7).clamp(42.0, 54.0),
                            child: ElevatedButton(
                              onPressed: () {
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(builder: (_) => const TambahEditAlamatPage()),
                                ).then((_) {
                                  Provider.of<AlamatProvider>(context, listen: false).fetchAlamat();
                                });
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: primaryGreen,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                elevation: 0,
                              ),
                              child: Text('Tambah Alamat',
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w700, color: Colors.white)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              );
            },
          );
        }

        return RefreshIndicator(
          color: primaryGreen,
          onRefresh: () => Provider.of<AlamatProvider>(context, listen: false).fetchAlamat(),
          child: ListView.builder(
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 0.5),
              ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 2.0) + ResponsiveHelper.bottomSafeAreaPadding(context),
            ),
            itemCount: provider.daftarAlamat.length,
            itemBuilder: (context, index) {
              final alamat = provider.daftarAlamat[index];
              return _buildAlamatCard(alamat);
            },
          ),
        );
      },
    );
  }

  Widget _buildAlamatCard(AlamatModel alamat) {
    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200, width: 1),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 8, offset: const Offset(0, 2)),
        ],
      ),
      child: Column(
        children: [
          Padding(
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 1.5),
              ResponsiveHelper.wp(context, 4.3), 0,
            ),
            child: Row(
              children: [
                Container(
                  width: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 46.0),
                  height: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 46.0),
                  decoration: BoxDecoration(
                    color: lightGreenBg,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(_getIconForLabel(alamat.label), color: primaryGreen, size: ResponsiveHelper.sp(context, 22)),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(alamat.label,
                              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14), fontWeight: FontWeight.w700, color: labelColor)),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          if (alamat.isUtama)
                            Container(
                              padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 2.1), vertical: 2),
                              decoration: BoxDecoration(
                                color: primaryGreen,
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: Text('Utama',
                                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 10), fontWeight: FontWeight.w700, color: Colors.white)),
                            ),
                        ],
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.3)),
                      Text(alamat.namaPenerima,
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600)),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Divider(height: ResponsiveHelper.hp(context, 2.0), indent: ResponsiveHelper.wp(context, 4.3), endIndent: ResponsiveHelper.wp(context, 4.3)),
          Padding(
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4.3), 0,
              ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 1.5),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(Icons.phone_rounded, size: ResponsiveHelper.sp(context, 16), color: Colors.grey.shade500),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Expanded(
                      child: Text(alamat.nomorWhatsapp,
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade700)),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Icon(Icons.location_on_outlined, size: ResponsiveHelper.sp(context, 16), color: Colors.grey.shade500),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Expanded(
                      child: Text(
                          LocationHelper.removePlusCodes(alamat.alamatLengkap),
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade700, height: 1.4)),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPickupContent() {
    if (_isLoadingToko) {
      return const Center(
        child: CircularProgressIndicator(color: primaryGreen),
      );
    }

    if (_errorToko != null) {
      return LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.cloud_off_rounded, size: ResponsiveHelper.wp(context, 17), color: Colors.grey.shade300),
                      SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                      Text(_errorToko!,
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade600)),
                      SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                      TextButton(
                        onPressed: _fetchToko,
                        child: Text('Coba Lagi', style: TextStyle(color: primaryGreen, fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(context, 14))),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      );
    }

    if (_daftarToko.isEmpty) {
      return LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Center(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4)),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.store_mall_directory_outlined, size: ResponsiveHelper.wp(context, 21.3), color: Colors.grey.shade300),
                      SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                      Text(
                        'Belum ada toko untuk pickup',
                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 15), fontWeight: FontWeight.w700, color: labelColor),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      );
    }

    return RefreshIndicator(
      color: primaryGreen,
      onRefresh: _fetchToko,
      child: ListView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 0.5),
          ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 2.0) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        children: [
          Container(
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
            margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
            decoration: BoxDecoration(
              color: lightGreenBg,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                Icon(Icons.info_outline_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                Expanded(
                  child: Text(
                    'Pesananmu bisa diambil langsung di lokasi toko berikut',
                    style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12.5), color: Colors.grey.shade800, height: 1.4),
                  ),
                ),
              ],
            ),
          ),
          ..._daftarToko.map((toko) => _buildTokoCard(toko)).toList(),
        ],
      ),
    );
  }

  Widget _buildTokoCard(TokoModel toko) {
    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade200, width: 1),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, 3)),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => _bukaGoogleMaps(toko.latitude, toko.longitude, toko.nama),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Map preview (custom illustration, stabil tanpa internet)
            Stack(
              children: [
                SizedBox(
                  width: double.infinity,
                  // Tinggi preview proporsional ke tinggi layar (bukan
                  // fixed 150px) supaya tetap seimbang di tablet.
                  height: ResponsiveHelper.hp(context, 18.5).clamp(120.0, 200.0),
                  child: CustomPaint(
                    painter: _MapPreviewPainter(),
                    child: Center(
                      child: Icon(
                        Icons.location_on_rounded,
                        color: const Color(0xFFE53935),
                        size: ResponsiveHelper.sp(context, 44),
                        shadows: const [
                          Shadow(color: Colors.black26, blurRadius: 4, offset: Offset(0, 2)),
                        ],
                      ),
                    ),
                  ),
                ),
                Positioned(
                  bottom: 10,
                  right: 10,
                  child: Container(
                    padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 2.7), vertical: ResponsiveHelper.hp(context, 0.7)),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
                      boxShadow: [
                        BoxShadow(color: Colors.black.withOpacity(0.15), blurRadius: 6),
                      ],
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.directions_rounded, size: ResponsiveHelper.sp(context, 14), color: primaryGreen),
                        SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                        Text('Buka di Maps',
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w700, color: primaryGreen)),
                      ],
                    ),
                  ),
                ),
              ],
            ),
            Padding(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 40.0),
                        height: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 40.0),
                        decoration: BoxDecoration(
                          color: lightGreenBg,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(Icons.store_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 20)),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                      Expanded(
                        child: Text(toko.nama,
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 14.5), fontWeight: FontWeight.w700, color: labelColor)),
                      ),
                    ],
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: const EdgeInsets.only(top: 2),
                        child: Icon(Icons.location_on_outlined, size: ResponsiveHelper.sp(context, 15), color: Colors.grey.shade500),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                      Expanded(
                        child: Text(toko.alamat,
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade700, height: 1.4)),
                      ),
                    ],
                  ),
                  if (toko.jamBuka != null && toko.jamTutup != null) ...[
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Row(
                      children: [
                        Icon(Icons.access_time_rounded, size: ResponsiveHelper.sp(context, 15), color: Colors.grey.shade500),
                        SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                        Text('${toko.jamBuka} - ${toko.jamTutup} WIB',
                            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade700)),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _MapPreviewPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    // Background
    final bgPaint = Paint()..color = const Color(0xFFE3EEDD);
    canvas.drawRect(Rect.fromLTWH(0, 0, size.width, size.height), bgPaint);

    // Grid jalan horizontal
    final roadPaint = Paint()
      ..color = Colors.white
      ..strokeWidth = 6;
    canvas.drawLine(Offset(0, size.height * 0.35), Offset(size.width, size.height * 0.3), roadPaint);
    canvas.drawLine(Offset(0, size.height * 0.75), Offset(size.width, size.height * 0.8), roadPaint);

    // Grid jalan vertikal
    canvas.drawLine(Offset(size.width * 0.25, 0), Offset(size.width * 0.2, size.height), roadPaint);
    canvas.drawLine(Offset(size.width * 0.7, 0), Offset(size.width * 0.75, size.height), roadPaint);

    // Blok-blok bangunan
    final buildingPaint = Paint()..color = const Color(0xFFCFE0C5);
    canvas.drawRRect(
      RRect.fromRectAndRadius(Rect.fromLTWH(size.width * 0.05, size.height * 0.05, 40, 30), const Radius.circular(3)),
      buildingPaint,
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(Rect.fromLTWH(size.width * 0.78, size.height * 0.1, 35, 25), const Radius.circular(3)),
      buildingPaint,
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(Rect.fromLTWH(size.width * 0.08, size.height * 0.55, 45, 35), const Radius.circular(3)),
      buildingPaint,
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(Rect.fromLTWH(size.width * 0.8, size.height * 0.6, 38, 30), const Radius.circular(3)),
      buildingPaint,
    );

    // Area hijau kecil
    final greenPaint = Paint()..color = const Color(0xFFB8D6A8);
    canvas.drawCircle(Offset(size.width * 0.85, size.height * 0.85), 14, greenPaint);
    canvas.drawCircle(Offset(size.width * 0.12, size.height * 0.85), 10, greenPaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}