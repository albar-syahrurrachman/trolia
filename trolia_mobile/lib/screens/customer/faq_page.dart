import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../helpers/responsive_helper.dart';

class FaqPage extends StatefulWidget {
  const FaqPage({Key? key}) : super(key: key);

  @override
  State<FaqPage> createState() => _FaqPageState();
}

class _FaqPageState extends State<FaqPage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color lightGreenBg = Color(0xFFE8F5E9);
  static Color kBgGrey = Color(0xFFF5F5F5);

  final List<_FaqCategory> _categories = [
    _FaqCategory(
      icon: Icons.shopping_bag_outlined,
      title: 'Belanja',
      items: [
        _FaqItem(
          question: 'Bagaimana cara memesan produk?',
          answer:
              'Pilih produk yang ingin dibeli → tap "Tambah ke Keranjang" → buka Keranjang → pilih alamat pengiriman → pilih metode pembayaran → tap "Buat Pesanan".',
        ),
        _FaqItem(
          question: 'Apakah belanja di Trolia aman?',
          answer:
              'Ya, belanja di Trolia aman. Semua transaksi dilindungi dan produk hanya dikirim setelah pembayaran berhasil dikonfirmasi.',
        ),
        _FaqItem(
          question: 'Bagaimana cara mencari produk?',
          answer:
              'Gunakan fitur pencarian di halaman Beranda dengan mengetik nama produk atau kategori yang ingin dicari.',
        ),
      ],
    ),
    _FaqCategory(
      icon: Icons.receipt_long_outlined,
      title: 'Pesanan',
      items: [
        _FaqItem(
          question: 'Bagaimana cara melacak pesanan saya?',
          answer:
              'Buka tab Pesanan → pilih pesanan yang ingin dilacak → lihat status pengiriman secara real-time.',
        ),
        _FaqItem(
          question: 'Kenapa pesanan saya belum diproses?',
          answer:
              'Pesanan akan diproses setelah pembayaran berhasil dikonfirmasi. Pastikan pembayaran kamu sudah selesai dan coba refresh halaman Pesanan.',
        ),
        _FaqItem(
          question: 'Bisakah saya membatalkan pesanan?',
          answer:
              'Pembatalan pesanan hanya bisa dilakukan selama pesanan masih berstatus "Menunggu". Buka tab Pesanan → pilih pesanan → tap "Batalkan Pesanan".',
        ),
      ],
    ),
    _FaqCategory(
      icon: Icons.payment_outlined,
      title: 'Pembayaran',
      items: [
        _FaqItem(
          question: 'Metode pembayaran apa saja yang tersedia?',
          answer:
              'Trolia mendukung 2 metode pembayaran. Online: QRIS dan Transfer BRIVA. Offline: COD (bayar di tempat saat pesanan tiba).',
        ),
        _FaqItem(
          question: 'Pembayaran saya gagal, apa yang harus dilakukan?',
          answer:
              'Pastikan saldo mencukupi dan koneksi internet stabil. Jika masih gagal, coba metode pembayaran lain atau hubungi Customer Service kami.',
        ),
        _FaqItem(
          question: 'Bagaimana cara mendapatkan bukti pembayaran?',
          answer:
              'Bukti pembayaran akan dikirimkan ke email yang terdaftar. Kamu juga bisa melihatnya di tab Pesanan → pilih pesanan → detail pembayaran.',
        ),
      ],
    ),
    _FaqCategory(
      icon: Icons.person_outline_rounded,
      title: 'Akun',
      items: [
        _FaqItem(
          question: 'Bagaimana cara mengubah kata sandi?',
          answer:
              'Buka tab Akun → Pengaturan Akun → Ubah Kata Sandi → masukkan kata sandi lama dan kata sandi baru → tap Simpan.',
        ),
        _FaqItem(
          question: 'Bagaimana cara menambah alamat pengiriman?',
          answer:
              'Buka tab Akun → Pengaturan Akun → Daftar Alamat → tap tombol tambah → isi detail alamat → tap Simpan.',
        ),
        _FaqItem(
          question: 'Bagaimana cara melengkapi profil saya?',
          answer:
              'Buka tab Akun → tap nama atau foto profil kamu → lengkapi data seperti tanggal lahir, jenis kelamin, dan status pernikahan.',
        ),
      ],
    ),
  ];

  int? _expandedCategoryIndex;
  int? _expandedItemIndex;

  @override
  Widget build(BuildContext context) {
    // FIX: nav bar sistem sekarang menyesuaikan warna background halaman
    // ini (kBgGrey), bukan abu-abu default OS.
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: kBgGrey,
        systemNavigationBarIconBrightness: Brightness.dark,
        systemNavigationBarDividerColor: Colors.transparent,
      ),
      child: Scaffold(
      backgroundColor: kBgGrey,
      appBar: AppBar(
        elevation: 0,
        backgroundColor: primaryGreen,
        title: Text(
          'FAQ',
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: ResponsiveHelper.sp(context, 18),
          ),
        ),
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      // FIX: Align(topCenter) — bukan Center — supaya list kategori FAQ
      // yang belum di-expand (masih pendek) tetap nempel di atas, bukan
      // ngambang di tengah layar.
      body: Align(
        alignment: Alignment.topCenter,
        child: ConstrainedBox(
          // Cap lebar konten di tablet/layar besar, konsisten dengan
          // halaman lain.
          constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
          child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.wp(context, 4.3),
          // Safe-area bawah, otomatis menyesuaikan jenis navigasi device —
          // penting di sini karena expand semua kategori bisa bikin
          // konten jadi panjang dan mendekati tepi layar.
          ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.bottomSafeAreaPadding(context),
        ),
        child: Column(
          children: List.generate(_categories.length, (catIndex) {
            final category = _categories[catIndex];
            final isCatExpanded = _expandedCategoryIndex == catIndex;

            return Container(
              margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.05),
                    blurRadius: 8,
                    offset: Offset(0, 2),
                  ),
                ],
              ),
              child: Column(
                children: [
                  // Category Header
                  InkWell(
                    onTap: () {
                      setState(() {
                        _expandedCategoryIndex =
                            isCatExpanded ? null : catIndex;
                        _expandedItemIndex = null;
                      });
                    },
                    borderRadius: BorderRadius.circular(14),
                    child: Padding(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3), vertical: ResponsiveHelper.hp(context, 1.7)),
                      child: Row(
                        children: [
                          Container(
                            width: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
              height: ResponsiveHelper.wp(context, 9.6).clamp(30.0, 44.0),
                            decoration: BoxDecoration(
                              color: lightGreenBg,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Icon(category.icon,
                                color: primaryGreen, size: ResponsiveHelper.sp(context, 18)),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
                          Expanded(
                            child: Text(
                              category.title,
                              style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w700),
                            ),
                          ),
                          Icon(
                            isCatExpanded
                                ? Icons.keyboard_arrow_up_rounded
                                : Icons.keyboard_arrow_down_rounded,
                            color: Colors.grey.shade400,
                            size: ResponsiveHelper.sp(context, 22),
                          ),
                        ],
                      ),
                    ),
                  ),

                  // FAQ Items
                  if (isCatExpanded)
                    Column(
                      children: List.generate(category.items.length, (itemIndex) {
                        final item = category.items[itemIndex];
                        final isItemExpanded =
                            _expandedItemIndex == itemIndex;
                        final isLast = itemIndex == category.items.length - 1;

                        return Column(
                          children: [
                            Divider(
                                height: 1,
                                indent: 16,
                                endIndent: 16,
                                color: Colors.grey.shade100),
                            InkWell(
                              onTap: () {
                                setState(() {
                                  _expandedItemIndex =
                                      isItemExpanded ? null : itemIndex;
                                });
                              },
                              borderRadius: BorderRadius.vertical(
                                bottom: isLast
                                    ? Radius.circular(14)
                                    : Radius.zero,
                              ),
                              child: Padding(
                                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3), vertical: ResponsiveHelper.hp(context, 1.7)),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Text(
                                            item.question,
                                            style: TextStyle(
                                                fontSize: ResponsiveHelper.sp(context, 13),
                                                fontWeight: FontWeight.w600),
                                          ),
                                        ),
                                        Icon(
                                          isItemExpanded
                                              ? Icons.keyboard_arrow_up_rounded
                                              : Icons.keyboard_arrow_down_rounded,
                                          color: Colors.grey.shade400,
                                          size: ResponsiveHelper.sp(context, 20),
                                        ),
                                      ],
                                    ),
                                    if (isItemExpanded) ...[
                                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                                      Text(
                                        item.answer,
                                        style: TextStyle(
                                          fontSize: ResponsiveHelper.sp(context, 12),
                                          color: Colors.grey.shade600,
                                          height: 1.5,
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ),
                          ],
                        );
                      }),
                    ),
                ],
              ),
            );
          }),
        ),
      ),
          ),
        ),
      ),
    );
  }
}

class _FaqCategory {
  final IconData icon;
  final String title;
  final List<_FaqItem> items;

  _FaqCategory({
    required this.icon,
    required this.title,
    required this.items,
  });
}

class _FaqItem {
  final String question;
  final String answer;

  _FaqItem({required this.question, required this.answer});
}