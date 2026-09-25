import 'package:flutter/material.dart';
import 'akun_kurir_screen.dart';
import 'beranda_kurir_screen.dart';
import 'pesanan_kurir_screen.dart';
import 'riwayat_kurir_screen.dart';

class KurirHomeScreen extends StatefulWidget {
  const KurirHomeScreen({Key? key}) : super(key: key);

  static final ValueNotifier<int> bottomNavIndex = ValueNotifier<int>(0);

  @override
  State<KurirHomeScreen> createState() => _KurirHomeScreenState();
}

class _KurirHomeScreenState extends State<KurirHomeScreen> {
  static const Color primaryGreen = Color(0xFF2A8A26);

  int _selectedIndex = 0;
  late final VoidCallback _bottomNavListener;

  @override
  void initState() {
    super.initState();
    _bottomNavListener = () {
      if (!mounted) return;
      setState(() {
        _selectedIndex = KurirHomeScreen.bottomNavIndex.value;
      });
    };
    KurirHomeScreen.bottomNavIndex.addListener(_bottomNavListener);
  }

  @override
  void dispose() {
    KurirHomeScreen.bottomNavIndex.removeListener(_bottomNavListener);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey[100],
      body: Container(
        color: Colors.grey[100],
        child: _buildBody(),
      ),
      bottomNavigationBar: _buildBottomNav(),
    );
  }

  Widget _buildBody() {
    switch (_selectedIndex) {
      case 0:
        return const BerandaKurirScreen();
      case 1:
        return const PesananKurirScreen();
      case 2:
        return const RiwayatKurirScreen();
      case 3:
        return const AkunKurirScreen();
      default:
        return const BerandaKurirScreen();
    }
  }

  Widget _buildBottomNav() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.07),
            blurRadius: 12,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        bottom: true,
        child: SizedBox(
          height: 60,
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              _navItem(0, Icons.home_outlined, Icons.home_rounded, 'Beranda'),
              _navItem(1, Icons.local_shipping_outlined, Icons.local_shipping_rounded, 'Pesanan'),
              _navItem(2, Icons.history_rounded, Icons.history_rounded, 'Riwayat'),
              _navItem(3, Icons.person_outline_rounded, Icons.person_rounded, 'Akun'),
            ],
          ),
        ),
      ),
    );
  }

  Widget _navItem(int index, IconData iconOutline, IconData iconFilled, String label) {
    final isActive = _selectedIndex == index;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _selectedIndex = index),
        behavior: HitTestBehavior.opaque,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              isActive ? iconFilled : iconOutline,
              color: isActive ? primaryGreen : Colors.grey.shade400,
              size: 22,
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
                color: isActive ? primaryGreen : Colors.grey.shade400,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
