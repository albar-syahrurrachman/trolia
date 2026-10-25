import 'package:flutter/material.dart';
import 'dart:math' as math;

class TermsConditionsScreen extends StatefulWidget {
  const TermsConditionsScreen({Key? key}) : super(key: key);

  @override
  State<TermsConditionsScreen> createState() => _TermsConditionsScreenState();
}

class _TermsConditionsScreenState extends State<TermsConditionsScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);

  int _expandedIndex = -1;

  final List<Map<String, dynamic>> _sections = [
    {
      'number': '1',
      'icon': Icons.how_to_reg_outlined,
      'title': 'Pendaftaran Akun',
      'short': 'Pengguna wajib mengisi data diri secara benar dan bertanggung jawab penuh atas keamanan akunnya.',
      'content': 'Pengguna wajib mengisi data diri secara benar, lengkap, dan terkini saat melakukan pendaftaran. Pengguna bertanggung jawab penuh atas kerahasiaan akun, termasuk email dan kata sandi, serta segala aktivitas yang terjadi melalui akun tersebut.',
    },
    {
      'number': '2',
      'icon': Icons.shopping_bag_outlined,
      'title': 'Pemesanan & Pembayaran',
      'short': 'Setiap pesanan yang dibuat melalui aplikasi mengikat secara transaksi dan wajib dibayar sesuai metode yang dipilih.',
      'content': 'Setiap pesanan yang dibuat melalui aplikasi dianggap sah dan mengikat. Pengguna wajib melakukan pembayaran sesuai metode dan nominal yang tercantum. Trolia berhak membatalkan pesanan apabila pembayaran tidak diselesaikan dalam batas waktu yang ditentukan.',
    },
    {
      'number': '3',
      'icon': Icons.local_shipping_outlined,
      'title': 'Pengiriman Barang',
      'short': 'Estimasi waktu pengiriman dapat berubah sesuai kondisi lapangan, cuaca, atau lokasi tujuan.',
      'content': 'Estimasi waktu pengiriman yang ditampilkan bersifat perkiraan dan dapat berubah sesuai kondisi lapangan, cuaca, lalu lintas, atau lokasi tujuan. Pengguna wajib memastikan alamat pengiriman yang dicantumkan benar dan dapat diakses oleh mitra kurir.',
    },
    {
      'number': '4',
      'icon': Icons.assignment_return_outlined,
      'title': 'Pembatalan & Pengembalian Dana',
      'short': 'Pembatalan pesanan dan pengembalian dana dilakukan sesuai kebijakan dan ketentuan yang berlaku di aplikasi.',
      'content': 'Pembatalan pesanan hanya dapat dilakukan sebelum pesanan diproses oleh mitra. Pengembalian dana akan diproses sesuai dengan metode pembayaran yang digunakan dan dapat memerlukan waktu beberapa hari kerja tergantung kebijakan penyedia layanan pembayaran.',
    },
    {
      'number': '5',
      'icon': Icons.storefront_outlined,
      'title': 'Tanggung Jawab Mitra',
      'short': 'Mitra bertanggung jawab atas kualitas, kebenaran informasi produk, dan ketepatan layanan yang diberikan.',
      'content': 'Mitra yang terdaftar di Trolia bertanggung jawab atas kualitas produk, kebenaran informasi yang ditampilkan, serta ketepatan dan profesionalisme dalam memberikan layanan kepada pengguna. Trolia berhak menangguhkan atau menghentikan akun mitra yang melanggar ketentuan ini.',
    },
    {
      'number': '6',
      'icon': Icons.gavel_outlined,
      'title': 'Larangan Penggunaan',
      'short': 'Pengguna dilarang menyalahgunakan aplikasi untuk tindakan curang, ilegal, atau merugikan pihak lain.',
      'content': 'Pengguna dilarang menggunakan aplikasi untuk tujuan penipuan, manipulasi transaksi, penyebaran informasi palsu, atau aktivitas ilegal lainnya. Pelanggaran terhadap ketentuan ini dapat berakibat pada pemblokiran akun secara permanen tanpa pemberitahuan sebelumnya.',
    },
    {
      'number': '7',
      'icon': Icons.edit_note_outlined,
      'title': 'Perubahan Ketentuan',
      'short': 'Syarat & Ketentuan ini dapat diperbarui sewaktu-waktu dan akan diinformasikan melalui aplikasi.',
      'content': 'Trolia berhak mengubah, menambah, atau memperbarui Syarat & Ketentuan ini sewaktu-waktu sesuai kebutuhan operasional dan regulasi yang berlaku. Perubahan akan diinformasikan melalui aplikasi, dan dengan tetap menggunakan layanan Trolia, pengguna dianggap menyetujui ketentuan terbaru.',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final topPadding  = MediaQuery.of(context).padding.top;
    // Tinggi header hijau (termasuk curve)
    const headerVisibleHeight = 110.0;
    // Seberapa jauh content overlap ke dalam header (harus >= tinggi curve)
    const overlapAmount = 40.0;

    return Scaffold(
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
              clipper: _CurvedTopClipper(),
              child: Container(
                color: Colors.white,
                child: SingleChildScrollView(
                  physics: const BouncingScrollPhysics(),
                  // Padding top = overlapAmount (tinggi curve) + extra space
                  padding: const EdgeInsets.fromLTRB(16, 50, 16, 24),
                  child: Column(
                    children: [
                      _buildHeroCard(),
                      const SizedBox(height: 14),
                      ...List.generate(_sections.length, (i) => Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: _buildAccordionCard(i),
                      )),
                      const SizedBox(height: 28),
                      Text(
                        '© ${DateTime.now().year} Trolia. All Rights Reserved.',
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.grey.shade400,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      const SizedBox(height: 8),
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
            top: topPadding + 12,
            left: 16,
            child: GestureDetector(
              onTap: () => Navigator.pop(context),
              child: Container(
                width: 44, height: 44,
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
                child: const Icon(Icons.arrow_back, color: primaryGreen, size: 22),
              ),
            ),
          ),

          // ══════════════════════════════════════
          // LAYER 4 — Title (di atas semua)
          // ══════════════════════════════════════
          Positioned(
            top: topPadding + 16,
            left: 0, right: 0,
            child: Center(
              child: Text(
                'Syarat & Ketentuan',
                style: TextStyle(
                  fontSize: 20,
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
        ],
      ),
    );
  }

  // ── Hero card
  Widget _buildHeroCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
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
            width: 56, height: 56,
            decoration: BoxDecoration(
              color: primaryGreen,
              borderRadius: BorderRadius.circular(16),
            ),
            child: const Icon(Icons.description_outlined, color: Colors.white, size: 30),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Ketentuan Penggunaan Layanan Trolia',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: Colors.black87,
                    height: 1.35,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Dengan menggunakan aplikasi Trolia, Anda dianggap telah membaca, memahami, dan menyetujui seluruh syarat dan ketentuan berikut.',
                  style: TextStyle(
                    fontSize: 13,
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
  Widget _buildAccordionCard(int index) {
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
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Icon dengan number badge overlay
              SizedBox(
                width: 52, height: 52,
                child: Stack(
                  children: [
                    Container(
                      width: 52, height: 52,
                      decoration: BoxDecoration(
                        color: const Color(0xFFE8F5E8),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Icon(iconData, color: primaryGreen, size: 26),
                    ),
                    Positioned(
                      top: -2, left: -2,
                      child: Container(
                        width: 20, height: 20,
                        decoration: BoxDecoration(
                          color: primaryGreen,
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 1.5),
                        ),
                        child: Center(
                          child: Text(
                            section['number'],
                            style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 10,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: 4),
                    Text(
                      section['title'],
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: Colors.black87,
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      isExpanded ? section['content'] : section['short'],
                      style: TextStyle(
                        fontSize: 12.5,
                        color: Colors.grey.shade600,
                        height: 1.6,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 6),
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: AnimatedRotation(
                  duration: const Duration(milliseconds: 250),
                  turns: isExpanded ? 0.5 : 0,
                  child: Icon(
                    Icons.keyboard_arrow_down_rounded,
                    color: primaryGreen,
                    size: 22,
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
class _CurvedTopClipper extends CustomClipper<Path> {
  @override
  Path getClip(Size size) {
    final path = Path();
    const curveHeight = 40.0;
    path.moveTo(0, curveHeight);
    path.quadraticBezierTo(size.width / 2, 0, size.width, curveHeight);
    path.lineTo(size.width, size.height);
    path.lineTo(0, size.height);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(CustomClipper<Path> oldClipper) => false;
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