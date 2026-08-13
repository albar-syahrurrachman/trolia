import 'package:flutter/material.dart';
import '../helpers/responsive_helper.dart';

Future<String?> showAlasanPembatalanSheet(BuildContext context) {
  return showModalBottomSheet<String?>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (sheetContext) => const AlasanPembatalanSheet(),
  );
}

class AlasanPembatalanSheet extends StatefulWidget {
  const AlasanPembatalanSheet({super.key});

  @override
  State<AlasanPembatalanSheet> createState() => _AlasanPembatalanSheetState();
}

class _AlasanPembatalanSheetState extends State<AlasanPembatalanSheet> {
  static Color primaryGreen = Color(0xFF2A8A26);

  final List<String> _alasanList = [
    'Salah pesan / ingin ubah pesanan',
    'Barang tidak jadi dibutuhkan',
    'Menemukan harga lebih murah',
    'Kurir terlalu lama',
    'Lainnya',
  ];

  String? _selectedReason;
  final TextEditingController _manualController = TextEditingController();

  bool get _isOtherSelected => _selectedReason == 'Lainnya';

  bool get _isConfirmEnabled {
    if (_selectedReason == null) return false;
    if (_selectedReason == 'Lainnya') {
      return _manualController.text.trim().isNotEmpty;
    }
    return true;
  }

  String? _getFinalReason() {
    if (_selectedReason == null) return null;
    if (_selectedReason == 'Lainnya') {
      return _manualController.text.trim();
    }
    return _selectedReason;
  }

  @override
  void dispose() {
    _manualController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = ResponsiveHelper.keyboardHeight(context);
    final maxSheetHeight = ResponsiveHelper.hp(context, 85);

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: Container(
        constraints: BoxConstraints(maxHeight: maxSheetHeight),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        child: SafeArea(
          top: false,
          child: SingleChildScrollView(
            child: Padding(
              padding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 2.5), ResponsiveHelper.wp(context, 4.3), ResponsiveHelper.hp(context, 3.0)),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      GestureDetector(
                        onTap: () => Navigator.of(context).pop(),
                        child: Icon(Icons.close_rounded, size: ResponsiveHelper.sp(context, 20), color: Color(0xFF1E1E1E)),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                      Expanded(
                        child: Text(
                          'Alasan Pembatalan',
                          style: TextStyle(
                            fontSize: ResponsiveHelper.sp(context, 15),
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF1E1E1E),
                          ),
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  Text(
                    'Pilih alasan pembatalan pesanan kamu.',
                    style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade700),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  ..._alasanList.map((reason) {
                    final isSelected = _selectedReason == reason;
                    return Padding(
                      padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 0.5)),
                      child: InkWell(
                        onTap: () {
                          setState(() {
                            _selectedReason = reason;
                            if (reason != 'Lainnya') {
                              _manualController.clear();
                            }
                          });
                        },
                        borderRadius: BorderRadius.circular(12),
                        child: Container(
                          padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 2.1), vertical: ResponsiveHelper.hp(context, 0.5)),
                          decoration: BoxDecoration(
                            color: isSelected ? Color(0xFFE8F5E9) : Colors.transparent,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Row(
                            children: [
                              Radio<String>(
                                value: reason,
                                groupValue: _selectedReason,
                                activeColor: primaryGreen,
                                onChanged: (value) {
                                  setState(() {
                                    _selectedReason = value;
                                    if (value != 'Lainnya') {
                                      _manualController.clear();
                                    }
                                  });
                                },
                              ),
                              Expanded(
                                child: Text(
                                  reason,
                                  style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 13),
                                    fontWeight: FontWeight.w600,
                                    color: Color(0xFF1E1E1E),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  }),
                  if (_isOtherSelected) ...[
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    TextField(
                      controller: _manualController,
                      maxLines: 3,
                      decoration: InputDecoration(
                        hintText: 'Tuliskan alasan pembatalan secara detail',
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(color: Colors.grey.shade300),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(color: primaryGreen, width: 1.5),
                        ),
                        filled: true,
                        fillColor: Colors.grey.shade50,
                        contentPadding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2), vertical: ResponsiveHelper.hp(context, 1.5)),
                      ),
                    ),
                  ],
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                  SizedBox(
                    width: double.infinity,
                    height: ResponsiveHelper.hp(context, 5.9).clamp(44.0, 56.0),
                    child: ElevatedButton(
                      onPressed: _isConfirmEnabled
                          ? () {
                              final reason = _getFinalReason();
                              if (reason != null) {
                                Navigator.of(context).pop(reason);
                              }
                            }
                          : null,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: primaryGreen,
                        disabledBackgroundColor: Colors.grey.shade300,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: Text(
                        'Konfirmasi',
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}