import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/widgets.dart';

import '../../application/ports.dart';
import '../../domain/shared.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';

/// Coloured tile that carries a large icon.
class UiWell extends StatelessWidget {
  const UiWell(this.icon, {super.key, this.size = 52, this.tone = Tone.brand, this.back, this.ink});

  final String icon;
  final double size;
  final Tone tone;
  final Color? back;
  final Color? ink;

  @override
  Widget build(BuildContext context) {
    final (toneBack, toneInk) = Shade.of(tone);
    return DecoratedBox(
      decoration: BoxDecoration(color: back ?? toneBack, borderRadius: Shade.round(size * 0.3)),
      child: SizedBox.square(
        dimension: size,
        child: Center(
          child: UiIcon(icon, size: size * 0.58, color: ink ?? toneInk),
        ),
      ),
    );
  }
}

/// A picture from the platform. It is read at the size it is shown in, so large photos never fill the memory.
class UiPicture extends StatelessWidget {
  const UiPicture(this.address, {super.key, this.width, this.height, this.fit = BoxFit.cover, this.label, this.blank});

  final String address;
  final double? width;
  final double? height;
  final BoxFit fit;
  final String? label;
  final Widget? blank;

  @override
  Widget build(BuildContext context) {
    final sharpness = MediaQuery.devicePixelRatioOf(context);
    final wide = width ?? MediaQuery.sizeOf(context).width;
    return Semantics(
      image: true,
      label: label,
      child: CachedNetworkImage(
        imageUrl: address,
        width: width,
        height: height,
        fit: fit,
        memCacheWidth: wide.isFinite ? (wide * sharpness).round() : null,
        fadeInDuration: const Duration(milliseconds: 120),
        fadeOutDuration: Duration.zero,
        placeholder: (_, _) => ColoredBox(color: Shade.well),
        errorWidget: (_, _, _) =>
            blank ??
            ColoredBox(
              color: Shade.well,
              child: Center(child: UiIcon('camera', size: 32, color: Shade.edge)),
            ),
      ),
    );
  }
}

/// Round picture of a person, a pet or an organization, with an icon when there is none.
class UiAvatar extends StatelessWidget {
  const UiAvatar({super.key, this.media, this.icon = 'user', this.size = 48, this.ring, this.name});

  final Media? media;
  final String icon;
  final double size;
  final Color? ring;
  final String? name;

  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    foregroundDecoration: ring == null
        ? null
        : BoxDecoration(
            shape: BoxShape.circle,
            border: Border.all(color: ring!, width: 3),
          ),
    decoration: BoxDecoration(color: Shade.well, shape: BoxShape.circle),
    clipBehavior: Clip.antiAlias,
    child: media == null
        ? Center(
            child: UiIcon(icon, size: size * 0.58, color: Shade.brand),
          )
        : UiPicture(media!.small, width: size, height: size, label: name),
  );
}

enum TagTone {
  soft,
  mint,
  solid,
  amber,
  red,
  light;

  (Color back, Color ink) get colors => switch (this) {
    soft => (Shade.well, Shade.brand),
    mint => (Shade.mintWell, Shade.mintInk),
    solid => (Shade.mint, Shade.deep),
    amber => (Shade.amberWell, Shade.amberInk),
    red => (Shade.redWell, Shade.red),
    light => (Shade.white, Shade.red),
  };
}

/// How a state looks: its icon and its tone. The words come from the language files.
typedef Look = ({String icon, TagTone tone});

class UiTag extends StatelessWidget {
  const UiTag(this.text, {super.key, this.icon, this.tone = TagTone.soft});

  UiTag.look(this.text, Look look, {super.key}) : icon = look.icon, tone = look.tone;

  final String text;
  final String? icon;
  final TagTone tone;

  @override
  Widget build(BuildContext context) {
    final (back, ink) = tone.colors;
    return DecoratedBox(
      decoration: BoxDecoration(color: back, borderRadius: Shade.round(16)),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          spacing: 6,
          children: [
            if (icon != null) UiIcon(icon!, size: 18, color: ink),
            Flexible(
              child: Text(
                text,
                style: Letter.tiny.copyWith(color: ink, fontWeight: FontWeight.w700, height: 1.5),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// White card with a thin line around it. The home of almost everything.
class UiPanel extends StatelessWidget {
  const UiPanel({super.key, required this.children, this.title, this.icon, this.action, this.padding = 16, this.spacing = 14, this.color});

  final List<Widget> children;
  final String? title;
  final String? icon;
  final Widget? action;
  final double padding;
  final double spacing;
  final Color? color;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: color ?? Shade.card,
      borderRadius: Shade.round(26),
      border: Border.all(color: Shade.line),
    ),
    child: Padding(
      padding: EdgeInsets.all(padding * Shade.spacing),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: spacing * Shade.spacing,
        children: [
          if (title != null) UiHeading(title!, icon: icon, action: action),
          ...children,
        ],
      ),
    ),
  );
}

/// The title of one part of a page.
class UiHeading extends StatelessWidget {
  const UiHeading(this.title, {super.key, this.icon, this.action});

  final String title;
  final String? icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Row(
    spacing: 10,
    children: [
      if (icon != null) UiIcon(icon!, size: 30, color: Shade.brand),
      Expanded(
        child: Semantics(header: true, child: Text(title, style: Letter.heading)),
      ),
      ?action,
    ],
  );
}

/// Buttons beside each other that fall to the next line when there is no room.
class UiWrap extends StatelessWidget {
  const UiWrap(this.children, {super.key, this.align = WrapAlignment.start});

  final List<Widget> children;
  final WrapAlignment align;

  @override
  Widget build(BuildContext context) => Wrap(spacing: 8, runSpacing: 8, alignment: align, crossAxisAlignment: WrapCrossAlignment.center, children: children);
}

/// Equal columns. Cards of one row share their height.
class UiGrid extends StatelessWidget {
  const UiGrid({super.key, required this.columns, required this.children, this.spacing = 10});

  final int columns;
  final List<Widget> children;
  final double spacing;

  @override
  Widget build(BuildContext context) => Column(
    spacing: spacing,
    children: [
      for (var from = 0; from < children.length; from += columns)
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: spacing,
            children: [
              for (var at = from; at < from + columns; at++) Expanded(child: at < children.length ? children[at] : const SizedBox.shrink()),
            ],
          ),
        ),
    ],
  );
}
