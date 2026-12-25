import 'package:flutter/widgets.dart';

import 'ui_basics.dart';
import 'ui_button.dart';
import 'ui_tap.dart';

/// A button that turns a list over to its other side: what is past, what was deleted.
class UiFlip extends StatefulWidget {
  const UiFlip({super.key, required this.label, required this.icon, required this.builder, this.actions = const [], this.start = false});

  final String label;
  final String icon;
  final bool start;

  /// Stand beside the button, such as adding a new row.
  final List<Widget> actions;
  final Widget Function(BuildContext context, bool turned) builder;

  @override
  State<UiFlip> createState() => _UiFlipState();
}

class _UiFlipState extends State<UiFlip> {
  late bool _turned = widget.start;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 14,
    children: [
      UiWrap([
        ...widget.actions,
        Toggled(
          _turned,
          child: UiButton(widget.label, icon: widget.icon, tone: _turned ? ButtonTone.brand : ButtonTone.line, onTap: () => setState(() => _turned = !_turned)),
        ),
      ]),
      widget.builder(context, _turned),
    ],
  );
}
