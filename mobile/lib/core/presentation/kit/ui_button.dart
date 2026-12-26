import 'package:material_ui/material_ui.dart';

import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';

enum ButtonTone {
  brand,
  soft,
  line,
  mint,
  red,
  ghost,
  light;

  (Color back, Color ink) get colors => switch (this) {
    brand => (Shade.brand, Shade.white),
    soft => (Shade.well, Shade.brand),
    line => (Shade.card, Shade.brand),
    mint => (Shade.mint, Shade.deep),
    red => (Shade.red, Shade.white),
    ghost => (Shade.clear, Shade.brand),
    light => (Shade.white, Shade.brand),
  };
}

enum ButtonSize {
  sm(44, 14, 12, 15, 22),
  md(48, 18, 14, 16, 24),
  lg(56, 16, 16, 17, 28);

  const ButtonSize(this.height, this.side, this.radius, this.letters, this.icon);
  final double height;
  final double side;
  final double radius;
  final double letters;
  final double icon;
}

/// The one button of the platform. Without [text] it is square, and [label] speaks for its icon.
class UiButton extends StatelessWidget {
  const UiButton(
    this.text, {
    super.key,
    this.icon,
    this.onTap,
    this.to,
    this.tone = ButtonTone.brand,
    this.size = ButtonSize.md,
    this.busy = false,
    this.enabled = true,
    this.wide = false,
  }) : label = null,
       ink = null;

  const UiButton.icon(
    String this.icon, {
    super.key,
    required String this.label,
    this.onTap,
    this.to,
    this.tone = ButtonTone.ghost,
    this.size = ButtonSize.md,
    this.busy = false,
    this.enabled = true,
    this.ink,
  }) : text = null,
       wide = false;

  final String? text;
  final String? icon;
  final String? label;
  final VoidCallback? onTap;
  final String? to;
  final ButtonTone tone;
  final ButtonSize size;
  final bool busy;
  final bool enabled;

  /// Fills the row it stands in.
  final bool wide;
  final Color? ink;

  @override
  Widget build(BuildContext context) {
    final press = !enabled || busy ? null : onTap ?? (to == null ? null : () => context.kernel.navigation.open(to!));
    final off = press == null && !busy;
    final (back, drawnInk) = tone.colors;
    final color = off && tone != ButtonTone.ghost
        ? Shade.hint
        : off
        ? Shade.edge
        : ink ?? drawnInk;
    final shape = RoundedRectangleBorder(
      borderRadius: Shade.round(size.radius),
      side: tone == ButtonTone.line && !off ? BorderSide(color: Shade.line, width: 2) : BorderSide.none,
    );
    final picture = busy ? 'loader-circle' : icon;
    final drawn = picture == null ? null : UiIcon(picture, size: text == null ? size.icon + 3 : size.icon, color: color, spin: busy);
    // Several words may take two lines. One word is never broken, it gets smaller.
    final words = Text(
      text ?? '',
      textAlign: TextAlign.center,
      style: Letter.label.copyWith(fontSize: size.letters, color: color, height: 1.25),
    );
    return Semantics(
      container: true,
      button: true,
      enabled: press != null,
      label: label ?? text,
      excludeSemantics: true,
      onTap: press,
      child: Material(
        color: off && tone != ButtonTone.ghost ? Shade.off : back,
        shape: shape,
        child: InkWell(
          onTap: press,
          customBorder: shape,
          child: text == null
              ? SizedBox.square(
                  dimension: size.height,
                  child: Center(child: drawn),
                )
              : ConstrainedBox(
                  constraints: BoxConstraints(minHeight: size.height),
                  child: Padding(
                    padding: EdgeInsets.symmetric(horizontal: size.side, vertical: 6),
                    child: Row(
                      mainAxisSize: wide ? MainAxisSize.max : MainAxisSize.min,
                      mainAxisAlignment: MainAxisAlignment.center,
                      spacing: 8,
                      children: [
                        ?drawn,
                        Flexible(
                          child: text!.contains(' ') ? words : FittedBox(fit: BoxFit.scaleDown, child: words),
                        ),
                      ],
                    ),
                  ),
                ),
        ),
      ),
    );
  }
}
