import 'dart:ui' as ui;

import 'package:cached_network_image/cached_network_image.dart';
import 'package:qr/qr.dart';

import '../../../../core/application/platform.dart';
import '../../../../core/presentation/ui.dart';
import '../../domain/qr_drawing.dart';
import '../../domain/tag.dart';

/// The colours offered for a code, as the team set them: ink, paper, accent.
List<QrLook> tagColors(Platform platform) {
  final changed = platform.group('tag_colors');
  return [
    for (final (at, (ink, paper, accent)) in QrLook.colors.indexed)
      QrLook({'ink': changed['ink_${at + 1}'] ?? ink, 'paper': changed['paper_${at + 1}'] ?? paper, 'accent': changed['accent_${at + 1}'] ?? accent}),
  ];
}

/// The look of a code nobody has designed yet.
QrLook plainLook(Platform platform) => tagColors(platform).first;

/// A code in the look its owner gave it, ready for a screen or a printer.
class QrTag extends StatefulWidget {
  const QrTag({super.key, required this.value, required this.look, required this.name, this.icon = 'paw-print', this.photo, this.bare = false});

  final String value;
  final QrLook look;
  final String name;
  final String icon;
  final Media? photo;

  /// Shows the code alone, without the shape and the words around it.
  final bool bare;

  @override
  State<QrTag> createState() => _QrTagState();
}

class _QrTagState extends State<QrTag> {
  static const _bareSide = 112.0;

  late QrDots _dots = _read();
  ui.Image? _picture;
  String? _address;

  QrDots _read() {
    final centered = widget.look.center != 'none';
    // A picture in the middle hides some dots, so the code carries more spare ones.
    final code = QrCode(payload: QrPayload.fromString(widget.value), errorCorrectLevel: centered ? QrErrorCorrectLevel.high : QrErrorCorrectLevel.quartile);
    final image = QrImage(code);
    return QrDots(image.moduleCount, (x, y) => image.isDark(y, x), centered: centered);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _follow();
  }

  @override
  void didUpdateWidget(QrTag old) {
    super.didUpdateWidget(old);
    if (old.value != widget.value || old.look.center != widget.look.center) _dots = _read();
    _follow();
  }

  /// Loads the picture of the middle when there is one.
  void _follow() {
    final ImageProvider? source = switch (widget.look.center) {
      'photo' when widget.photo != null => CachedNetworkImageProvider(widget.photo!.small),
      'brand' => switch (context.kernel.platform.picture('mark')) {
        null => const AssetImage('assets/brand/mark.webp'),
        final media => CachedNetworkImageProvider(media.small),
      },
      _ => null,
    };
    final address = '$source';
    if (address == _address) return;
    _address = address;
    _picture = null;
    if (source == null) return;
    final stream = source.resolve(createLocalImageConfiguration(context));
    late final ImageStreamListener listener;
    listener = ImageStreamListener((info, _) {
      stream.removeListener(listener);
      if (mounted && address == _address) setState(() => _picture = info.image);
    }, onError: (_, _) => stream.removeListener(listener));
    stream.addListener(listener);
  }

  @override
  Widget build(BuildContext context) {
    final frame = qrFrames[widget.look.shape] ?? qrFrames['card']!;
    final (width, height) = widget.bare ? (_bareSide, _bareSide) : (frame.width, frame.height);
    return Semantics(
      image: true,
      label: context.t('tag.alt', {'name': widget.name}),
      child: AspectRatio(
        aspectRatio: width / height,
        child: RepaintBoundary(
          child: CustomPaint(
            painter: _TagPainter(
              dots: _dots,
              look: widget.look,
              frame: widget.bare ? null : frame,
              size: Size(width, height),
              name: widget.look.caption ?? widget.name,
              symbol: widget.look.center == 'species' ? widget.icon : 'paw-print',
              picture: _picture,
            ),
          ),
        ),
      ),
    );
  }
}

class _TagPainter extends CustomPainter {
  _TagPainter({required this.dots, required this.look, required this.frame, required this.size, required this.name, required this.symbol, required this.picture});

  final QrDots dots;
  final QrLook look;
  final QrFrame? frame;
  final Size size;
  final String name;
  final String symbol;
  final ui.Image? picture;

  Color get _ink => Shade.parse(look.ink)!;
  Color get _paper => Shade.parse(look.paper)!;
  Color get _accent => Shade.parse(look.accent)!;

  static Paint _fill(Color color) => Paint()..color = color;
  static Paint _line(Color color, double width) => Paint()
    ..color = color
    ..style = PaintingStyle.stroke
    ..strokeWidth = width
    ..strokeJoin = StrokeJoin.round
    ..strokeCap = StrokeCap.round;

  @override
  void paint(Canvas canvas, Size area) {
    canvas.scale(area.width / size.width, area.height / size.height);
    final frame = this.frame;
    if (frame == null) {
      canvas
        ..drawRect(Offset.zero & size, _fill(_paper))
        ..translate(6, 6);
      _code(canvas, (0, 0, 100));
      return;
    }
    final shape = pathOf(frame.path);
    canvas
      ..drawPath(shape, _fill(_accent))
      ..drawPath(shape, _line(_accent, 7))
      ..drawPath(shape, _fill(_paper));
    for (final (x, y, radius) in frame.holes) {
      canvas
        ..drawCircle(Offset(x, y), radius, _fill(const Color(0xFFFFFFFF)))
        ..drawCircle(Offset(x, y), radius, _line(_accent, 2.5));
    }
    if (frame.paw case final paw?) _icon(canvas, 'paw-print', paw, _accent, 1.85, filled: true);
    _words(canvas, frame);
    _code(canvas, frame.code);
  }

  void _icon(Canvas canvas, String icon, (double, double, double) at, Color color, double stroke, {bool filled = false}) {
    canvas
      ..save()
      ..translate(at.$1, at.$2)
      ..scale(at.$3 / 24);
    if (filled) canvas.drawPath(iconPath(icon), _fill(color.withValues(alpha: 0.25)));
    canvas
      ..drawPath(iconPath(icon), _line(color, stroke))
      ..restore();
  }

  void _words(Canvas canvas, QrFrame frame) {
    final (x, y, _, _, most) = frame.words;
    final fitted = fitWords(name, frame.words);
    for (final (index, line) in fitted.lines.indexed) {
      final text = TextPainter(
        text: TextSpan(text: line, style: Letter.strong.copyWith(fontSize: fitted.size, fontWeight: FontWeight.w800, color: _ink, height: 1)),
        textDirection: RegExp('[\u0600-\u06FF]').hasMatch(line) ? TextDirection.rtl : TextDirection.ltr,
      )..layout();
      final base = y + (most > 1 ? (index - (fitted.lines.length - 1) / 2) * fitted.size * 1.25 + fitted.size * 0.3 : 0);
      text.paint(canvas, Offset(x - text.width / 2, base - text.computeDistanceToActualBaseline(TextBaseline.alphabetic)));
    }
  }

  void _code(Canvas canvas, (double x, double y, double side) spot) {
    final unit = spot.$3 / dots.size;
    canvas
      ..save()
      ..translate(spot.$1, spot.$2)
      ..scale(unit);
    _dots(canvas);
    final (round, heart) = switch (look.corners) { 'square' => (0.0, 0.0), 'soft' => (2.0, 0.9), _ => (3.5, 1.5) };
    for (final (x, y) in dots.eyes) {
      RRect box(double inset, double side, double radius) => RRect.fromRectAndRadius(Rect.fromLTWH(x + inset, y + inset, side, side), Radius.circular(radius));
      canvas
        ..drawDRRect(box(0, 7, round), box(1, 5, round > 1 ? round - 1 : 0), _fill(_ink))
        ..drawRRect(box(2, 3, heart), _fill(_ink));
    }
    if (dots.hole > 0) _middle(canvas);
    canvas.restore();
  }

  void _dots(Canvas canvas) {
    final path = Path();
    switch (look.dots) {
      case 'diamond':
        for (final (x, y, _) in dots.bars(apart: true)) {
          path.addPolygon([Offset(x + 0.5, y - 0.06), Offset(x + 1.06, y + 0.5), Offset(x + 0.5, y + 1.06), Offset(x - 0.06, y + 0.5)], true);
        }
      case final kind:
        final corner = Radius.circular(kind == 'square' ? 0 : 0.5);
        for (final (x, y, length) in dots.bars(apart: kind == 'round')) {
          path.addRRect(RRect.fromRectAndRadius(Rect.fromLTWH(x.toDouble(), y.toDouble(), length.toDouble(), 1), corner));
        }
    }
    canvas.drawPath(path, _fill(_ink));
  }

  /// A picture, the animal or a paw, in the units of the code.
  void _middle(Canvas canvas) {
    final (at, side) = (dots.holeAt, dots.hole.toDouble());
    final picture = this.picture;
    if (picture == null) return _icon(canvas, symbol, (at + side * 0.08, at + side * 0.08, side * 0.84), _ink, 2.2);
    final place = Rect.fromLTWH(at + side * 0.04, at + side * 0.04, side * 0.92, side * 0.92);
    canvas.save();
    if (look.center == 'photo') canvas.clipPath(Path()..addOval(place));
    paintImage(canvas: canvas, rect: place, image: picture, fit: look.center == 'photo' ? BoxFit.cover : BoxFit.contain, filterQuality: FilterQuality.medium);
    canvas.restore();
  }

  @override
  bool shouldRepaint(_TagPainter old) => old.dots != dots || old.look.raw != look.raw || old.frame != frame || old.name != name || old.symbol != symbol || old.picture != picture;
}
