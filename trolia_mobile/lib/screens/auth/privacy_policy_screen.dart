import 'package:flutter/material.dart';
import 'package:flutter/services.dart'; // FIX: dibutuhkan untuk SystemUiOverlayStyle
import 'dart:math' as math;
import '../../helpers/responsive_helper.dart';

class PrivacyPolicyScreen extends StatefulWidget {
  const PrivacyPolicyScreen({Key? key}) : super(key: key);

  @override
  State<PrivacyPolicyScreen> createState() => _PrivacyPolicyScreenState();
}

class _PrivacyPolicyScreenState extends State<PrivacyPolicyScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);

  int _expandedIndex = -1;

  @override
  void initState() {
    super.initState();
    // FIX: konsisten dengan splash & login — pastikan mode edge-to-edge
    // aktif supaya warna status bar / nav bar sistem bisa dikontrol penuh.
    SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);
  }

  final List<Map<String, dynamic>> _sections = [
    {
      'number': '1',
      'icon': Icons.manage_accounts_outlined,
      'title': 'Pengumpulan Informasi',
      'short': 'Kami mengumpulkan data yang diperlukan untuk keperluan identifikasi, keamanan, dan pelayanan.',
      'content': 'Kami mengumpulkan data yang diperlukan untuk keperluan identifikasi, keamanan, dan pelayanan, seperti nama, alamat email, nomor telepon, alamat pengiriman, dan data transaksi belanja Anda.',
    },
    {
      'number': '2',
      'icon': Icons.storage_outlined,
      'title': 'Penggunaan Data',
      'short': 'Data Anda digunakan hanya untuk keperluan internal aplikasi, termasuk verifikasi akun dan layanan terkait.',
      'content': 'Data Anda digunakan hanya untuk keperluan internal aplikasi, termasuk verifikasi akun, pemrosesan pesanan, pengiriman produk, peningkatan kualitas layanan, serta notifikasi terkait transaksi dan promo.',
    },
    {
      'number': '3',
      'icon': Icons.lock_outline,
      'title': 'Keamanan Data',
      'short': 'Kami menjaga keamanan data Anda menggunakan teknologi enkripsi dan kebijakan akses terbatas.',
      'content': 'Kami menjaga keamanan data Anda menggunakan teknologi enkripsi dan kebijakan akses terbatas. Hanya pihak yang berwenang yang dapat mengakses data pengguna.',
    },
    {
      'number': '4',
      'icon': Icons.group_outlined,
      'title': 'Berbagi Data kepada Pihak Ketiga',
      'short': 'Kami tidak menjual atau menyewakan data pribadi Anda kepada pihak ketiga, kecuali untuk keperluan operasional dengan mitra terpercaya.',
      'content': 'Kami tidak menjual atau menyewakan data pribadi Anda kepada pihak ketiga. Data hanya dapat dibagikan kepada mitra pengiriman atau penyedia layanan yang bekerja sama langsung dengan Trolia untuk keperluan operasional.',
    },
    {
      'number': '5',
      'icon': Icons.verified_user_outlined,
      'title': 'Hak Pengguna',
      'short': 'Anda berhak untuk mengakses, memperbarui, atau menghapus data pribadi Anda melalui fitur Customer Service yang tersedia di aplikasi.',
      'content': 'Anda berhak untuk mengakses, memperbarui, atau menghapus data pribadi Anda kapan saja dengan menghubungi tim dukungan kami melalui fitur Customer Service yang tersedia di aplikasi.',
    },
    {
      'number': '6',
      'icon': Icons.edit_note_outlined,
      'title': 'Perubahan Kebijakan',
      'short': 'Kebijakan ini dapat diperbarui sewaktu-waktu. Kami akan memberikan notifikasi atas perubahan penting melalui aplikasi.',
      'content': 'Kebijakan ini dapat diperbarui sewaktu-waktu sesuai dengan kebutuhan dan regulasi yang berlaku. Perubahan akan diumumkan melalui aplikasi ini. Kami merekomendasikan Anda untuk meninjau kebijakan ini secara berkala guna memahami perubahan terbaru.',
    },
  ];

  @override
  Widget build(BuildContext context) {
    // FIX: pakai helper yang sudah konsisten dipakai di screen lain
    final topPadding = ResponsiveHelper.topSafeAreaPadding(context);
    // FIX: tinggi header & overlap sekarang responsif (persentase tinggi layar)
    final double headerVisibleHeight = ResponsiveHelper.hp(context, 13.5);
    // FIX: overlapAmount dan curveHeight clipper sekarang berasal dari SATU
    // nilai yang sama, supaya lengkungan selalu presisi walau di device
    // manapun (sebelumnya dua konstanta terpisah, rawan tidak sinkron).
    final double overlapAmount = ResponsiveHelper.hp(context, 4.9);

    // FIX: kontrol warna status bar (atas, hijau -> ikon terang) dan
    // navigation bar sistem (bawah, konten putih -> ikon gelap).
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Colors.white,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: Colors.white,
        body: Stack(
          children: [
            // ══════════════════════════════════════
            // LAYER 1 — Header hijau full di belakang
            // ══════════════════════════════════════
            Positioned(
              top: 0, left: 0, right: 0,
              height: topPadding + headerVisibleHeight,
              child: Container(
                decoration: const BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      Color(0xFF1A6B17),
                      Color(0xFF2A8A26),
                      Color(0xFF3DAA35),
                    ],
                    stops: [0.0, 0.5, 1.0],
                  ),
                ),
                child: CustomPaint(painter: _StreakPainter()),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 2 — Scrollable content dengan
            //           background putih melengkung
            //           overlap ke dalam header
            // ══════════════════════════════════════
            Positioned(
              top: topPadding + headerVisibleHeight - overlapAmount,
              left: 0, right: 0, bottom: 0,
              child: ClipPath(
                // FIX: curveHeight clipper sekarang menerima nilai yang
                // sama persis dengan overlapAmount di atas.
                clipper: _CurvedTopClipper(curveHeight: overlapAmount),
                child: Container(
                  color: Colors.white,
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    // FIX: padding top mengikuti overlapAmount + sedikit
                    // ekstra ruang; padding bottom tambah safe area nav bar
                    // sistem supaya item terakhir tidak mepet ke tepi.
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 4.3),
                      overlapAmount + ResponsiveHelper.hp(context, 1.2),
                      ResponsiveHelper.wp(context, 4.3),
                      ResponsiveHelper.hp(context, 3.0) +
                          ResponsiveHelper.bottomSafeAreaPadding(context),
                    ),
                    child: Column(
                      children: [
                        _buildHeroCard(context),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.7)),
                        ...List.generate(_sections.length, (i) => Padding(
                          padding: EdgeInsets.only(
                              bottom: ResponsiveHelper.hp(context, 1.2)),
                          child: _buildAccordionCard(context, i),
                        )),
                        SizedBox(height: ResponsiveHelper.hp(context, 3.4)),
                        Text(
                          '© 2026 Trolia. Hak Cipta Dilindungi.',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade400,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      ],
                    ),
                  ),
                ),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 3 — Back button (di atas semua)
            // ══════════════════════════════════════
            Positioned(
              top: topPadding + ResponsiveHelper.hp(context, 1.5),
              left: ResponsiveHelper.wp(context, 4.3),
              child: GestureDetector(
                onTap: () => Navigator.pop(context),
                child: Container(
                  width: ResponsiveHelper.wp(context, 11.7),
                  height: ResponsiveHelper.wp(context, 11.7),
                  decoration: BoxDecoration(
                    color: Colors.white.withOpacity(0.9),
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.1),
                        blurRadius: 6,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Icon(Icons.arrow_back, color: primaryGreen,
                      size: ResponsiveHelper.sp(context, 22)),
                ),
              ),
            ),

            // ══════════════════════════════════════
            // LAYER 4 — Title (di atas semua)
            // FIX: tambah padding horizontal supaya teks tidak
            // overlap dengan tombol back di layar sempit / font besar.
            // ══════════════════════════════════════
            Positioned(
              top: topPadding + ResponsiveHelper.hp(context, 2.0),
              left: 0, right: 0,
              child: Padding(
                padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 16)),
                child: Center(
                  child: Text(
                    'Kebijakan Privasi',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 20),
                      fontWeight: FontWeight.w900,
                      color: Colors.white,
                      shadows: [
                        Shadow(
                          color: Colors.black.withOpacity(0.2),
                          blurRadius: 4,
                          offset: const Offset(0, 2),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ── Hero card
  Widget _buildHeroCard(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.07),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 14.9),
            height: ResponsiveHelper.wp(context, 14.9),
            decoration: BoxDecoration(
              color: primaryGreen,
              borderRadius: BorderRadius.circular(16),
            ),
            child: Icon(Icons.security, color: Colors.white,
                size: ResponsiveHelper.sp(context, 30)),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Privasi Anda adalah Prioritas Kami',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 15),
                    fontWeight: FontWeight.w800,
                    color: Colors.black87,
                    height: 1.35,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.7)),
                Text(
                  'Kami berkomitmen untuk melindungi data pribadi Anda dan memastikan transparansi dalam setiap proses pengelolaan data.',
                  style: TextStyle(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    color: Colors.grey.shade600,
                    height: 1.55,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ── Accordion card
  Widget _buildAccordionCard(BuildContext context, int index) {
    final section    = _sections[index];
    final isExpanded = _expandedIndex == index;
    final iconData   = section['icon'] as IconData;

    return GestureDetector(
      onTap: () => setState(() {
        _expandedIndex = isExpanded ? -1 : index;
      }),
      child: Container(
        width: double.infinity,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.06),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Padding(
          padding: EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 3.7),
            vertical: ResponsiveHelper.hp(context, 1.7),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Icon dengan number badge overlay
              SizedBox(
                width: ResponsiveHelper.wp(context, 13.9),
                height: ResponsiveHelper.wp(context, 13.9),
                child: Stack(
                  children: [
                    Container(
                      width: ResponsiveHelper.wp(context, 13.9),
                      height: ResponsiveHelper.wp(context, 13.9),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE8F5E8),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Icon(iconData, color: primaryGreen,
                          size: ResponsiveHelper.sp(context, 26)),
                    ),
                    Positioned(
                      top: -2, left: -2,
                      child: Container(
                        width: ResponsiveHelper.wp(context, 5.3),
                        height: ResponsiveHelper.wp(context, 5.3),
                        decoration: BoxDecoration(
                          color: primaryGreen,
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 1.5),
                        ),
                        child: Center(
                          child: Text(
                            section['number'],
                            style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: ResponsiveHelper.sp(context, 10),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                    Text(
                      section['title'],
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 14.5),
                        fontWeight: FontWeight.w700,
                        color: Colors.black87,
                        height: 1.3,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
                    Text(
                      isExpanded ? section['content'] : section['short'],
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12.5),
                        color: Colors.grey.shade600,
                        height: 1.6,
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
              Padding(
                padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.7)),
                child: AnimatedRotation(
                  duration: const Duration(milliseconds: 250),
                  turns: isExpanded ? 0.5 : 0,
                  child: Icon(
                    Icons.keyboard_arrow_down_rounded,
                    color: primaryGreen,
                    size: ResponsiveHelper.sp(context, 22),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ── Curved top clipper — lengkungan di bagian atas content
// FIX: curveHeight sekarang parameter (bukan konstanta hardcoded),
// jadi selalu sinkron dengan overlapAmount yang dipakai di build().
class _CurvedTopClipper extends CustomClipper<Path> {
  final double curveHeight;
  const _CurvedTopClipper({required this.curveHeight});

  @override
  Path getClip(Size size) {
    final path = Path();
    path.moveTo(0, curveHeight);
    path.quadraticBezierTo(size.width / 2, 0, size.width, curveHeight);
    path.lineTo(size.width, size.height);
    path.lineTo(0, size.height);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(covariant _CurvedTopClipper oldClipper) =>
      oldClipper.curveHeight != curveHeight;
}

// ── Streak painter
class _StreakPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    _draw(canvas, size,
        sx: -size.width * 0.1, sy: size.height * 0.8,
        ex: size.width * 1.1,  ey: size.height * 0.2,
        w: size.width * 0.4,   op: 0.1);
    _draw(canvas, size,
        sx: size.width * 0.2,  sy: size.height * 0.95,
        ex: size.width * 1.3,  ey: size.height * 0.05,
        w: size.width * 0.18,  op: 0.07);
  }

  void _draw(Canvas canvas, Size size, {
    required double sx, required double sy,
    required double ex, required double ey,
    required double w,  required double op,
  }) {
    final angle = math.atan2(ey - sy, ex - sx);
    final pa    = angle + math.pi / 2;
    final dx    = math.cos(pa) * w / 2;
    final dy    = math.sin(pa) * w / 2;

    final path = Path()
      ..moveTo(sx + dx, sy + dy)
      ..lineTo(ex + dx, ey + dy)
      ..lineTo(ex - dx, ey - dy)
      ..lineTo(sx - dx, sy - dy)
      ..close();

    canvas.drawPath(
      path,
      Paint()
        ..shader = LinearGradient(
          colors: [
            Colors.white.withOpacity(0),
            Colors.white.withOpacity(op),
            Colors.white.withOpacity(0),
          ],
          stops: const [0.0, 0.5, 1.0],
        ).createShader(Rect.fromPoints(Offset(sx, sy), Offset(ex, ey))),
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter old) => false;
}