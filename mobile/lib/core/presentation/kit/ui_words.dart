import 'package:flutter/widgets.dart';

import '../theme/letter.dart';

/// Words someone wrote. English reads left to right on an Arabic page, and Arabic the other way on an English one.
class UiWords extends StatelessWidget {
  const UiWords(this.text, {super.key, this.style, this.lines});

  final String text;
  final TextStyle? style;

  /// Longer words end in three dots.
  final int? lines;

  static final _letter = RegExp('[A-Za-z\u00C0-\u024F]|([\u0590-\u08FF\uFB1D-\uFEFC])');

  /// The first letter decides, as in a browser. Numbers alone follow the page.
  static TextDirection? directionOf(String text) {
    final first = _letter.firstMatch(text);
    return first == null
        ? null
        : first[1] == null
        ? TextDirection.ltr
        : TextDirection.rtl;
  }

  /// Starts at the same side as the rest of the page.
  static TextAlign alignOf(BuildContext context, TextDirection? direction) => direction == null || direction == Directionality.of(context) ? TextAlign.start : TextAlign.end;

  @override
  Widget build(BuildContext context) {
    final direction = directionOf(text);
    return Text(
      text,
      style: style ?? Letter.body,
      maxLines: lines,
      overflow: lines == null ? null : TextOverflow.ellipsis,
      textDirection: direction,
      textAlign: alignOf(context, direction),
    );
  }
}
