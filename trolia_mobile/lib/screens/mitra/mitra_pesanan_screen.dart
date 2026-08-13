import 'package:flutter/material.dart';
import '../../helpers/responsive_helper.dart';
import '../../helpers/pesanan_format_helper.dart';
import '../../services/storage_service.dart';
import '../../services/mitra_service.dart';

class MitraPesananScreen extends StatefulWidget {
  const MitraPesananScreen({Key? key}) : super(key: key);

  @override
  State<MitraPesananScreen> createState() => _MitraPesananScreenState();
}

class _MitraPesananScreenState extends State<MitraPesananScreen>
    with SingleTickerProviderStateMixin {
  final StorageService _storageService = StorageService();
  late TabController _tabController;

  List _allPesanans = [];
  bool _isLoading = true;

  final List<String> _statusTabs = [
    'Semua',
    'Pending',
    'Diproses',
    'Dikirim',
    'Selesai',
    'Dibatalkan',
  ];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _statusTabs.length, vsync: this);
    _loadPesanans();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadPesanans() async {
    setState(() => _isLoading = true);
    final token = await _storageService.getToken() ?? '';
    final pesanans = await MitraService.getPesanans(token);
    if (mounted) {
      setState(() {
        _allPesanans = pesanans;
        _isLoading = false;
      });
    }
  }

  List _filteredPesanans(String status) {
    if (status == 'Semua') return _allPesanans;
    return _allPesanans
        .where((p) => p['status'] == status.toLowerCase())
        .toList();
  }

  Future<void> _updateStatus(int pesananId, String newStatus, {String? alasan}) async {
    final token = await _storageService.getToken() ?? '';
    final result = await MitraService.updateStatusPesanan(
      token,
      pesananId,
      newStatus,
      alasan: alasan,
    );
    if (result.containsKey('id')) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Status diubah ke "$newStatus"'),
          backgroundColor: const Color(0xFF4CAF50),
        ),
      );
      _loadPesanans();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Gagal mengubah status'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  void _showUpdateStatusDialog(Map pesanan) {
    final currentStatus = pesanan['status'] as String;
    final nextStatuses = _getNextStatuses(currentStatus);

    if (nextStatuses.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pesanan sudah final, tidak bisa diubah')),
      );
      return;
    }

    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Ubah Status Pesanan',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 6),
            Text(
              'Pesanan ${PesananFormatHelper.formatNomorTransaksi(pesanan['id'] as int, pesanan['created_at'] as String? ?? '')}',
              style: const TextStyle(color: Colors.grey, fontSize: 13),
            ),
            const SizedBox(height: 16),
            ...nextStatuses.map(
              (status) => ListTile(
                leading: Icon(_statusIcon(status), color: _statusColor(status)),
                title: Text(
                  _statusLabel(status),
                  style: TextStyle(
                    color: _statusColor(status),
                    fontWeight: FontWeight.w600,
                  ),
                ),
                onTap: status == 'dibatalkan'
                    ? () async {
                        Navigator.pop(context);
                        final alasan = await showDialog<String>(
                          context: context,
                          barrierDismissible: false,
                          builder: (dialogContext) {
                            final controller = TextEditingController();
                            return StatefulBuilder(
                              builder: (ctx, setState) {
                                final canConfirm = controller.text.trim().isNotEmpty;
                                return AlertDialog(
                                  title: const Text('Alasan Pembatalan'),
                                  content: TextField(
                                    controller: controller,
                                    maxLines: 3,
                                    decoration: const InputDecoration(
                                      hintText: 'Tuliskan alasan pembatalan',
                                    ),
                                    onChanged: (_) => setState(() {}),
                                  ),
                                  actions: [
                                    TextButton(
                                      onPressed: () => Navigator.of(dialogContext).pop(),
                                      child: const Text('Batal'),
                                    ),
                                    ElevatedButton(
                                      onPressed: canConfirm
                                          ? () => Navigator.of(dialogContext).pop(controller.text.trim())
                                          : null,
                                      child: const Text('Konfirmasi'),
                                    ),
                                  ],
                                );
                              },
                            );
                          },
                        );

                        if (alasan != null && alasan.isNotEmpty) {
                          await _updateStatus(pesanan['id'], 'dibatalkan', alasan: alasan);
                        }
                      }
                    : () {
                        Navigator.pop(context);
                        _updateStatus(pesanan['id'], status);
                      },
              ),
            ),
            if (currentStatus == 'diproses') ...[
              const Divider(),
              ListTile(
                leading: const Icon(
                  Icons.delivery_dining,
                  color: Color(0xFFFF4C00),
                ),
                title: const Text(
                  'Assign Kurir',
                  style: TextStyle(
                    color: Color(0xFFFF4C00),
                    fontWeight: FontWeight.w600,
                  ),
                ),
                onTap: () {
                  Navigator.pop(context);
                  _showAssignKurirDialog(pesanan);
                },
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _showAssignKurirDialog(Map pesanan) async {
    final token = await _storageService.getToken() ?? '';
    final kurirs = await MitraService.getKurirs(token);

    if (!mounted) return;

    if (kurirs.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Tidak ada kurir tersedia'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Pilih Kurir',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 6),
            Text(
              'Pesanan ${PesananFormatHelper.formatNomorTransaksi(pesanan['id'] as int, pesanan['created_at'] as String? ?? '')}',
              style: const TextStyle(color: Colors.grey, fontSize: 13),
            ),
            const SizedBox(height: 16),
            ...kurirs.map(
              (kurir) => ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFFFF4C00),
                  child: Icon(
                    Icons.delivery_dining,
                    color: Colors.white,
                    size: 20,
                  ),
                ),
                title: Text(kurir['name'] ?? ''),
                subtitle: Text(
                  kurir['email'] ?? '',
                  style: const TextStyle(fontSize: 12),
                ),
                onTap: () async {
                  Navigator.pop(context);
                  final result = await MitraService.assignKurir(
                    token,
                    pesanan['id'],
                    kurir['id'],
                  );
                  if (!mounted) return;
                  if (result.containsKey('id')) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(
                        content: Text('Kurir berhasil di-assign'),
                        backgroundColor: Color(0xFF4CAF50),
                      ),
                    );
                    _loadPesanans();
                  } else {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(
                        content: Text('Gagal assign kurir'),
                        backgroundColor: Colors.red,
                      ),
                    );
                  }
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  List<String> _getNextStatuses(String current) {
    switch (current) {
      case 'pending':
        return ['diproses', 'dibatalkan'];
      case 'diproses':
        return ['dikirim', 'dibatalkan'];
      case 'dikirim':
        return ['selesai'];
      default:
        return [];
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'pending':
        return const Color(0xFFFF9800);
      case 'diproses':
        return const Color(0xFF2196F3);
      case 'dikirim':
        return const Color(0xFF9C27B0);
      case 'selesai':
        return const Color(0xFF4CAF50);
      case 'dibatalkan':
        return const Color(0xFFF44336);
      default:
        return Colors.grey;
    }
  }

  IconData _statusIcon(String status) {
    switch (status) {
      case 'pending':
        return Icons.pending_actions;
      case 'diproses':
        return Icons.loop;
      case 'dikirim':
        return Icons.local_shipping;
      case 'selesai':
        return Icons.check_circle;
      case 'dibatalkan':
        return Icons.cancel;
      default:
        return Icons.help;
    }
  }

  String _statusLabel(String status) {
    switch (status) {
      case 'pending':
        return 'Pending';
      case 'diproses':
        return 'Diproses';
      case 'dikirim':
        return 'Dikirim';
      case 'selesai':
        return 'Selesai';
      case 'dibatalkan':
        return 'Dibatalkan';
      default:
        return status;
    }
  }

  String _formatHarga(dynamic harga) {
    final num = double.tryParse(harga.toString()) ?? 0;
    return 'Rp ${num.toStringAsFixed(0).replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.')}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F5),
      appBar: AppBar(
        title: const Text(
          'Pesanan Masuk',
          style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold),
        ),
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white60,
          indicatorColor: Colors.white,
          tabs: _statusTabs.map((s) => Tab(text: s)).toList(),
        ),
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: Color(0xFFFF4C00)),
            )
          : TabBarView(
              controller: _tabController,
              children: _statusTabs.map((status) {
                final list = _filteredPesanans(status);
                if (list.isEmpty) {
                  return Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.receipt_long,
                          size: 60,
                          color: Colors.grey.shade300,
                        ),
                        const SizedBox(height: 12),
                        Text(
                          'Tidak ada pesanan',
                          style: TextStyle(color: Colors.grey.shade400),
                        ),
                      ],
                    ),
                  );
                }
                return RefreshIndicator(
                  color: const Color(0xFFFF4C00),
                  onRefresh: _loadPesanans,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: list.length,
                    itemBuilder: (_, i) {
                      final p = list[i];
                      final details = p['detail_pesanan'] as List? ?? [];
                      return _PesananCard(
                        pesanan: p,
                        details: details,
                        statusColor: _statusColor(p['status']),
                        statusIcon: _statusIcon(p['status']),
                        statusLabel: _statusLabel(p['status']),
                        formatHarga: _formatHarga,
                        onUbahStatus: () => _showUpdateStatusDialog(p),
                      );
                    },
                  ),
                );
              }).toList(),
            ),
    );
  }
}

class _PesananCard extends StatelessWidget {
  final Map pesanan;
  final List details;
  final Color statusColor;
  final IconData statusIcon;
  final String statusLabel;
  final String Function(dynamic) formatHarga;
  final VoidCallback onUbahStatus;

  const _PesananCard({
    required this.pesanan,
    required this.details,
    required this.statusColor,
    required this.statusIcon,
    required this.statusLabel,
    required this.formatHarga,
    required this.onUbahStatus,
  });

  @override
  Widget build(BuildContext context) {
    final isAktif = !['selesai', 'dibatalkan'].contains(pesanan['status']);
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        children: [
          // Header
          Padding(
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4)),
            child: Row(
              children: [
                Icon(statusIcon, color: statusColor, size: 18),
                const SizedBox(width: 8),
                Text(
                  'Pesanan ${PesananFormatHelper.formatNomorTransaksi(pesanan['id'] as int, pesanan['created_at'] as String? ?? '')}',
                  style: TextStyle(
                    fontWeight: FontWeight.bold,
                    fontSize: ResponsiveHelper.sp(context, 14),
                  ),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withOpacity(0.1),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1),

          // Items
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            child: Column(
              children: [
                ...details
                    .take(2)
                    .map(
                      (d) => Padding(
                        padding: const EdgeInsets.symmetric(vertical: 2),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.circle,
                              size: 6,
                              color: Colors.grey,
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                d['barang']?['nama'] ?? 'Barang',
                                style: const TextStyle(fontSize: 13),
                              ),
                            ),
                            Text(
                              '${d['jumlah']}x',
                              style: TextStyle(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                color: Colors.grey,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                if (details.length > 2)
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      '+${details.length - 2} item lainnya',
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFFFF4C00),
                      ),
                    ),
                  ),
                if (pesanan['status'] == 'dibatalkan' && pesanan['alasan_pembatalan'] != null && (pesanan['alasan_pembatalan'] as String).isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFEBEE),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.red.shade300, width: 1),
                    ),
                    child: Text(
                      'Alasan: ${pesanan['alasan_pembatalan']}',
                      style: const TextStyle(
                        fontSize: 11,
                        fontStyle: FontStyle.italic,
                        color: Color(0xFFB71C1C),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
          const Divider(height: 1),

          // Footer
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            child: Row(
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Total',
                      style: TextStyle(fontSize: 11, color: Colors.grey),
                    ),
                    Text(
                      formatHarga(pesanan['total_harga']),
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                        color: Color(0xFFFF4C00),
                      ),
                    ),
                  ],
                ),
                const Spacer(),
                if (isAktif)
                  ElevatedButton(
                    onPressed: onUbahStatus,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFFFF4C00),
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 8,
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                    ),
                    child: const Text(
                      'Ubah Status',
                      style: TextStyle(fontSize: 12),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
