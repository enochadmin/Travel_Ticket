import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/eec_brand_logo.dart';

/// Opening splash screen implementing the refined "Architectural Assembly"
/// animation for EEC TravelPass (total duration: 2500ms).
class EecSplashScreen extends StatefulWidget {
  static const String _subtitleText = 'Ethiopian Engineering Corporation';

  final VoidCallback? onComplete;
  final Duration duration;

  const EecSplashScreen({
    super.key,
    this.onComplete,
    this.duration = const Duration(milliseconds: 2500),
  });

  @override
  State<EecSplashScreen> createState() => _EecSplashScreenState();
}

class _EecSplashScreenState extends State<EecSplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: widget.duration,
    );
    _controller.addStatusListener((status) {
      if (status == AnimationStatus.completed) {
        widget.onComplete?.call();
      }
    });
    _controller.forward();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  double _interval(double startMs, double endMs, Curve curve) {
    final totalMs = widget.duration.inMilliseconds.toDouble();
    final begin = (startMs / totalMs).clamp(0.0, 1.0);
    final end = (endMs / totalMs).clamp(begin, 1.0);
    return Interval(begin, end, curve: curve).transform(_controller.value);
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColors = isDark
        ? const [Color(0xFF061820), Color(0xFF0A242D), Color(0xFF071920)]
        : const [Color(0xFFF4FBFB), Color(0xFFEDF8F9), Color(0xFFD3EEF0)];
    final wordmarkColors = isDark
        ? const [Color(0xFFFFFFFF), Color(0xFFE6F9FC), Color(0xFFBAEEF5)]
        : const [Color(0xFF0B6270), Color(0xFF084C57), Color(0xFF053841)];
    final subtitleColor =
        isDark ? const Color(0xDBE2F6F9) : EecColors.deepTealLight;
    final travelPassColor =
        isDark ? const Color(0xFF7DD3FC) : EecColors.deepTeal;
    final gridColor = isDark
        ? const Color(0xFF38BDF8).withValues(alpha: 0.11)
        : const Color(0xFF0D97A1).withValues(alpha: 0.14);
    final auraColor = isDark
        ? const Color(0xFF22C1D6).withValues(alpha: 0.24)
        : const Color(0xFF22C1D6).withValues(alpha: 0.20);

    return Scaffold(
      body: AnimatedContainer(
        duration: const Duration(milliseconds: 220),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: bgColors,
          ),
        ),
        child: AnimatedBuilder(
          animation: _controller,
          builder: (context, _) {
            final gridT = _interval(0, 650, Curves.easeOutCubic);
            final spineT = _interval(260, 780, Curves.easeOutCubic);
            final barProgress = <double>[
              _interval(500, 920, Curves.easeOutBack),
              _interval(588, 1008, Curves.easeOutBack),
              _interval(676, 1096, Curves.easeOutBack),
              _interval(764, 1184, Curves.easeOutBack),
              _interval(852, 1272, Curves.easeOutBack),
              _interval(940, 1360, Curves.easeOutBack),
            ];
            final wordT = _interval(1040, 1760, Curves.easeInOut);
            final lineT = _interval(1400, 1840, Curves.easeOutCubic);
            final subT = _interval(1460, 2080, Curves.linear);
            final sheenT = _interval(1620, 2260, Curves.easeInOut);
            final tpT = _interval(1940, 2340, Curves.easeOutCubic);
            final visibleChars =
                (EecSplashScreen._subtitleText.length * subT).round().clamp(
                      0,
                      EecSplashScreen._subtitleText.length,
                    );
            final shownSubtitle =
                EecSplashScreen._subtitleText.substring(0, visibleChars);
            final hiddenSubtitle =
                EecSplashScreen._subtitleText.substring(visibleChars);

            return Stack(
              fit: StackFit.expand,
              children: [
                // Blueprint grid with gentle opening zoom-settle
                Opacity(
                  opacity: gridT,
                  child: Transform.scale(
                    scale: 1.05 - (0.05 * gridT),
                    child: CustomPaint(
                      painter: BlueprintGridPainter(lineColor: gridColor),
                    ),
                  ),
                ),

                // Soft radial cyan aura
                DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: RadialGradient(
                      center: const Alignment(0, -0.10),
                      radius: 0.72,
                      colors: [
                        auraColor.withValues(alpha: auraColor.a * gridT),
                        Colors.transparent,
                      ],
                    ),
                  ),
                ),

                // Centered logo + text assembly
                SafeArea(
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 28),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          // Assembled EEC lockup with single diagonal sheen sweep
                          Stack(
                            clipBehavior: Clip.hardEdge,
                            alignment: Alignment.center,
                            children: [
                              FittedBox(
                                fit: BoxFit.scaleDown,
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  crossAxisAlignment: CrossAxisAlignment.center,
                                  children: [
                                    SizedBox(
                                      width: 78,
                                      height: 82,
                                      child: CustomPaint(
                                        painter: _AnimatedEecEmblemPainter(
                                          spineProgress: spineT,
                                          barProgress: barProgress,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Opacity(
                                      opacity: wordT.clamp(0.0, 1.0),
                                      child: ShaderMask(
                                        blendMode: BlendMode.srcIn,
                                        shaderCallback: (bounds) =>
                                            LinearGradient(
                                          begin: Alignment.topLeft,
                                          end: Alignment.bottomRight,
                                          colors: wordmarkColors,
                                        ).createShader(bounds),
                                        child: const Text(
                                          'EEC',
                                          style: TextStyle(
                                            fontFamily: AppTheme.fontFamily,
                                            fontSize: 68,
                                            fontWeight: FontWeight.w800,
                                            letterSpacing: -2.4,
                                            height: 1.0,
                                            color: Colors.white,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              if (sheenT > 0 && sheenT < 1)
                                Positioned.fill(
                                  child: IgnorePointer(
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(12),
                                      child: DecoratedBox(
                                        decoration: BoxDecoration(
                                          gradient: LinearGradient(
                                            begin: Alignment(-2.6 + (5.2 * sheenT), -0.45),
                                            end: Alignment(-1.6 + (5.2 * sheenT), 0.45),
                                            colors: [
                                              Colors.white.withValues(alpha: 0),
                                              (isDark
                                                      ? const Color(0xFFA5F3FC)
                                                      : Colors.white)
                                                  .withValues(
                                                alpha: isDark ? 0.34 : 0.62,
                                              ),
                                              Colors.white.withValues(alpha: 0),
                                            ],
                                            stops: const [0.0, 0.5, 1.0],
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                            ],
                          ),

                          const SizedBox(height: 10),

                          // Expanding cyan divider
                          Transform.scale(
                            scaleX: lineT,
                            child: Opacity(
                              opacity: lineT.clamp(0.0, 1.0),
                              child: Container(
                                width: 84,
                                height: 2,
                                decoration: BoxDecoration(
                                  borderRadius: BorderRadius.circular(2),
                                  gradient: const LinearGradient(
                                    colors: [
                                      Colors.transparent,
                                      Color(0xFF22C1D6),
                                      Colors.transparent,
                                    ],
                                  ),
                                ),
                              ),
                            ),
                          ),

                          const SizedBox(height: 16),

                          // Organization title written fast letter by letter
                          // (remaining characters stay transparent to keep the line centered)
                          Text.rich(
                            TextSpan(
                              style: TextStyle(
                                fontFamily: AppTheme.fontFamily,
                                fontSize: 13.5,
                                fontWeight: FontWeight.w600,
                                letterSpacing: 0.1,
                              ),
                              children: [
                                TextSpan(
                                  text: shownSubtitle,
                                  style: TextStyle(color: subtitleColor),
                                ),
                                TextSpan(
                                  text: hiddenSubtitle,
                                  style: const TextStyle(color: Colors.transparent),
                                ),
                              ],
                            ),
                            textAlign: TextAlign.center,
                          ),

                          const SizedBox(height: 14),

                          // Clean plain TravelPass text (no pill or dot)
                          Opacity(
                            opacity: tpT.clamp(0.0, 1.0),
                            child: Transform.translate(
                              offset: Offset(0, 12 * (1 - tpT)),
                              child: Text(
                                'TRAVELPASS',
                                textAlign: TextAlign.center,
                                style: TextStyle(
                                  fontFamily: AppTheme.fontFamily,
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 1.8,
                                  color: travelPassColor,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _AnimatedEecEmblemPainter extends CustomPainter {
  final double spineProgress;
  final List<double> barProgress;

  const _AnimatedEecEmblemPainter({
    required this.spineProgress,
    required this.barProgress,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final sx = size.width / 150;
    final sy = size.height / 156;
    canvas.save();
    canvas.scale(sx, sy);

    final shader = const LinearGradient(
      begin: Alignment.topLeft,
      end: Alignment.bottomRight,
      colors: [
        Color(0xFF22C1D6),
        Color(0xFF00A8C6),
        Color(0xFF088A9E),
      ],
    ).createShader(const Rect.fromLTWH(20, 14, 110, 130));

    // Vertical spine growing upward from baseline
    if (spineProgress > 0) {
      final spinePaint = Paint()
        ..shader = shader
        ..color = Colors.white.withValues(alpha: spineProgress.clamp(0.0, 1.0));
      const fullSpine = Rect.fromLTWH(64, 14, 22, 130);
      final h = fullSpine.height * spineProgress.clamp(0.0, 1.04);
      final rect = Rect.fromLTWH(
        fullSpine.left,
        fullSpine.bottom - h,
        fullSpine.width,
        h,
      );
      canvas.drawRRect(
        RRect.fromRectAndRadius(rect, const Radius.circular(4)),
        spinePaint,
      );
    }

    // 6-tier staggered horizontal bars alternating right / left
    const bars = [
      (rect: Rect.fromLTWH(64, 14, 66, 20), fromLeft: true),
      (rect: Rect.fromLTWH(20, 36, 66, 20), fromLeft: false),
      (rect: Rect.fromLTWH(64, 58, 66, 20), fromLeft: true),
      (rect: Rect.fromLTWH(20, 80, 66, 20), fromLeft: false),
      (rect: Rect.fromLTWH(64, 102, 66, 20), fromLeft: true),
      (rect: Rect.fromLTWH(20, 124, 66, 20), fromLeft: false),
    ];

    for (var i = 0; i < bars.length; i++) {
      final p = barProgress[i];
      if (p <= 0) continue;
      final clampedOpacity = (p * 1.4).clamp(0.0, 1.0);
      final scaleX = p.clamp(0.0, 1.045);
      final bar = bars[i];
      final w = bar.rect.width * scaleX;
      final rect = bar.fromLeft
          ? Rect.fromLTWH(bar.rect.left, bar.rect.top, w, bar.rect.height)
          : Rect.fromLTWH(bar.rect.right - w, bar.rect.top, w, bar.rect.height);

      final barPaint = Paint()
        ..shader = shader
        ..color = Colors.white.withValues(alpha: clampedOpacity);
      canvas.drawRRect(
        RRect.fromRectAndRadius(rect, const Radius.circular(4.5)),
        barPaint,
      );
    }

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _AnimatedEecEmblemPainter oldDelegate) =>
      oldDelegate.spineProgress != spineProgress ||
      oldDelegate.barProgress != barProgress;
}
