import 'package:flutter/material.dart';

class KotakMasukScreen extends StatelessWidget {
  const KotakMasukScreen({Key? key}) : super(key: key);

  static const Color primaryGreen = Color(0xFF2A8A26);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.of(context).pop(),
        ),
        title: const Text(
          'Kotak Masuk',
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: 18,
          ),
        ),
        centerTitle: true,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(
            height: 1,
            color: Colors.grey.shade100,
          ),
        ),
      ),
      body: Column(
        children: [
          // ── Search bar pesan
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: Container(
              height: 44,
              decoration: BoxDecoration(
                color: const Color(0xFFF5F5F5),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                children: [
                  const SizedBox(width: 12),
                  Icon(Icons.search_rounded,
                      color: Colors.grey.shade400, size: 20),
                  const SizedBox(width: 8),
                  Text(
                    'Cari pesan',
                    style: TextStyle(
                      fontSize: 13.5,
                      color: Colors.grey.shade400,
                    ),
                  ),
                ],
              ),
            ),
          ),

          // ── Empty state
          Expanded(
            child: Center(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 32),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    // Ilustrasi chat kosong
                    SizedBox(
                      height: 180,
                      child: Stack(
                        alignment: Alignment.center,
                        children: [
                          // Bubble kiri atas
                          Positioned(
                            left: 10,
                            top: 10,
                            child: _chatBubble('0'),
                          ),
                          // Bubble kanan atas
                          Positioned(
                            right: 10,
                            top: 10,
                            child: _chatBubble('0'),
                          ),
                          // Bubble kiri bawah
                          Positioned(
                            left: 30,
                            bottom: 20,
                            child: _chatBubble('0'),
                          ),
                          // Ponsel tengah
                          Container(
                            width: 70,
                            height: 120,
                            decoration: BoxDecoration(
                              color: const Color(0xFF1565C0),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: const Icon(
                              Icons.card_giftcard_rounded,
                              color: Colors.amber,
                              size: 36,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                    const Text(
                      'Belum ada pesan masuk',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF1E1E1E),
                      ),
                    ),
                    const SizedBox(height: 10),
                    RichText(
                      textAlign: TextAlign.center,
                      text: TextSpan(
                        style: TextStyle(
                          fontSize: 12.5,
                          color: Colors.grey.shade500,
                          height: 1.6,
                        ),
                        children: const [
                          TextSpan(
                              text:
                                  'Kamu bisa tanya ke petugas kami perihal produk, pengiriman dan lainnya di menu '),
                          TextSpan(
                            text: 'Pesanan → Detail Pesanan',
                            style: TextStyle(
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF1E1E1E),
                            ),
                          ),
                        ],
                      ),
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

  Widget _chatBubble(String count) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: const Color(0xFF1565C0),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.mail_rounded, color: Colors.white, size: 14),
          const SizedBox(width: 4),
          Text(
            count,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}