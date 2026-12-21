import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

class EecEmblemMark extends StatelessWidget {
  final double size;

  const EecEmblemMark({super.key, this.size = 44});

  @override
  Widget build(BuildContext context) {
    return CustomPaint(
      size: Size(size, size),
      painter: _EecEmblemPainter(),
    );
  }
}

class _EecEmblemPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final sx = size.width / 150;
    final sy = size.height / 156;
    canvas.scale(sx, sy);

    final shader = const LinearGradient(
      begin: Alignment.topLeft,
      end: Alignment.bottomRight,
      colors: [
        EecColors.cyanBright,
        EecColors.cyanPrimary,
        EecColors.cyanDark,
      ],
    ).createShader(const Rect.fromLTWH(20, 14, 110, 130));

    final paint = Paint()..shader = shader;

    // Vertical spine
    canvas.drawRRect(
      RRect.fromRectAndRadius(const Rect.fromLTWH(64, 14, 22, 130), const Radius.circular(4)),
      paint,
    );

    // 6-tier staggered horizontal bars
    const rects = [
      Rect.fromLTWH(64, 14, 66, 20),
      Rect.fromLTWH(20, 36, 66, 20),
      Rect.fromLTWH(64, 58, 66, 20),
      Rect.fromLTWH(20, 80, 66, 20),
      Rect.fromLTWH(64, 102, 66, 20),
      Rect.fromLTWH(20, 124, 66, 20),
    ];

    for (final rect in rects) {
      canvas.drawRRect(
        RRect.fromRectAndRadius(rect, const Radius.circular(4.5)),
        paint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class EecBrandHeader extends StatelessWidget {
  final String subtitle;

  const EecBrandHeader({
    super.key,
    this.subtitle = 'Ethiopian Engineering Corporation · TravelPass',
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            const EecEmblemMark(size: 56),
            const SizedBox(width: 10),
            Text(
              'EEC',
              style: TextStyle(
                fontSize: 40,
                fontWeight: FontWeight.w700,
                letterSpacing: -1.2,
                height: 1.0,
                color: isDark ? Colors.white : EecColors.deepTeal,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        Text(
          subtitle,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: isDark ? EecColors.darkMuted : EecColors.deepTealLight,
          ),
        ),
      ],
    );
  }
}

class BlueprintGridPainter extends CustomPainter {
  final Color lineColor;

  const BlueprintGridPainter({required this.lineColor});

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = lineColor
      ..strokeWidth = 0.75;

    const step = 42.0;
    for (double x = 0; x <= size.width; x += step) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), paint);
    }
    for (double y = 0; y <= size.height; y += step) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), paint);
    }
  }

  @override
  bool shouldRepaint(covariant BlueprintGridPainter oldDelegate) =>
      oldDelegate.lineColor != lineColor;
}
