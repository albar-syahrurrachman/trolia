import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../helpers/location_helper.dart';
import '../../helpers/responsive_helper.dart';
import '../../models/alamat_model.dart';
import '../../providers/alamat_provider.dart';
import '../../helpers/notification_helper.dart';
import 'tambah_edit_alamat_page.dart';

class AlamatSayaPage extends StatefulWidget {
  const AlamatSayaPage({Key? key}) : super(key: key);

  @override
  State<AlamatSayaPage> createState() => _AlamatSayaPageState();
}

class _AlamatSayaPageState extends State<AlamatSayaPage> {
  static Color primaryGreen = Color(0xFF2A8A26);
  static Color kBgGrey = Color(0xFFF5F5F5);
  static Color darkGreen = Color(0xFF1A6B17);
  static Color lightGreenBg = Color(0xFFE8F5E9);
  static Color labelColor = Color(0xFF1E1E1E);
  static Color subtitleColor = Color(0xFF8A8A8A);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<AlamatProvider>(context, listen: false).fetchAlamat();
    });
  }

  void _showDeleteConfirmation(BuildContext context, AlamatModel alamat) {
    showDialog(
      context: context,
      builder: (BuildContext ctx) {
        return AlertDialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          titlePadding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 5.3), ResponsiveHelper.hp(context, 2.5), ResponsiveHelper.wp(context, 5.3), ResponsiveHelper.hp(context, 0.0)),
          contentPadding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 5.3), ResponsiveHelper.hp(context, 1.5), ResponsiveHelper.wp(context, 5.3), ResponsiveHelper.hp(context, 1.0)),
          actionsPadding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 0.0), ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 2.0)),
          title: Row(
            children: [
              Container(
                width: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
              height: ResponsiveHelper.wp(context, 10.1).clamp(32.0, 46.0),
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(Icons.delete_outline_rounded, color: primaryGreen, size: ResponsiveHelper.sp(context, 18)),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
              Text('Hapus Alamat', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16), fontWeight: FontWeight.w800)),
            ],
          ),
          content: Text(
            'Apakah Anda yakin ingin menghapus alamat "${alamat.label}" ini?',
            style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade600),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx),
              style: TextButton.styleFrom(
                foregroundColor: Colors.grey.shade700,
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3), vertical: ResponsiveHelper.hp(context, 1.2)),
              ),
              child: Text('Batal', style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w700)),
            ),
            ElevatedButton(
              onPressed: () {
                Navigator.pop(ctx);
                _deleteAlamat(alamat.id);
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryGreen,
                elevation: 0,
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.8), vertical: ResponsiveHelper.hp(context, 1.2)),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text('Hapus', style: TextStyle(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w700)),
            ),
          ],
        );
      },
    );
  }

  Future<void> _deleteAlamat(int id) async {
    final success =
        await Provider.of<AlamatProvider>(context, listen: false).hapusAlamat(id);
    if (success) {
      NotificationHelper.showSuccess('Alamat berhasil dihapus');
    } else {
      final error = Provider.of<AlamatProvider>(context, listen: false).errorMessage;
      NotificationHelper.showError(error ?? 'Gagal menghapus alamat');
    }
  }

  Future<void> _setUtama(int id) async {
    final success =
        await Provider.of<AlamatProvider>(context, listen: false).setAlamatUtama(id);
    if (success) {
      NotificationHelper.showSuccess('Alamat utama berhasil diperbarui');
    } else {
      final error = Provider.of<AlamatProvider>(context, listen: false).errorMessage;
      NotificationHelper.showError(error ?? 'Gagal mengubah alamat utama');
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
    // FIX: nav bar sistem sekarang menyesuaikan warna background halaman
    // ini (kBgGrey), bukan abu-abu default OS. Variabel `size` yang
    // sebelumnya dideklarasikan di sini juga dihapus karena tidak pernah
    // dipakai (dead code).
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
          'Alamat Saya',
          style: TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: ResponsiveHelper.sp(context, 18),
          ),
        ),
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Navigator.pop(context, true),
        ),
      ),
      body: Align(
        alignment: Alignment.topCenter,
        child: ConstrainedBox(
          // Cap lebar konten di tablet/layar besar, konsisten dengan
          // halaman lain.
          constraints: BoxConstraints(maxWidth: ResponsiveHelper.maxContentWidth(context)),
          child: Consumer<AlamatProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading && provider.daftarAlamat.isEmpty) {
            return Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  CircularProgressIndicator(color: primaryGreen),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                  Text('Memuat alamat...', style: TextStyle(color: subtitleColor)),
                ],
              ),
            );
          }

          if (provider.daftarAlamat.isEmpty) {
            return Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.location_on_outlined,
                      size: ResponsiveHelper.sp(context, 64), color: Colors.grey.shade300),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                  Text(
                    'Belum ada alamat tersimpan',
                    style: TextStyle(
                      color: subtitleColor,
                      fontSize: ResponsiveHelper.sp(context, 16),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                  Text(
                    'Tambahkan alamat baru untuk memulai',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: subtitleColor, fontSize: ResponsiveHelper.sp(context, 13)),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
                  ElevatedButton.icon(
                    onPressed: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => TambahEditAlamatPage(),
                        ),
                      ).then((_) {
                        Provider.of<AlamatProvider>(context, listen: false)
                            .fetchAlamat();
                      });
                    },
                    icon: Icon(Icons.add, color: Colors.white),
                    label: Text('Tambah Alamat'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: primaryGreen,
                      foregroundColor: Colors.white,
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6.4), vertical: ResponsiveHelper.hp(context, 1.5)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ],
              ),
            );
          }

          return RefreshIndicator(
            onRefresh: () =>
                Provider.of<AlamatProvider>(context, listen: false).fetchAlamat(),
            color: primaryGreen,
            child: ListView.builder(
              // FIX: tambah ekstra ruang bawah supaya card alamat terakhir
              // tidak ketutup FAB "+" atau mepet ke gesture-nav bar.
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.wp(context, 4.3) + ResponsiveHelper.hp(context, 9.0) + ResponsiveHelper.bottomSafeAreaPadding(context),
              ),
              itemCount: provider.daftarAlamat.length,
              itemBuilder: (context, index) {
                final alamat = provider.daftarAlamat[index];
                return _buildAlamatCard(context, alamat);
              },
            ),
          );
        },
      ),
        ),
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => TambahEditAlamatPage(),
            ),
          ).then((_) {
            Provider.of<AlamatProvider>(context, listen: false).fetchAlamat();
          });
        },
        backgroundColor: primaryGreen,
        child: Icon(Icons.add, color: Colors.white),
      ),
      ),
    );
  }

  Widget _buildAlamatCard(BuildContext context, AlamatModel alamat) {
    return Container(
      margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200, width: 1),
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
          // Header dengan label dan badge
          Padding(
            padding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 1.5), ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 0.0)),
            child: Row(
              children: [
                Container(
                  width: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 48.0),
              height: ResponsiveHelper.wp(context, 10.7).clamp(34.0, 48.0),
                  decoration: BoxDecoration(
                    color: lightGreenBg,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(
                    _getIconForLabel(alamat.label),
                    color: primaryGreen,
                    size: ResponsiveHelper.sp(context, 22),
                  ),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            alamat.label,
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 14),
                              fontWeight: FontWeight.w700,
                              color: labelColor,
                            ),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          if (alamat.isUtama)
                            Container(
                              padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 2.1), vertical: ResponsiveHelper.hp(context, 0.2)),
                              decoration: BoxDecoration(
                                color: primaryGreen,
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: Text(
                                'Utama',
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 10),
                                  fontWeight: FontWeight.w700,
                                  color: Colors.white,
                                ),
                              ),
                            ),
                        ],
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.2)),
                      Text(
                        alamat.namaPenerima,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          color: Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
                PopupMenuButton<String>(
                  color: Colors.white,
                  onSelected: (value) {
                    if (value == 'edit') {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) =>
                              TambahEditAlamatPage(alamatToEdit: alamat),
                        ),
                      ).then((_) {
                        Provider.of<AlamatProvider>(context, listen: false)
                            .fetchAlamat();
                      });
                    } else if (value == 'delete') {
                      _showDeleteConfirmation(context, alamat);
                    } else if (value == 'utama') {
                      _setUtama(alamat.id);
                    }
                  },
                  itemBuilder: (BuildContext ctx) => [
                    PopupMenuItem(
                      value: 'edit',
                      child: Row(
                        children: [
                          Icon(Icons.edit_rounded,
                              size: ResponsiveHelper.sp(context, 18), color: primaryGreen),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          Text('Edit'),
                        ],
                      ),
                    ),
                    if (!alamat.isUtama && Provider.of<AlamatProvider>(context, listen: false).daftarAlamat.length > 1)
                      PopupMenuItem(
                        value: 'utama',
                        child: Row(
                          children: [
                            Icon(Icons.check_circle_rounded,
                                size: ResponsiveHelper.sp(context, 18), color: primaryGreen),
                            SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                            Text('Jadikan Utama'),
                          ],
                        ),
                      ),
                    PopupMenuItem(
                      value: 'delete',
                      child: Row(
                        children: [
                          Icon(Icons.delete_rounded,
                              size: ResponsiveHelper.sp(context, 18), color: Color(0xFFE53935)),
                          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                          Text('Hapus',
                              style: TextStyle(color: Colors.grey.shade700)),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          Divider(height: 16, indent: 16, endIndent: 16),
          // Details
          Padding(
            padding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 0.0), ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 1.5)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(Icons.phone_rounded,
                        size: ResponsiveHelper.sp(context, 16), color: Colors.grey.shade500),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Expanded(
                      child: Text(
                        alamat.nomorWhatsapp,
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          color: Colors.grey.shade700,
                        ),
                      ),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.2)),
                      child: Icon(Icons.location_on_outlined,
                          size: ResponsiveHelper.sp(context, 16), color: Colors.grey.shade500),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Expanded(
                      child: Text(
                        LocationHelper.removePlusCodes(alamat.alamatLengkap),
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          color: Colors.grey.shade700,
                          height: 1.4,
                        ),
                      ),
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
}