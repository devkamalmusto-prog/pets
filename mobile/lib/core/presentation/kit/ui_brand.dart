import 'package:flutter/widgets.dart';

import '../context.dart';
import 'ui_basics.dart';

/// A picture of the platform itself: its mark, its name, its animals. The team may upload another.
class UiBrand extends StatelessWidget {
  const UiBrand(this.name, {super.key, this.width, this.height});

  final String name;
  final double? width;
  final double? height;

  @override
  Widget build(BuildContext context) => switch (context.kernel.platform.picture(name)) {
    null => Image.asset('assets/brand/${name.replaceAll('_', '-')}.webp', width: width, height: height, fit: BoxFit.contain, excludeFromSemantics: true),
    final media => UiPicture(media.url, width: width, height: height, fit: BoxFit.contain),
  };
}
