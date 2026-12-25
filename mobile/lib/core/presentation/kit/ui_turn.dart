import 'package:flutter/widgets.dart';

import '../theme/letter.dart';
import 'ui_button.dart';

/// A stretch of time with a step to each side: a day, a week, a month.
class UiTurn extends StatelessWidget {
  const UiTurn(this.text, {super.key, required this.before, required this.after, required this.onTurn, this.canBefore = true, this.canAfter = true});

  final String text;

  /// What each side is called when read aloud.
  final String before;
  final String after;

  /// Hears -1 or 1.
  final ValueChanged<int> onTurn;
  final bool canBefore;
  final bool canAfter;

  @override
  Widget build(BuildContext context) => Row(
    spacing: 8,
    children: [
      UiButton.icon('chevron-left', label: before, tone: ButtonTone.soft, onTap: canBefore ? () => onTurn(-1) : null),
      Expanded(
        child: Semantics(
          liveRegion: true,
          child: Text(text, textAlign: TextAlign.center, style: Letter.strong),
        ),
      ),
      UiButton.icon('chevron-right', label: after, tone: ButtonTone.soft, onTap: canAfter ? () => onTurn(1) : null),
    ],
  );
}
