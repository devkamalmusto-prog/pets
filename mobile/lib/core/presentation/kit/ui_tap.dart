import 'package:material_ui/material_ui.dart';

import '../../application/endpoint.dart';
import '../context.dart';
import '../theme/shade.dart';

/// Any surface a finger can press: a card, a tile, a link.
class UiTap extends StatelessWidget {
  const UiTap({super.key, required this.child, this.to, this.onTap, this.warm, this.color, this.radius = 22, this.border = false, this.borderColor, this.label, this.selected});

  final Widget child;

  /// A page of the app. [onTap] is for everything else.
  final String? to;
  final VoidCallback? onTap;

  /// What that page will ask for. The request leaves while the finger is still down.
  final Endpoint<Object?>? warm;
  final Color? color;
  final double radius;
  final bool border;
  final Color? borderColor;
  final String? label;
  final bool? selected;

  @override
  Widget build(BuildContext context) {
    final press = onTap ?? (to == null ? null : () => context.kernel.navigation.open(to!));
    final shape = RoundedRectangleBorder(
      borderRadius: Shade.round(radius),
      side: border ? BorderSide(color: borderColor ?? Shade.line, width: 1.5) : BorderSide.none,
    );
    return Semantics(
      container: true,
      button: press != null,
      label: label,
      selected: selected,
      child: Material(
        color: color ?? Shade.card,
        shape: shape,
        clipBehavior: Clip.antiAlias,
        child: press == null ? child : InkWell(onTap: press, onTapDown: warm == null ? null : (_) => context.kernel.answers.warm(warm!), customBorder: shape, child: child),
      ),
    );
  }
}

/// Tells a screen reader that a button stays pressed, or is let go.
class Toggled extends StatelessWidget {
  const Toggled(this.on, {super.key, required this.child});

  final bool on;
  final Widget child;

  @override
  Widget build(BuildContext context) => MergeSemantics(
    child: Semantics(toggled: on, child: child),
  );
}
