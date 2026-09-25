import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import '../../helpers/responsive_helper.dart';
import '../../utils/member_tier.dart';
import 'customer_service_page.dart';

class MemberDetailScreen extends StatelessWidget {
  const MemberDetailScreen({
    Key? key,
    required this.memberTier,
    this.userName,
    this.email,
    this.memberSince,
  }) : super(key: key);

  final String memberTier;
  final String? userName;
  final String? email;
  final dynamic memberSince;

  @override
  Widget build(BuildContext context) {
    final tier = normalizeMemberTier(memberTier);
    final label = getMemberTierLabel(tier);
    final theme = getMemberTierTheme(tier);
    final identity = email?.trim().isNotEmpty == true
        ? email!.trim()
        : userName?.trim().isNotEmpty == true
        ? userName!.trim()
        : 'Member Trolia';
    final memberSinceLabel = _formatMemberSince(memberSince);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Color(0xFFF5F5F5),
        systemNavigationBarIconBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: const Color(0xFFF5F5F5),
        appBar: AppBar(
          backgroundColor: Color(0xFF2A8A26),
          elevation: 0,
          centerTitle: true,
          leading: IconButton(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(
              Icons.arrow_back_rounded,
              color: Colors.white,
            ),
          ),
          title: Text(
            'Member $label',
            style: TextStyle(
              color: Colors.white,
              fontSize: ResponsiveHelper.sp(context, 17),
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        body: SafeArea(
          top: false,
          bottom: false,
          child: Align(
            alignment: Alignment.topCenter,
            child: ConstrainedBox(
              constraints: BoxConstraints(
                maxWidth: ResponsiveHelper.maxContentWidth(context),
              ),
              child: SingleChildScrollView(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 4.3),
                  ResponsiveHelper.wp(context, 3.0),
                  ResponsiveHelper.wp(context, 4.3),
                  ResponsiveHelper.wp(context, 4.3) +
                      ResponsiveHelper.bottomSafeAreaPadding(context),
                ),
                child: Column(
                  children: [
                    _buildHeader(
                      context,
                      label,
                      identity,
                      memberSinceLabel,
                      theme,
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    _buildBenefitsCard(context, tier),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.8)),
                    _buildTiersCard(context, tier),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.8)),
                    _buildUpgradeCard(context),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(
    BuildContext context,
    String label,
    String identity,
    String? memberSinceLabel,
    Map<String, dynamic> theme,
  ) {
    final textColor = theme['text'] as Color;
    final startColor = theme['bgStart'] as Color;
    final endColor = theme['bgEnd'] as Color;
    final tierAccent = theme['accent'] as Color;
    final avatarColor = Color.lerp(Colors.white, tierAccent, 0.22)!;

    return Container(
      width: double.infinity,
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.hp(context, 0.5),
        ResponsiveHelper.wp(context, 4.3),
        ResponsiveHelper.hp(context, 1.0),
      ),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [startColor, endColor],
          transform: const GradientRotation(135 * 3.141592653589793 / 180),
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Container(
            width: 48,
            height: 48,
            decoration: BoxDecoration(
              color: avatarColor,
              shape: BoxShape.circle,
              border: Border.all(
                color: tierAccent.withOpacity(0.35),
                width: 1,
              ),
            ),
            child: Icon(
              Icons.emoji_events_rounded,
              color: textColor,
              size: 27,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Member $label',
                  style: TextStyle(
                    color: textColor,
                    fontSize: ResponsiveHelper.sp(context, 22),
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 3),
                if (memberSinceLabel != null)
                  Text(
                    'Member sejak $memberSinceLabel',
                    style: TextStyle(
                      color: textColor.withOpacity(0.82),
                      fontSize: ResponsiveHelper.sp(context, 12),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Container(
            padding: const EdgeInsets.symmetric(
              horizontal: 10,
              vertical: 5,
            ),
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.2),
              borderRadius: BorderRadius.circular(999),
            ),
            child: Text(
              label.toUpperCase(),
              style: TextStyle(
                color: textColor,
                fontSize: ResponsiveHelper.sp(context, 10),
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
  }

  String? _formatMemberSince(dynamic value) {
    if (value == null || value.toString().trim().isEmpty) return null;
    try {
      return DateFormat(
        'd MMM yyyy',
        'id_ID',
      ).format(DateTime.parse(value.toString()).toLocal());
    } catch (_) {
      return null;
    }
  }

  Widget _buildBenefitsCard(BuildContext context, String tier) {
    final text = switch (tier) {
      'silver' =>
        'Sebagai Member Silver, kamu otomatis mendapat harga khusus di setiap produk Trolia — lebih hemat dibanding harga normal, tanpa perlu kode promo.',
      'gold' =>
        'Sebagai Member Gold, kamu mendapat harga paling hemat untuk setiap produk Trolia.',
      _ =>
        'Sebagai Member Bronze, kamu mendapat harga standar untuk setiap produk Trolia.',
    };

    return _card(
      context,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionHeader(context, Icons.star_rounded, 'Manfaat member'),
          const SizedBox(height: 10),
          Text(
            text,
            style: TextStyle(
              fontSize: ResponsiveHelper.sp(context, 13),
              height: 1.45,
              color: Colors.grey.shade700,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTiersCard(BuildContext context, String activeTier) {
    const tiers = [
      ('bronze', 'Harga standar'),
      ('silver', 'Lebih hemat'),
      ('gold', 'Paling hemat'),
    ];

    return _card(
      context,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionHeader(context, Icons.layers_rounded, 'Tingkatan member'),
          const SizedBox(height: 8),
          ...tiers.map(
            (tier) => _buildTierRow(context, tier.$1, tier.$2, activeTier),
          ),
        ],
      ),
    );
  }

  Widget _buildTierRow(
    BuildContext context,
    String tier,
    String description,
    String activeTier,
  ) {
    final accent = getMemberTierTheme(tier)['accent'] as Color;
    final isActive = tier == activeTier;

    return Container(
      padding: EdgeInsets.symmetric(
        vertical: ResponsiveHelper.hp(context, 1.3),
      ),
      decoration: BoxDecoration(
        border: Border(
          bottom: BorderSide(
            color: tier == 'gold'
                ? Colors.transparent
                : const Color(0xFFEDEDED),
          ),
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 28,
                height: 28,
                decoration: BoxDecoration(
                  color: accent.withOpacity(0.14),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.workspace_premium_rounded,
                  color: accent,
                  size: 16,
                ),
              ),
              const SizedBox(width: 11),
              Text(
                getMemberTierLabel(tier),
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13.5),
                  fontWeight: FontWeight.w700,
                ),
              ),
              if (isActive) ...[
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: accent.withOpacity(0.12),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    'Tier kamu',
                    style: TextStyle(
                      color: accent,
                      fontSize: ResponsiveHelper.sp(context, 10),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              description,
              textAlign: TextAlign.right,
              style: TextStyle(
                color: Colors.grey.shade600,
                fontSize: ResponsiveHelper.sp(context, 11.5),
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildUpgradeCard(BuildContext context) {
    return GestureDetector(
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const CustomerServicePage()),
      ),
      child: _card(
        context,
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                color: const Color(0xFFE8F5E9),
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(
                Icons.headset_mic_rounded,
                color: Color(0xFF2A8A26),
                size: 22,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Ingin naik tier?',
                    style: TextStyle(
                      fontSize: ResponsiveHelper.sp(context, 13.5),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    'Hubungi Customer Service Trolia',
                    style: TextStyle(
                      color: Colors.grey.shade600,
                      fontSize: ResponsiveHelper.sp(context, 11.5),
                    ),
                  ),
                ],
              ),
            ),
            Icon(Icons.chevron_right_rounded, color: Colors.grey.shade400),
          ],
        ),
      ),
    );
  }

  Widget _card(BuildContext context, {required Widget child}) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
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
      child: child,
    );
  }

  Widget _sectionTitle(BuildContext context, String title) {
    return Text(
      title,
      style: TextStyle(
        fontSize: ResponsiveHelper.sp(context, 14),
        fontWeight: FontWeight.w800,
      ),
    );
  }

  Widget _sectionHeader(BuildContext context, IconData icon, String title) {
    return Row(
      children: [
        Container(
          width: 30,
          height: 30,
          decoration: BoxDecoration(
            color: const Color(0xFFE8F5E9),
            borderRadius: BorderRadius.circular(9),
          ),
          child: Icon(icon, color: const Color(0xFF2A8A26), size: 17),
        ),
        const SizedBox(width: 9),
        _sectionTitle(context, title),
      ],
    );
  }
}
