import '../../../../core/presentation/ui.dart';

/// The coloured ground of the identity card and of every opening picture, with two soft waves.
class Waves extends StatelessWidget {
  const Waves({super.key, required this.color, required this.child, this.radius = 26});

  final Color color;
  final double radius;
  final Widget child;

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: Shade.round(radius),
    child: ColoredBox(
      color: color,
      child: CustomPaint(painter: _WavesPainter(Shade.white.withValues(alpha: 0.07)), child: child),
    ),
  );
}

class _WavesPainter extends CustomPainter {
  const _WavesPainter(this.color);

  final Color color;

  static const _size = Size(800, 316);
  static final _waves = [
    for (final line in const ['M0 214C130 150 250 286 420 236S690 120 800 176V316H0Z', 'M0 270C160 220 300 316 480 282S720 214 800 240V316H0Z']) pathOf(line),
  ];

  @override
  void paint(Canvas canvas, Size size) {
    canvas.scale(size.width / _size.width, size.height / _size.height);
    for (final wave in _waves) {
      canvas.drawPath(wave, Paint()..color = color);
    }
  }

  @override
  bool shouldRepaint(_WavesPainter old) => old.color != color;
}
