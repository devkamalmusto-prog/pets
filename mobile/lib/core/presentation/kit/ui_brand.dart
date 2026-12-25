import 'package:flutter/widgets.dart';

import '../context.dart';
import 'ui_basics.dart';

/// A picture of the platform itself: its mark, its name, its animals. The team may upload another.
class UiBrand extends StatelessWidget {
  const UiBrand(this.name, {super.key, this.width, this.height}) : _photo = false;

  /// The animals are photos, so they fill their place and keep the face in it.
  const UiBrand.photo(this.name, {super.key, this.width, this.height}) : _photo = true;

  final String name;
  final double? width;
  final double? height;
  final bool _photo;

  @override
  Widget build(BuildContext context) {
    final fit = _photo ? BoxFit.cover : BoxFit.contain;
    return switch (context.kernel.platform.picture(name)) {
      null => Image.asset(
        'assets/brand/${name.replaceAll('_', '-')}.webp',
        width: width,
        height: height,
        fit: fit,
        alignment: _photo ? const Alignment(0, -0.75) : Alignment.center,
        excludeFromSemantics: true,
      ),
      final media => UiPicture(media.url, width: width, height: height, fit: fit),
    };
  }
}
