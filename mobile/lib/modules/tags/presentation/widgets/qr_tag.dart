import 'dart:ui' as ui;

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/foundation.dart' show mapEquals;
import 'package:qr/qr.dart';

import '../../../../core/application/platform.dart';
import '../../../../core/presentation/ui.dart';
import '../../domain/designed_tags.dart';
import '../../domain/qr_drawing.dart';
import '../../domain/tag.dart';

/// The colours offered for a code, as the team set them.
List<QrLook> tagColors(Platform platform) {
  final changed = platform.group('tag_colors');
  Object? set(String name, Object? designed) => changed.containsKey(name) ? changed[name] : designed;
  return [
    for (final (at, paint) in tagPaints.indexed)
      QrLook({
        for (final (name, setting) in const [
          ('ink', 'ink'),
          ('paper', 'paper'),
          ('accent', 'accent'),
        ])
          name: set('${setting}_${at + 1}', null) ?? paint[name],
        'ink_2': set('mix_${at + 1}', paint['ink_2']),
      }),
  ];
}

/// The look of a code nobody has designed yet.
QrLook plainLook(Platform platform) => QrLook({...plainTag, ...tagColors(platform).first.raw});

/// A code in the look its owner gave it, ready for a screen or a printer.
class QrTag extends StatefulWidget {
  const QrTag({
    super.key,
    required this.value,
    required this.look,
    required this.name,
    this.icon = 'paw-print',
    this.photo,
    this.bare = false,
  });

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
  final _picture = _Picture();
  final _backdrop = _Picture();

  QrDots _read() {
    final look = widget.look;
    final centered = look.center != 'none';
    // A picture in the middle hides some dots, so the code carries more spare ones.
    final code = QrCode(
      payload: QrPayload.fromString(widget.value),
      errorCorrectLevel: centered ? QrErrorCorrectLevel.high : QrErrorCorrectLevel.quartile,
    );
    final image = QrImage(code);
    return QrDots(
      image.moduleCount,
      (x, y) => image.isDark(y, x),
      center: centered ? centerShares[look.centerSize]! : 0,
    );
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _follow();
  }

  @override
  void didUpdateWidget(QrTag old) {
    super.didUpdateWidget(old);
    if (old.value != widget.value || old.look.center != widget.look.center || old.look.centerSize != widget.look.centerSize) _dots = _read();
    _follow();
  }

  static ImageProvider? _of(String? address) => address == null ? null : CachedNetworkImageProvider(address);

  /// Loads the pictures of the look when there are some.
  void _follow() {
    final look = widget.look;
    void redraw() => mounted ? setState(() {}) : null;
    _picture.follow(context, switch (look.center) {
      'photo' => _of(widget.photo?.small),
      'picture' => _of(look.picture?.small),
      'brand' => _of(context.kernel.platform.picture('mark')?.small) ?? const AssetImage('assets/brand/mark.webp'),
      _ => null,
    }, redraw);
    _backdrop.follow(context, _of(look.backdrop?.url), redraw);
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
              picture: _picture.image,
              backdrop: _backdrop.image,
            ),
          ),
        ),
      ),
    );
  }
}

/// A picture a drawing waits for.
class _Picture {
  ui.Image? image;
  String _address = '';

  void follow(
    BuildContext context,
    ImageProvider? source,
    VoidCallback redraw,
  ) {
    final address = '$source';
    if (address == _address) return;
    _address = address;
    image = null;
    if (source == null) return;
    final stream = source.resolve(createLocalImageConfiguration(context));
    late final ImageStreamListener listener;
    listener = ImageStreamListener((info, _) {
      stream.removeListener(listener);
      if (address != _address) return;
      image = info.image;
      redraw();
    }, onError: (_, _) => stream.removeListener(listener));
    stream.addListener(listener);
  }
}

class _TagPainter extends CustomPainter {
  _TagPainter({
    required this.dots,
    required this.look,
    required this.frame,
    required this.size,
    required this.name,
    required this.symbol,
    required this.picture,
    required this.backdrop,
  });

  final QrDots dots;
  final QrLook look;

  /// The shape around the code. Without it the code stands alone.
  final QrFrame? frame;
  final Size size;
  final String name;
  final String symbol;
  final ui.Image? picture;
  final ui.Image? backdrop;

  static Color _color(String hex) => Shade.parse(hex)!;
  static Paint _fill(Color color) => Paint()..color = color;
  static Paint _line(Paint paint, double width) => paint
    ..style = PaintingStyle.stroke
    ..strokeWidth = width
    ..strokeJoin = StrokeJoin.round
    ..strokeCap = StrokeCap.round;

  /// One colour, or two that run into each other between two points.
  static Paint _paint(String first, String? second, Offset from, Offset to) => second == null
      ? _fill(_color(first))
      : (Paint()
          ..shader = ui.Gradient.linear(from, to, [
            _color(first),
            _color(second),
          ]));

  Paint get _paper => _paint(look.paper, look.secondPaper, Offset.zero, Offset(0, size.height));
  Paint get _accent => _paint(
    look.accent,
    look.secondAccent,
    Offset.zero,
    Offset(size.width, size.height),
  );

  /// The dots of a code with many colours, unless they are thrown over it.
  Paint get _ink {
    final colors = [for (final ink in look.inks) _color(ink)];
    if (colors.length == 1 || look.blend == 'confetti') return _fill(colors.first);
    final side = dots.size.toDouble();
    final stops = [
      for (var at = 0; at < colors.length; at++) at / (colors.length - 1),
    ];
    return Paint()
      ..shader = switch (look.blend) {
        'ring' => ui.Gradient.radial(
          Offset(side / 2, side / 2),
          side * 0.68,
          colors,
          stops,
        ),
        'down' => ui.Gradient.linear(
          Offset.zero,
          Offset(0, side),
          colors,
          stops,
        ),
        'across' => ui.Gradient.linear(
          Offset.zero,
          Offset(side, 0),
          colors,
          stops,
        ),
        _ => ui.Gradient.linear(Offset.zero, Offset(side, side), colors, stops),
      };
  }

  @override
  void paint(Canvas canvas, Size area) {
    canvas.scale(area.width / size.width, area.height / size.height);
    final frame = this.frame;
    final spot = frame?.code ?? (6, 6, 100);
    final edge = frame == null ? (Path()..addRect(Offset.zero & size)) : pathOf(frame.path);
    if (frame != null && look.line == 'thin') {
      canvas
        ..drawPath(edge, _accent)
        ..drawPath(edge, _line(_accent, 7));
    }
    canvas.drawPath(edge, _paper);
    if (frame != null) canvas.drawPath(edge, _line(_paper, 1.5));
    if (backdrop case final picture?) _behind(canvas, picture, edge, spot);
    if (frame != null) {
      if (look.line == 'thick') canvas.drawPath(edge, _line(_accent, 8));
      if (look.line == 'dashed') canvas.drawPath(_dashed(edge), _line(_accent, 3.5));
      for (final (x, y, radius) in frame.holes) {
        canvas
          ..drawCircle(Offset(x, y), radius, _fill(const Color(0xFFFFFFFF)))
          ..drawCircle(
            Offset(x, y),
            radius,
            _line(_fill(_color(look.accent)), 2.5),
          );
      }
      if (frame.ornament case final place? when look.ornament != 'none') {
        _icon(
          canvas,
          tagIcons['ornament']![look.ornament]!,
          place,
          _color(look.accent),
          1.85,
          filled: true,
        );
      }
      _words(canvas, frame);
    }
    _code(canvas, spot);
  }

  /// A picture behind everything. The ground behind the code keeps it readable over any of them.
  void _behind(
    Canvas canvas,
    ui.Image picture,
    Path edge,
    (double, double, double) spot,
  ) {
    canvas
      ..save()
      ..clipPath(edge);
    paintImage(
      canvas: canvas,
      rect: Offset.zero & size,
      image: picture,
      fit: BoxFit.cover,
      filterQuality: FilterQuality.medium,
    );
    canvas
      ..restore()
      ..drawRRect(
        RRect.fromRectAndRadius(
          Rect.fromLTWH(spot.$1 - 6, spot.$2 - 6, spot.$3 + 12, spot.$3 + 12),
          Radius.circular(frame == null ? 0 : 9),
        ),
        _paper..color = _color(look.paper).withValues(alpha: look.veil),
      );
  }

  static const _dash = 8.0;
  static const _gap = 7.0;

  static Path _dashed(Path line) {
    final path = Path();
    for (final part in line.computeMetrics()) {
      for (var at = 0.0; at < part.length; at += _dash + _gap) {
        path.addPath(part.extractPath(at, at + _dash), Offset.zero);
      }
    }
    return path;
  }

  void _icon(
    Canvas canvas,
    String icon,
    (double, double, double) at,
    Color color,
    double stroke, {
    bool filled = false,
  }) {
    canvas
      ..save()
      ..translate(at.$1, at.$2)
      ..scale(at.$3 / 24);
    if (filled) canvas.drawPath(iconPath(icon), _fill(color.withValues(alpha: 0.25)));
    canvas
      ..drawPath(iconPath(icon), _line(_fill(color), stroke))
      ..restore();
  }

  void _words(Canvas canvas, QrFrame frame) {
    final color = _color(look.lettering ?? look.ink);
    for (final line in placeWords(name, look.note, frame.words)) {
      void write(Paint paint) {
        final text = TextPainter(
          text: TextSpan(
            text: line.text,
            style: Letter.strong.copyWith(
              fontSize: line.size,
              fontWeight: FontWeight.w800,
              height: 1,
              foreground: paint,
            ),
          ),
          textDirection: RegExp('[\u0600-\u06FF]').hasMatch(line.text) ? TextDirection.rtl : TextDirection.ltr,
        )..layout();
        text.paint(
          canvas,
          Offset(
            line.x - text.width / 2,
            line.y - text.computeDistanceToActualBaseline(TextBaseline.alphabetic),
          ),
        );
      }

      if (backdrop != null) write(_line(_fill(_color(look.paper)), 3.5));
      write(_fill(color));
    }
  }

  void _code(Canvas canvas, (double x, double y, double side) spot) {
    canvas
      ..save()
      ..translate(spot.$1, spot.$2)
      ..scale(spot.$3 / dots.size);
    final ink = _ink;
    _dots(canvas, ink);
    final eye = look.eye == null ? ink : _fill(_color(look.eye!));
    final pupil = look.pupil == null ? eye : _fill(_color(look.pupil!));
    final (outer, inner) = eyeForms[look.corners]!;
    final heart = _form(pupilForms[look.pupils]!);
    for (final (x, y) in dots.eyes) {
      RRect box(double inset, double side, Radii radii) => RRect.fromRectAndCorners(
        Rect.fromLTWH(x + inset, y + inset, side, side),
        topLeft: Radius.circular(radii.$1),
        topRight: Radius.circular(radii.$2),
        bottomRight: Radius.circular(radii.$3),
        bottomLeft: Radius.circular(radii.$4),
      );
      canvas
        ..drawDRRect(box(0, 7, outer), box(1, 5, inner), eye)
        ..drawPath(
          heart.shift(Offset(x + QrDots.eye / 2, y + QrDots.eye / 2)),
          pupil,
        );
    }
    if (dots.hole > 0) _middle(canvas);
    canvas.restore();
  }

  /// A form around its own middle.
  static Path _form(String form) => pathOf('M0 0$form');

  void _dots(Canvas canvas, Paint ink) {
    final inks = look.inks;
    final thrown = look.blend == 'confetti' && inks.length > 1;
    final layers = [
      for (var at = 0; at < (thrown ? inks.length : 1); at++) Path(),
    ];
    final stamp = dotStamps[look.dots] == null ? null : _form(dotStamps[look.dots]!);
    final standing = look.dots == 'bars';
    final corner = Radius.circular(look.dots == 'square' ? 0 : 0.5);
    for (final (x, y, length) in dots.bars(
      apart: stamp != null || look.dots == 'round',
      standing: standing,
    )) {
      final layer = layers[QrDots.thrown(x, y, layers.length)];
      if (stamp != null) {
        layer.addPath(stamp, Offset(x + 0.5, y + 0.5));
      } else {
        final (wide, tall) = standing ? (1.0, length.toDouble()) : (length.toDouble(), 1.0);
        layer.addRRect(
          RRect.fromRectAndRadius(
            Rect.fromLTWH(x.toDouble(), y.toDouble(), wide, tall),
            corner,
          ),
        );
      }
    }
    for (final (at, layer) in layers.indexed) {
      canvas.drawPath(layer, thrown ? _fill(_color(inks[at])) : ink);
    }
  }

  /// A picture, the animal or a paw, in the units of the code.
  void _middle(Canvas canvas) {
    final (at, side) = (dots.holeAt, dots.hole.toDouble());
    final picture = this.picture;
    if (picture == null) {
      return _icon(
        canvas,
        symbol,
        (at + side * 0.08, at + side * 0.08, side * 0.84),
        _color(look.pupil ?? look.eye ?? look.ink),
        2.2,
      );
    }
    final place = Rect.fromLTWH(
      at + side * 0.04,
      at + side * 0.04,
      side * 0.92,
      side * 0.92,
    );
    canvas.save();
    if (look.hasPhoto) {
      canvas.clipRRect(
        RRect.fromRectAndRadius(
          place,
          Radius.circular(side * (look.centerEdge == 'round' ? 0.46 : 0.18)),
        ),
      );
    }
    paintImage(
      canvas: canvas,
      rect: place,
      image: picture,
      fit: look.hasPhoto ? BoxFit.cover : BoxFit.contain,
      filterQuality: FilterQuality.medium,
    );
    canvas.restore();
  }

  @override
  bool shouldRepaint(_TagPainter old) =>
      old.dots != dots ||
      !mapEquals(old.look.raw, look.raw) ||
      old.frame != frame ||
      old.name != name ||
      old.symbol != symbol ||
      old.picture != picture ||
      old.backdrop != backdrop;
}
