import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

class StatusBadge extends StatelessWidget {
  final String status;
  final bool isArchived;

  const StatusBadge({
    super.key,
    required this.status,
    this.isArchived = false,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final config = _resolve(status, isArchived, isDark);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: config.background,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: config.border),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(config.icon, size: 13, color: config.foreground),
          const SizedBox(width: 5),
          Text(
            config.label,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: config.foreground,
            ),
          ),
        ],
      ),
    );
  }

  static _StatusStyle _resolve(String status, bool isArchived, bool isDark) {
    if (status == 'approved' && isArchived) {
      return _StatusStyle(
        label: 'Booked / Archived',
        icon: Icons.inventory_2_outlined,
        foreground: isDark ? const Color(0xFF67E8F9) : EecColors.deepTeal,
        background: isDark ? EecColors.deepTealDark.withValues(alpha: 0.7) : const Color(0xFFE0F7FA),
        border: isDark ? EecColors.cyanDark : const Color(0xFF80DEEA),
      );
    }

    switch (status) {
      case 'pending_pm':
        return _StatusStyle(
          label: 'Pending PM',
          icon: Icons.schedule,
          foreground: isDark ? const Color(0xFFFCD34D) : const Color(0xFF92400E),
          background: isDark ? const Color(0xFF451A03).withValues(alpha: 0.6) : const Color(0xFFFEF3C7),
          border: isDark ? const Color(0xFF92400E) : const Color(0xFFFDE68A),
        );
      case 'pending_commercial':
      case 'pending_hod':
        return _StatusStyle(
          label: 'Pending CM',
          icon: Icons.verified_user_outlined,
          foreground: isDark ? const Color(0xFFC4B5FD) : const Color(0xFF5B21B6),
          background: isDark ? const Color(0xFF2E1065).withValues(alpha: 0.6) : const Color(0xFFF3E8FF),
          border: isDark ? const Color(0xFF6D28D9) : const Color(0xFFDDD6FE),
        );
      case 'pending_ceo':
        return _StatusStyle(
          label: 'Pending CEO',
          icon: Icons.public,
          foreground: isDark ? const Color(0xFF67E8F9) : EecColors.deepTeal,
          background: isDark ? const Color(0xFF083344).withValues(alpha: 0.65) : const Color(0xFFCFFAFE),
          border: isDark ? EecColors.cyanDark : const Color(0xFFA5F3FC),
        );
      case 'approved':
        return _StatusStyle(
          label: 'Approved',
          icon: Icons.check_circle_outline,
          foreground: isDark ? const Color(0xFF6EE7B7) : const Color(0xFF065F46),
          background: isDark ? const Color(0xFF022C22).withValues(alpha: 0.65) : const Color(0xFFD1FAE5),
          border: isDark ? const Color(0xFF047857) : const Color(0xFFA7F3D0),
        );
      case 'rejected':
        return _StatusStyle(
          label: 'Rejected',
          icon: Icons.cancel_outlined,
          foreground: isDark ? const Color(0xFFFDA4AF) : const Color(0xFF9F1239),
          background: isDark ? const Color(0xFF4C0519).withValues(alpha: 0.65) : const Color(0xFFFFE4E6),
          border: isDark ? const Color(0xFFBE123C) : const Color(0xFFFECDD3),
        );
      default:
        return _StatusStyle(
          label: status,
          icon: Icons.info_outline,
          foreground: isDark ? EecColors.darkText : EecColors.lightText,
          background: isDark ? EecColors.darkSurface : const Color(0xFFF1F5F9),
          border: isDark ? EecColors.darkBorder : EecColors.lightBorder,
        );
    }
  }
}

class _StatusStyle {
  final String label;
  final IconData icon;
  final Color foreground;
  final Color background;
  final Color border;

  const _StatusStyle({
    required this.label,
    required this.icon,
    required this.foreground,
    required this.background,
    required this.border,
  });
}

class CategoryChip extends StatelessWidget {
  final bool isOnBehalf;

  const CategoryChip({super.key, required this.isOnBehalf});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    if (isOnBehalf) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF451A03).withValues(alpha: 0.65) : const Color(0xFFFEF3C7),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(
            color: isDark ? const Color(0xFFB45309) : const Color(0xFFFCD34D),
          ),
        ),
        child: Text(
          'On Behalf',
          style: TextStyle(
            fontSize: 10,
            fontWeight: FontWeight.w700,
            color: isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: isDark ? EecColors.deepTealDark.withValues(alpha: 0.7) : const Color(0xFFE6F7F9),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        'For Self',
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: isDark ? const Color(0xFF67E8F9) : EecColors.deepTeal,
        ),
      ),
    );
  }
}
