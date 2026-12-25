import 'dart:math';

import 'package:flutter/rendering.dart';
import 'package:flutter/widgets.dart';

/// Keeps [head] in sight while the long [child] under it scrolls. It only moves on the screen, nothing is built again.
class UiStick extends StatefulWidget {
  const UiStick({
    super.key,
    required this.head,
    required this.height,
    required this.child,
    this.gap = 14,
  });

  final Widget head;
  final double height;
  final double gap;
  final Widget child;

  @override
  State<UiStick> createState() => _UiStickState();
}

class _UiStickState extends State<UiStick> {
  /// Counts new contents: a shorter page moves the scroll without telling anyone.
  final _changed = ValueNotifier(0);

  @override
  void didUpdateWidget(UiStick old) {
    super.didUpdateWidget(old);
    WidgetsBinding.instance.addPostFrameCallback((_) => mounted ? _changed.value++ : null);
  }

  @override
  void dispose() {
    _changed.dispose();
    super.dispose();
  }

  /// How far the page has been scrolled past the top of this part.
  double _shift(ScrollPosition position) {
    final box = context.findRenderObject();
    if (box is! RenderBox || !box.hasSize || !box.attached) return 0;
    final top = RenderAbstractViewport.of(box).getOffsetToReveal(box, 0).offset;
    return (position.pixels - top).clamp(
      0,
      max(0, box.size.height - widget.height),
    );
  }

  @override
  Widget build(BuildContext context) {
    final position = Scrollable.of(context).position;
    return Stack(
      children: [
        Padding(
          padding: EdgeInsets.only(top: widget.height + widget.gap),
          child: widget.child,
        ),
        Positioned(
          top: 0,
          left: 0,
          right: 0,
          height: widget.height,
          child: ListenableBuilder(
            listenable: Listenable.merge([position, _changed]),
            builder: (_, head) => Transform.translate(
              offset: Offset(0, _shift(position)),
              child: head,
            ),
            child: RepaintBoundary(child: widget.head),
          ),
        ),
      ],
    );
  }
}
