import 'package:flutter/material.dart';
import '../../helpers/responsive_helper.dart';
import 'cara_belanja_screen.dart';

class PilihCaraBelanjaSheet extends StatelessWidget {
  const PilihCaraBelanjaSheet({Key? key}) : super(key: key);

  static const Color primaryGreen = Color(0xFF2A8A26);

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.hp(context, 2.2),
        ResponsiveHelper.wp(context, 4.3),
        // Bottom sheet menghormati safe area bawah (gesture-nav/tombol nav)
        // supaya opsi kedua ("Kirim ke Rumah") tidak mepet ke tepi layar.
        ResponsiveHelper.bottomSafeAreaPadding(context) + ResponsiveHelper.hp(context, 2.5),
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // ── Header sheet
            Row(
              children: [
                GestureDetector(
                  onTap: () => Navigator.of(context).pop(),
                  child: Icon(Icons.close_rounded,
                      size: ResponsiveHelper.sp(context, 20), color: const Color(0xFF1E1E1E)),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                Expanded(
                  child: Text(
                    'Pilih Metode Pembelian Dulu',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w700,
                      color: const Color(0xFF1E1E1E),
                    ),
                  ),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.7)),

            // ── Info banner
            Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
              decoration: BoxDecoration(
                color: const Color(0xFFE8F4FD),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFB3D9F5), width: 1),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.info_outline_rounded,
                      color: const Color(0xFF1565C0), size: ResponsiveHelper.sp(context, 18)),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                  Expanded(
                    child: Text(
                      'Kamu tidak bisa melakukan pembelian sebelum pilih metode pembelian. Pilih metode pembelian dulu yuk!!!',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        color: Colors.grey.shade700,
                        height: 1.5,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

            // ── Opsi Ambil di Toko
            _optionCard(
              context: context,
              title: 'Ambil di Toko (Pickup)',
              benefits: const [
                'Ambil pesanan langsung di toko terdekat',
                'Tanpa biaya tambahan',
                'Tidak perlu antri jika sudah membayar melalui aplikasi',
              ],
              icon: Icons.store_rounded,
              iconBg: const Color(0xFFE8F5E9),
              iconColor: const Color(0xFF2A8A26),
              onPilih: () {
                Navigator.of(context).pop();
                Navigator.of(context).push(MaterialPageRoute(
                  builder: (_) => const CaraBelanjaScreen(initialTab: 1), // Pickup
                ));
              },
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

            // ── Opsi Kirim ke Rumah
            _optionCard(
              context: context,
              title: 'Kirim ke Rumah (Delivery)',
              benefits: const [
                'Pengiriman cepat ke alamat kamu',
                'Ongkir menyesuaikan jarak pengiriman',
                'Bebas pilih sendiri waktu pengiriman',
              ],
              icon: Icons.delivery_dining_rounded,
              iconBg: const Color(0xFFE8F5E9),
              iconColor: const Color(0xFF2A8A26),
              onPilih: () {
                Navigator.of(context).pop();
                Navigator.of(context).push(MaterialPageRoute(
                  builder: (_) => const CaraBelanjaScreen(initialTab: 0), // Delivery
                ));
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _optionCard({
    required BuildContext context,
    required String title,
    required List<String> benefits,
    required IconData icon,
    required Color iconBg,
    required Color iconColor,
    required VoidCallback onPilih,
  }) {
    final iconBoxSize = ResponsiveHelper.wp(context, 12.8).clamp(40.0, 56.0);

    return Container(
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200, width: 1),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // ── Kiri: judul + benefit
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        title,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 14),
                          fontWeight: FontWeight.w700,
                          color: const Color(0xFF1E1E1E),
                        ),
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    // Tombol Pilih
                    GestureDetector(
                      onTap: onPilih,
                      child: Container(
                        padding: EdgeInsets.symmetric(
                            horizontal: ResponsiveHelper.wp(context, 3.7), vertical: ResponsiveHelper.hp(context, 0.7)),
                        decoration: BoxDecoration(
                          border: Border.all(color: primaryGreen, width: 1.5),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(
                          'Pilih',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            fontWeight: FontWeight.w700,
                            color: primaryGreen,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                ...benefits.map(
                  (b) => Padding(
                    padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 0.6)),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(Icons.check_circle_rounded,
                            color: primaryGreen, size: ResponsiveHelper.sp(context, 15)),
                        SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                        Expanded(
                          child: Text(
                            b,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 11.5),
                              color: Colors.grey.shade600,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          // ── Kanan: icon ilustrasi
          Container(
            width: iconBoxSize,
            height: iconBoxSize,
            decoration: BoxDecoration(
              color: iconBg,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, color: iconColor, size: ResponsiveHelper.sp(context, 26)),
          ),
        ],
      ),
    );
  }
}