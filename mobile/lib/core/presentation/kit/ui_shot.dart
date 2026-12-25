import 'dart:ui' as ui;

import 'package:flutter/rendering.dart' show RenderRepaintBoundary;
import 'package:flutter/widgets.dart';

import '../../application/gateway.dart';
import '../context.dart';

/// Turns what it shows into a picture sharp enough for a printer, and hands it to the phone to save, send or print.
class UiShot extends StatefulWidget {
  const UiShot({required super.key, required this.child});

  final Widget child;

  @override
  State<UiShot> createState() => UiShotState();
}

class UiShotState extends State<UiShot> {
  final _edge = GlobalKey();

  static const _dotsPerMillimetre = 600 / 25.4;

  Future<void> share(String name, {required double millimetres}) async {
    final device = context.kernel.device;
    final drawn = _edge.currentContext!.findRenderObject()! as RenderRepaintBoundary;
    final image = await drawn.toImage(pixelRatio: millimetres * _dotsPerMillimetre / drawn.size.width);
    final bytes = await image.toByteData(format: ui.ImageByteFormat.png);
    image.dispose();
    await device.share(
      name,
      file: FileToSend(name: '$name.png', bytes: bytes!.buffer.asUint8List(), mime: 'image/png'),
    );
  }

  @override
  Widget build(BuildContext context) => RepaintBoundary(key: _edge, child: widget.child);
}
