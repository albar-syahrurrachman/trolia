import 'package:flutter/material.dart';
import '../customer/ganti_kata_sandi_page.dart';

class PengaturanAkunKurirPage extends StatelessWidget {
  const PengaturanAkunKurirPage({Key? key}) : super(key: key);

  static const Color primaryGreen = Color(0xFF2A8A26);
  static const Color lightGreenBg = Color(0xFFE8F5E9);
  static const Color kBgGrey = Color(0xFFF5F5F5);

  @override
  Widget build(BuildContext context) {
    final items = [
      _SettingItem(
        icon: Icons.lock_outline_rounded,
        label: 'Ubah Kata Sandi',
        subtitle: 'Perbarui kata sandi akun kamu secara berkala',
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const GantiKataSandiPage()),
          );
        },
      ),
    ];

    return Scaffold(
      backgroundColor: kBgGrey,
      appBar: AppBar(
        elevation: 0,
        backgroundColor: primaryGreen,
        title: const Text(
          'Pengaturan Akun',
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: 18,
          ),
        ),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.05),
                blurRadius: 8,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: List.generate(items.length, (i) {
              final item = items[i];
              final isLast = i == items.length - 1;
              return Column(
                children: [
                  InkWell(
                    onTap: item.onTap,
                    borderRadius: BorderRadius.vertical(
                      top: i == 0 ? const Radius.circular(14) : Radius.zero,
                      bottom: isLast ? const Radius.circular(14) : Radius.zero,
                    ),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      child: Row(
                        children: [
                          Container(
                            width: 36,
                            height: 36,
                            decoration: BoxDecoration(
                              color: lightGreenBg,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Icon(item.icon, color: primaryGreen, size: 18),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  item.label,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  item.subtitle,
                                  style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                                ),
                              ],
                            ),
                          ),
                          Icon(Icons.chevron_right_rounded, color: Colors.grey.shade400, size: 20),
                        ],
                      ),
                    ),
                  ),
                  if (!isLast)
                    Divider(
                      height: 1,
                      indent: 66,
                      endIndent: 16,
                      color: Colors.grey.shade100,
                    ),
                ],
              );
            }),
          ),
        ),
      ),
    );
  }
}

class _SettingItem {
  final IconData icon;
  final String label;
  final String subtitle;
  final VoidCallback onTap;
  const _SettingItem({
    required this.icon,
    required this.label,
    required this.subtitle,
    required this.onTap,
  });
}
