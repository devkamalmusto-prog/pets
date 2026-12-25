import 'dart:math';

import 'package:flutter/widgets.dart';
import 'package:path_parsing/path_parsing.dart';

import '../theme/shade.dart';
import 'shapes.dart';

/// One icon of the platform, painted from Lucide's own lines. An unknown name still shows an animal, never a gap.
class UiIcon extends StatelessWidget {
  const UiIcon(this.name, {super.key, this.size = 24, this.color, this.fill, this.spin = false, this.label});

  final String name;
  final double size;
  final Color? color;

  /// Paints the inside of the lines too.
  final Color? fill;
  final bool spin;

  /// Read aloud where no words stand beside it.
  final String? label;

  /// Arrows point the way people read.
  static const _turning = {'arrow-left', 'arrow-right', 'chevron-left', 'chevron-right'};

  @override
  Widget build(BuildContext context) {
    final paint = CustomPaint(
      size: Size.square(size * Shade.icons),
      painter: _IconPainter(
        iconShapes.containsKey(name) ? name : 'paw-print',
        color ?? DefaultTextStyle.of(context).style.color ?? Shade.ink,
        fill: fill,
        mirrored: _turning.contains(name) && Directionality.of(context) == TextDirection.rtl,
      ),
    );
    final drawn = spin ? _Spin(child: paint) : paint;
    return label == null ? ExcludeSemantics(child: drawn) : Semantics(label: label, child: drawn);
  }
}

/// Paths are read once and shared by every icon of that name.
final _paths = <String, Path>{};

Path iconPath(String name) => _paths[name] ??= pathOf(iconShapes[name]!);

/// Reads a path written the way SVG writes it.
Path pathOf(String data) {
  final proxy = _Pen();
  writeSvgPathDataToPath(data, proxy);
  return proxy.path;
}

class _Pen extends PathProxy {
  final path = Path();

  @override
  void close() => path.close();

  @override
  void cubicTo(double x1, double y1, double x2, double y2, double x3, double y3) => path.cubicTo(x1, y1, x2, y2, x3, y3);

  @override
  void lineTo(double x, double y) => path.lineTo(x, y);

  @override
  void moveTo(double x, double y) => path.moveTo(x, y);
}

class _IconPainter extends CustomPainter {
  const _IconPainter(this.name, this.color, {required this.mirrored, this.fill});

  final String name;
  final Color color;
  final Color? fill;
  final bool mirrored;

  static const _grid = 24.0;
  static const _stroke = 1.85;

  @override
  void paint(Canvas canvas, Size size) {
    final scale = size.width / _grid;
    if (mirrored) canvas.translate(size.width, 0);
    canvas.scale(mirrored ? -scale : scale, scale);
    if (fill != null) canvas.drawPath(iconPath(name), Paint()..color = fill!);
    canvas.drawPath(
      iconPath(name),
      Paint()
        ..color = color
        ..style = PaintingStyle.stroke
        ..strokeWidth = _stroke
        ..strokeCap = StrokeCap.round
        ..strokeJoin = StrokeJoin.round,
    );
  }

  @override
  bool shouldRepaint(_IconPainter old) => old.name != name || old.color != color || old.fill != fill || old.mirrored != mirrored;
}

class _Spin extends StatefulWidget {
  const _Spin({required this.child});

  final Widget child;

  @override
  State<_Spin> createState() => _SpinState();
}

class _SpinState extends State<_Spin> with SingleTickerProviderStateMixin {
  late final _turn = AnimationController(vsync: this, duration: const Duration(milliseconds: 900))..repeat();

  @override
  void dispose() {
    _turn.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => RepaintBoundary(
    child: AnimatedBuilder(
      animation: _turn,
      builder: (_, child) => Transform.rotate(angle: _turn.value * 2 * pi, child: child),
      child: widget.child,
    ),
  );
}
