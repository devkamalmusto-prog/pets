import 'dart:math';

import 'package:flutter/widgets.dart';

import '../../domain/calendar.dart';
import '../context.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';

typedef TrendPoint = ({String on, double value});

/// One measure over time. Slide along the line to read any point.
class UiTrend extends StatefulWidget {
  const UiTrend({super.key, required this.points, required this.label, required this.format, this.fromZero = false});

  final List<TrendPoint> points;
  final String label;
  final String Function(double value) format;
  final bool fromZero;

  @override
  State<UiTrend> createState() => _UiTrendState();
}

class _UiTrendState extends State<UiTrend> {
  static const _height = 170.0;
  static const _pad = 14.0;

  int? _at;

  List<Offset> _spots(double width) {
    final values = [for (final point in widget.points) point.value];
    final low = widget.fromZero ? 0.0 : values.reduce(min);
    final high = values.reduce(max);
    final spread = high - low;
    final room =
        (spread > 0
            ? spread
            : high > 0
            ? high
            : 1) *
        0.15;
    final floor = widget.fromZero ? 0.0 : max(0, low - room);
    final times = [for (final point in widget.points) Calendar.parse(point.on).millisecondsSinceEpoch];
    final span = max(1, times.last - times.first);
    return [
      for (var i = 0; i < values.length; i++)
        Offset(
          values.length == 1 ? width / 2 : _pad + (times[i] - times.first) / span * (width - _pad * 2),
          _height - _pad - (values[i] - floor) / (high + room - floor) * (_height - _pad * 2),
        ),
    ];
  }

  void _follow(Offset at, List<Offset> spots) {
    var best = 0;
    for (var i = 1; i < spots.length; i++) {
      if ((spots[i].dx - at.dx).abs() < (spots[best].dx - at.dx).abs()) best = i;
    }
    if (best != _at) setState(() => _at = best);
  }

  @override
  Widget build(BuildContext context) {
    if (widget.points.isEmpty) return const SizedBox.shrink();
    final show = context.show;
    final at = min(_at ?? widget.points.length - 1, widget.points.length - 1);
    final now = widget.points[at];
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(color: Shade.page, borderRadius: Shade.round(18)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          Text(widget.label, style: Letter.label),
          Row(
            spacing: 8,
            children: [
              Text(widget.format(now.value), style: Letter.strong),
              Text(show.date(now.on, short: true), style: Letter.tiny),
            ],
          ),
          // Time runs left to right in both languages, as on every chart.
          Semantics(
            label: '${widget.label}: ${widget.format(now.value)}',
            child: LayoutBuilder(
              builder: (_, box) {
                final spots = _spots(box.maxWidth);
                return GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTapDown: (touch) => _follow(touch.localPosition, spots),
                  onHorizontalDragUpdate: (touch) => _follow(touch.localPosition, spots),
                  child: CustomPaint(size: Size(box.maxWidth, _height), painter: _TrendPainter(spots, at)),
                );
              },
            ),
          ),
          Row(
            textDirection: TextDirection.ltr,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(show.date(widget.points.first.on, short: true), style: Letter.tiny),
              if (widget.points.length > 1) Text(show.date(widget.points.last.on, short: true), style: Letter.tiny),
            ],
          ),
        ],
      ),
    );
  }
}

class _TrendPainter extends CustomPainter {
  const _TrendPainter(this.spots, this.at);

  final List<Offset> spots;
  final int at;

  @override
  void paint(Canvas canvas, Size size) {
    final rule = Paint()..color = Shade.line;
    for (var line = 1; line <= 3; line++) {
      final y = size.height * line / 4;
      canvas.drawLine(Offset(0, y), Offset(size.width, y), rule);
    }
    final path = Path()..addPolygon(spots, false);
    final under = Path.from(path)
      ..lineTo(spots.last.dx, size.height)
      ..lineTo(spots.first.dx, size.height)
      ..close();
    canvas
      ..drawPath(under, Paint()..color = Shade.brand.withValues(alpha: 0.08))
      ..drawPath(
        path,
        Paint()
          ..color = Shade.brand
          ..style = PaintingStyle.stroke
          ..strokeWidth = 2.5
          ..strokeJoin = StrokeJoin.round
          ..strokeCap = StrokeCap.round,
      )
      ..drawCircle(spots[at], 8, Paint()..color = Shade.page)
      ..drawCircle(spots[at], 5.5, Paint()..color = Shade.brand);
  }

  @override
  bool shouldRepaint(_TrendPainter old) => old.at != at || old.spots != spots;
}
