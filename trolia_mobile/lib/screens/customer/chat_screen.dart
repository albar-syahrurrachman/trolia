import 'dart:async';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../services/chat_service.dart';
import '../../services/storage_service.dart';
import '../../helpers/notification_helper.dart';
import '../../helpers/responsive_helper.dart';

class ChatScreen extends StatefulWidget {
  const ChatScreen({Key? key}) : super(key: key);
  @override
  State<ChatScreen> createState() => _ChatScreenState();
}

class _ChatScreenState extends State<ChatScreen> with WidgetsBindingObserver {
  static const Color primaryGreen = Color(0xFF2A8A26);

  final StorageService _storageService = StorageService();
  final TextEditingController _msgController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  final ImagePicker _picker = ImagePicker();

  String _token = '';
  List<dynamic> _messages = [];
  bool _isLoading = true;
  bool _isSending = false;
  bool _adminOnline = false;
  bool _adminTyping = false;
  Map<String, dynamic>? _replyTo;
  Timer? _pollingTimer;
  Timer? _typingTimer;
  int _lastMessageCount = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _init();
    _msgController.addListener(_onTyping);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _pollingTimer?.cancel();
      _pollingTimer = Timer.periodic(
        const Duration(seconds: 2),
        (_) => _pollStatus(),
      );
      _pollStatus();
    } else if (state == AppLifecycleState.paused) {
      _pollingTimer?.cancel();
    }
  }

  Future<void> _init() async {
    final token = await _storageService.getToken();
    setState(() => _token = token ?? '');
    await _loadMessages();
    _pollingTimer = Timer.periodic(
      const Duration(seconds: 2),
      (_) => _pollStatus(),
    );
  }

  Future<void> _loadMessages({bool silent = false}) async {
    if (!silent) setState(() => _isLoading = true);
    final data = await ChatService.getMessages(_token);
    if (!mounted) return;
    final msgs = data['messages'] as List? ?? [];
    final adminOnline = data['admin_online'] == true;

    setState(() {
      _messages = msgs;
      _isLoading = false;
      _adminOnline = adminOnline;
      _lastMessageCount = msgs.length;
    });
    if (msgs.isNotEmpty) _scrollToBottom();
  }

  Future<void> _pollStatus() async {
    final data = await ChatService.getStatus(_token);
    if (!mounted) return;
    final msgs = data['messages'] as List? ?? _messages;
    final adminOnline = data['admin_online'] == true;
    final adminTyping = data['admin_typing'] == true;

    if (msgs.length > _lastMessageCount) {
      _scrollToBottom();
    }

    setState(() {
      _messages = msgs;
      _adminOnline = adminOnline;
      _adminTyping = adminTyping;
      _lastMessageCount = msgs.length;
    });
  }

  void _onTyping() {
    // Kirim typing indicator langsung saat user mengetik
    if (_msgController.text.isNotEmpty && _token.isNotEmpty) {
      ChatService.sendTyping(_token);
    }
    // Kirim lagi setiap 2 detik selama masih mengetik
    _typingTimer?.cancel();
    _typingTimer = Timer(const Duration(seconds: 2), () {
      if (_msgController.text.isNotEmpty && _token.isNotEmpty) {
        ChatService.sendTyping(_token);
        _onTyping(); // rekursif selama masih ada teks
      }
    });
  }

  Future<void> _sendMessage({String? text, File? image}) async {
    if ((text == null || text.isEmpty) && image == null) return;
    if (_isSending) return;

    setState(() => _isSending = true);
    _msgController.clear();
    final replyId = _replyTo?['id'];
    setState(() => _replyTo = null);

    final result = await ChatService.sendMessage(
      _token,
      pesan: text ?? '',
      image: image,
      replyToId: replyId,
    );

    if (!mounted) return;
    setState(() => _isSending = false);

    if (result != null) {
      await _loadMessages(silent: true);
    }
  }

  Future<void> _pickImage() async {
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 40, height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(height: 16),
            ListTile(
              leading: Container(
                width: 44, height: 44,
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.camera_alt_rounded, color: primaryGreen),
              ),
              title: const Text('Kamera',
                  style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () => Navigator.pop(ctx, ImageSource.camera),
            ),
            ListTile(
              leading: Container(
                width: 44, height: 44,
                decoration: BoxDecoration(
                  color: primaryGreen.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.photo_library_rounded, color: primaryGreen),
              ),
              title: const Text('Galeri',
                  style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () => Navigator.pop(ctx, ImageSource.gallery),
            ),
          ],
        ),
      ),
    );

    if (source == null) return;
    final picked = await _picker.pickImage(source: source, imageQuality: 70);
    if (picked == null) return;
    await _sendMessage(image: File(picked.path));
  }

  void _setReply(Map<String, dynamic> msg) {
    setState(() => _replyTo = msg);
  }

  void _cancelReply() {
    setState(() => _replyTo = null);
  }

  Future<void> _deleteMessage(Map<String, dynamic> msg) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        backgroundColor: Colors.white,
        title: Text('Hapus Pesan',
            style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 16), fontWeight: FontWeight.w700)),
        content: Text('Pesan ini akan dihapus. Lanjutkan?',
            style: TextStyle(fontSize: ResponsiveHelper.sp(ctx, 13), color: Colors.grey)),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Batal',
                style: TextStyle(
                    color: Colors.grey.shade600,
                    fontWeight: FontWeight.w600)),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryGreen,
              elevation: 0,
              shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8)),
            ),
            child: const Text('Hapus',
                style: TextStyle(
                    color: Colors.white, fontWeight: FontWeight.w600)),
          ),
        ],
      ),
    );
    if (confirm != true) return;
    final success = await ChatService.deleteMessage(
        _token, int.parse(msg['id'].toString()));
    if (success) {
      await _loadMessages(silent: true);
    } else {
      NotificationHelper.showError('Gagal menghapus pesan');
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.maxScrollExtent,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pollingTimer?.cancel();
    _typingTimer?.cancel();
    // Beritahu server user sudah keluar dari chat screen
    if (_token.isNotEmpty) {
      ChatService.setOffline(_token);
    }
    _msgController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  String _formatTime(String? d) {
    if (d == null) return '';
    try {
      final utcDate = DateTime.parse(d).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
      return '${wibDate.hour.toString().padLeft(2, '0')}:${wibDate.minute.toString().padLeft(2, '0')}';
    } catch (_) { return ''; }
  }

  String _dateLabel(String? d) {
    if (d == null) return '';
    try {
      final utcDate = DateTime.parse(d).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
      final nowUtc = DateTime.now().toUtc();
      final nowWib = nowUtc.add(const Duration(hours: 7));
      final today = DateTime(nowWib.year, nowWib.month, nowWib.day);
      final msgDay = DateTime(wibDate.year, wibDate.month, wibDate.day);
      final diff = today.difference(msgDay).inDays;
      if (diff == 0) return 'Hari ini';
      if (diff == 1) return 'Kemarin';
      const m = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      return '${wibDate.day} ${m[wibDate.month]} ${wibDate.year}';
    } catch (_) { return ''; }
  }

  String _dayKey(String? d) {
    if (d == null) return '';
    try {
      final utcDate = DateTime.parse(d).toUtc();
      final wibDate = utcDate.add(const Duration(hours: 7));
      return '${wibDate.year}-${wibDate.month}-${wibDate.day}';
    } catch (_) { return ''; }
  }

  List<Widget> _buildMessageList() {
    final widgets = <Widget>[];
    String lastDay = '';
    for (final msg in _messages) {
      final day = _dayKey(msg['created_at']);
      if (day != lastDay) {
        lastDay = day;
        widgets.add(_buildDateLabel(_dateLabel(msg['created_at'])));
      }
      widgets.add(_buildBubble(msg));
    }
    if (_adminTyping) widgets.add(_buildTypingIndicator());
    return widgets;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFECE5DD),
      appBar: _buildAppBar(),
      body: Column(
        children: [
          Expanded(
            child: _isLoading
                ? _buildSkeleton()
                : _messages.isEmpty
                    ? _buildEmptyState()
                    : ListView(
                        controller: _scrollController,
                        padding: const EdgeInsets.symmetric(
                            horizontal: 12, vertical: 12),
                        children: _buildMessageList(),
                      ),
          ),
          if (_replyTo != null) _buildReplyPreview(),
          _buildInputArea(),
        ],
      ),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    return AppBar(
      backgroundColor: primaryGreen,
      elevation: 0,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back, color: Colors.white),
        onPressed: () => Navigator.of(context).pop(),
      ),
      title: Row(
        children: [
          Container(
            width: 38, height: 38,
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.2),
              shape: BoxShape.circle,
            ),
            child: Stack(
              children: [
                const Center(
                  child: Icon(Icons.support_agent_rounded,
                      color: Colors.white, size: 20),
                ),
                if (_adminOnline)
                  Positioned(
                    right: 1, bottom: 1,
                    child: Container(
                      width: 10, height: 10,
                      decoration: BoxDecoration(
                        color: const Color(0xFF4CAF50),
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 1.5),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Admin Trolia',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: ResponsiveHelper.sp(context, 15),
                  fontWeight: FontWeight.w700,
                ),
              ),
              Text(
                _adminOnline ? 'Online' : 'Offline',
                style: TextStyle(
                  color: Colors.white70,
                  fontSize: ResponsiveHelper.sp(context, 11),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ── Skeleton loading ────────────────────────────────────────────────────────
  Widget _buildSkeleton() {
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: 5,
      itemBuilder: (_, i) {
        final isRight = i % 2 == 0;
        return Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: Row(
            mainAxisAlignment:
                isRight ? MainAxisAlignment.end : MainAxisAlignment.start,
            children: [
              if (!isRight)
                _skeletonBox(28, 28, radius: 14),
              const SizedBox(width: 8),
              _skeletonBox(
                  double.infinity, 40,
                  width: 160 + (i * 10.0),
                  radius: 12),
            ],
          ),
        );
      },
    );
  }

  Widget _skeletonBox(double w, double h,
      {double? width, double radius = 8}) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.4, end: 1.0),
      duration: const Duration(milliseconds: 800),
      builder: (_, val, child) => Opacity(opacity: val, child: child),
      child: Container(
        width: width ?? w,
        height: h,
        decoration: BoxDecoration(
          color: Colors.grey.shade300,
          borderRadius: BorderRadius.circular(radius),
        ),
      ),
    );
  }

  // ── Empty state ─────────────────────────────────────────────────────────────
  Widget _buildEmptyState() {
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          TweenAnimationBuilder<double>(
            tween: Tween(begin: 0, end: 1),
            duration: const Duration(milliseconds: 600),
            curve: Curves.elasticOut,
            builder: (_, val, child) =>
                Transform.scale(scale: val, child: child),
            child: Container(
              width: 90, height: 90,
              decoration: BoxDecoration(
                color: primaryGreen.withOpacity(0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.chat_bubble_outline_rounded,
                  size: 44, color: primaryGreen),
            ),
          ),
          const SizedBox(height: 16),
          Text('Mulai percakapan',
              style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 17),
                  fontWeight: FontWeight.w700,
                  color: const Color(0xFF1E1E1E))),
          const SizedBox(height: 6),
          Text(
            'Tanyakan apapun tentang produk\natau pesananmu kepada admin',
            textAlign: TextAlign.center,
            style: TextStyle(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.grey.shade600,
                height: 1.5),
          ),
        ],
      ),
    );
  }

  // ── Date label ──────────────────────────────────────────────────────────────
  Widget _buildDateLabel(String label) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        children: [
          Expanded(child: Divider(color: Colors.grey.shade400, thickness: 0.5)),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 10),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(label,
                  style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 11),
                      color: Colors.grey.shade700,
                      fontWeight: FontWeight.w500)),
            ),
          ),
          Expanded(child: Divider(color: Colors.grey.shade400, thickness: 0.5)),
        ],
      ),
    );
  }

  // ── Typing indicator ─────────────────────────────────────────────────────────
  Widget _buildTypingIndicator() {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8, left: 4),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 28, height: 28,
            decoration: BoxDecoration(
              color: primaryGreen.withOpacity(0.15),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.support_agent_rounded,
                size: 14, color: primaryGreen),
          ),
          const SizedBox(width: 6),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.05),
                  blurRadius: 4,
                ),
              ],
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: List.generate(3, (i) {
                return TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.3, end: 1.0),
                  duration: Duration(milliseconds: 400 + i * 150),
                  curve: Curves.easeInOut,
                  builder: (_, val, __) => Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 2),
                    child: Opacity(
                      opacity: val,
                      child: Container(
                        width: 6, height: 6,
                        decoration: BoxDecoration(
                          color: Colors.grey.shade500,
                          shape: BoxShape.circle,
                        ),
                      ),
                    ),
                  ),
                );
              }),
            ),
          ),
        ],
      ),
    );
  }

  // ── Bubble pesan ────────────────────────────────────────────────────────────
  Widget _buildBubble(Map<String, dynamic> msg) {
    final isUser = msg['sender_role'] == 'user';
    final isRead = msg['is_read'] == true || msg['is_read'] == 1;
    final time = _formatTime(msg['created_at']);
    final hasImage = msg['gambar'] != null && msg['gambar'].toString().isNotEmpty;
    final hasText = msg['pesan'] != null && msg['pesan'].toString().isNotEmpty;
    final replyTo = msg['reply_to'] as Map<String, dynamic>?;

    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: const Duration(milliseconds: 250),
      curve: Curves.easeOut,
      builder: (_, val, child) =>
          Opacity(opacity: val,
              child: Transform.translate(
                  offset: Offset(isUser ? 20 * (1 - val) : -20 * (1 - val), 0),
                  child: child)),
      child: GestureDetector(
        onLongPress: () => _showMessageOptions(msg),
        child: Padding(
          padding: const EdgeInsets.only(bottom: 4),
          child: Row(
            mainAxisAlignment:
                isUser ? MainAxisAlignment.end : MainAxisAlignment.start,
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              if (!isUser) ...[
                Container(
                  width: 26, height: 26,
                  decoration: BoxDecoration(
                    color: primaryGreen.withOpacity(0.15),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(Icons.support_agent_rounded,
                      size: 13, color: primaryGreen),
                ),
                const SizedBox(width: 5),
              ],
              Flexible(
                child: Column(
                  crossAxisAlignment: isUser
                      ? CrossAxisAlignment.end
                      : CrossAxisAlignment.start,
                  children: [
                    Container(
                      constraints: BoxConstraints(
                        // FIX: sebelumnya cuma 72% lebar layar — di tablet
                        // bisa jadi ratusan piksel, gak nyaman dibaca.
                        // Sekarang di-cap juga dengan batas absolut 420px.
                        maxWidth: (MediaQuery.of(context).size.width * 0.72)
                            .clamp(0, 420),
                      ),
                      decoration: BoxDecoration(
                        color: isUser ? const Color(0xFFDCF8C6) : Colors.white,
                        borderRadius: BorderRadius.only(
                          topLeft: const Radius.circular(14),
                          topRight: const Radius.circular(14),
                          bottomLeft: Radius.circular(isUser ? 14 : 3),
                          bottomRight: Radius.circular(isUser ? 3 : 14),
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.06),
                            blurRadius: 4,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Reply preview
                          if (replyTo != null)
                            Container(
                              margin: const EdgeInsets.fromLTRB(8, 8, 8, 0),
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: Colors.grey.shade200,
                                borderRadius: BorderRadius.circular(8),
                                border: Border(
                                  left: BorderSide(
                                      color: primaryGreen, width: 3),
                                ),
                              ),
                              child: Text(
                                replyTo['pesan'] ?? 'Pesan dihapus',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: ResponsiveHelper.sp(context, 11),
                                  color: Colors.grey.shade700,
                                ),
                              ),
                            ),

                          // Gambar
                          if (hasImage)
                            GestureDetector(
                              onTap: () => _openImageFullscreen(msg['gambar']),
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.network(
                                  msg['gambar'],
                                  // FIX: sebelumnya fixed 220 — sekarang ikut
                                  // lebar bubble yang sudah responsive & capped.
                                  width: (MediaQuery.of(context).size.width * 0.6)
                                      .clamp(0, 320),
                                  fit: BoxFit.cover,
                                  loadingBuilder: (_, child, progress) =>
                                      progress == null
                                          ? child
                                          : Container(
                                              width: (MediaQuery.of(context).size.width * 0.6)
                                                  .clamp(0, 320),
                                              height: 150,
                                              color: Colors.grey.shade200,
                                              child: const Center(
                                                child: CircularProgressIndicator(
                                                    color: primaryGreen,
                                                    strokeWidth: 2),
                                              ),
                                            ),
                                ),
                              ),
                            ),

                          // Teks + waktu
                          Padding(
                            padding: EdgeInsets.fromLTRB(
                                10,
                                replyTo != null || hasImage ? 4 : 8,
                                10,
                                6),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                if (hasText)
                                  Flexible(
                                    child: Text(
                                      msg['pesan'],
                                      style: TextStyle(
                                          fontSize: ResponsiveHelper.sp(context, 13),
                                          color: const Color(0xFF1E1E1E),
                                          height: 1.4),
                                    ),
                                  ),
                                const SizedBox(width: 6),
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(time,
                                        style: TextStyle(
                                            fontSize: ResponsiveHelper.sp(context, 10),
                                            color: Colors.grey.shade500)),
                                    if (isUser) ...[
                                      const SizedBox(width: 3),
                                      Icon(
                                        isRead
                                            ? Icons.done_all_rounded
                                            : Icons.done_rounded,
                                        size: 14,
                                        color: isRead
                                            ? const Color(0xFF4FC3F7)
                                            : Colors.grey.shade400,
                                      ),
                                    ],
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              if (isUser) const SizedBox(width: 4),
            ],
          ),
        ),
      ),
    );
  }

  void _openImageFullscreen(String imageUrl) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => Scaffold(
          backgroundColor: Colors.black,
          appBar: AppBar(
            backgroundColor: Colors.black,
            iconTheme: const IconThemeData(color: Colors.white),
            elevation: 0,
          ),
          body: Center(
            child: InteractiveViewer(
              minScale: 0.5,
              maxScale: 4.0,
              child: Image.network(
                imageUrl,
                fit: BoxFit.contain,
                loadingBuilder: (_, child, progress) =>
                    progress == null
                        ? child
                        : const Center(
                            child: CircularProgressIndicator(
                                color: Colors.white)),
              ),
            ),
          ),
        ),
      ),
    );
  }

  void _showMessageOptions(Map<String, dynamic> msg) {
    final isUser = msg['sender_role'] == 'user';
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 40, height: 4,
              margin: const EdgeInsets.only(bottom: 8),
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            ListTile(
              leading: const Icon(Icons.reply_rounded, color: Colors.blue),
              title: const Text('Balas',
                  style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(ctx);
                _setReply(msg);
              },
            ),
            if (isUser)
              ListTile(
                leading: const Icon(Icons.delete_outline_rounded,
                    color: Colors.red),
                title: const Text('Hapus',
                    style: TextStyle(
                        fontWeight: FontWeight.w600, color: Colors.red)),
                onTap: () {
                  Navigator.pop(ctx);
                  _deleteMessage(msg);
                },
              ),
          ],
        ),
      ),
    );
  }

  // ── Reply preview bar ────────────────────────────────────────────────────────
  Widget _buildReplyPreview() {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.grey.shade100,
          borderRadius: BorderRadius.circular(10),
          border: Border(
              left: BorderSide(color: primaryGreen, width: 3)),
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _replyTo!['sender_role'] == 'user'
                        ? 'Kamu'
                        : 'Admin Trolia',
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        fontWeight: FontWeight.w700,
                        color: primaryGreen),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    _replyTo!['pesan'] ?? '',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 12), color: Colors.grey.shade600),
                  ),
                ],
              ),
            ),
            GestureDetector(
              onTap: _cancelReply,
              child: Icon(Icons.close_rounded,
                  size: 18, color: Colors.grey.shade500),
            ),
          ],
        ),
      ),
    );
  }

  // ── Input area ───────────────────────────────────────────────────────────────
  Widget _buildInputArea() {
    return Container(
      color: Colors.white,
      padding: EdgeInsets.fromLTRB(
          12, 10, 12, MediaQuery.of(context).padding.bottom + 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          // Tombol gambar
          GestureDetector(
            onTap: _pickImage,
            child: Container(
              width: 40, height: 40,
              decoration: BoxDecoration(
                color: Colors.grey.shade100,
                shape: BoxShape.circle,
              ),
              child: Icon(Icons.image_outlined,
                  size: 20, color: Colors.grey.shade600),
            ),
          ),
          const SizedBox(width: 8),
          // Input teks
          Expanded(
            child: Container(
              decoration: BoxDecoration(
                color: const Color(0xFFF5F5F5),
                borderRadius: BorderRadius.circular(24),
                border: Border.all(color: Colors.grey.shade200),
              ),
              child: TextField(
                controller: _msgController,
                maxLines: null,
                textCapitalization: TextCapitalization.sentences,
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
                decoration: InputDecoration(
                  hintText: 'Tulis pesan...',
                  hintStyle: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13), color: Colors.grey.shade400),
                  border: InputBorder.none,
                  contentPadding: const EdgeInsets.symmetric(
                      horizontal: 16, vertical: 10),
                ),
                onSubmitted: (_) =>
                    _sendMessage(text: _msgController.text.trim()),
              ),
            ),
          ),
          const SizedBox(width: 8),
          // Tombol kirim
          GestureDetector(
            onTap: () => _sendMessage(text: _msgController.text.trim()),
            child: Container(
              width: 44, height: 44,
              decoration: const BoxDecoration(
                  color: primaryGreen, shape: BoxShape.circle),
              child: _isSending
                  ? const Padding(
                      padding: EdgeInsets.all(12),
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.send_rounded,
                      color: Colors.white, size: 20),
            ),
          ),
        ],
      ),
    );
  }
}