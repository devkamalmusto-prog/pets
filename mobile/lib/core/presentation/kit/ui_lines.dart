import 'package:flutter/widgets.dart';

import '../../application/endpoint.dart';
import '../../application/ports.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'ui_basics.dart';
import 'ui_button.dart';
import 'ui_tap.dart';
import 'ui_words.dart';

/// Lines of a list with a thin rule between them.
class UiRows extends StatelessWidget {
  const UiRows(this.children, {super.key});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      for (final (at, child) in children.indexed)
        DecoratedBox(
          decoration: BoxDecoration(
            border: at == 0 ? null : Border(top: BorderSide(color: Shade.line)),
          ),
          child: Padding(
            padding: EdgeInsets.only(top: at == 0 ? 0 : 14, bottom: at == children.length - 1 ? 0 : 14),
            child: child,
          ),
        ),
    ],
  );
}

/// One line of any list: what it is, when, its state and what can be done.
class UiRow extends StatelessWidget {
  const UiRow({
    super.key,
    required this.title,
    this.icon,
    this.lead,
    this.sub,
    this.when,
    this.state,
    this.tone = Tone.brand,
    this.to,
    this.warm,
    this.trailing,
    this.actions = const [],
  });

  final String title;
  final String? icon;
  final Widget? lead;
  final String? sub;
  final String? when;
  final Widget? state;
  final Tone tone;
  final String? to;
  final Endpoint<Object?>? warm;

  /// One small thing at the end of the line. [actions] get a line of their own, unless all they are is one icon.
  final Widget? trailing;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    final loose =
        trailing == null &&
        actions.length == 1 &&
        switch (actions.single) {
          UiButton(text: null) => true,
          _ => false,
        };
    final end = loose ? actions.single : trailing;
    final line = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        if (lead != null || icon != null) lead ?? UiWell(icon!, tone: tone),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 3,
            children: [
              UiWords(title, style: Letter.strong),
              if (sub != null && sub!.isNotEmpty) UiWords(sub!, style: Letter.note),
              if (when != null && when!.isNotEmpty) Text(when!, style: Letter.note),
              if (state != null) Padding(padding: const EdgeInsets.only(top: 3), child: state),
              if (actions.isNotEmpty && !loose) Padding(padding: const EdgeInsets.only(top: 6), child: UiWrap(actions)),
            ],
          ),
        ),
        if (end != null) Align(heightFactor: 1, child: end),
      ],
    );
    return to == null ? Semantics(container: true, child: line) : UiTap(to: to, warm: warm, radius: 14, color: Shade.clear, child: line);
  }
}

typedef Fact = ({String label, String? value, String icon});

/// Labelled facts. Empty ones are left out instead of showing dashes.
class UiFacts extends StatelessWidget {
  const UiFacts(this.facts, {super.key, this.color});

  final List<Fact> facts;
  final Color? color;

  /// A long value gets the whole width, and so does a long word, such as a phone number, that would break in the middle.
  static const _long = 24;
  static const _word = 11;

  static bool _wide(Fact fact) => fact.value!.length > _long || fact.value!.split(' ').any((word) => word.length > _word);

  @override
  Widget build(BuildContext context) {
    final known = [
      for (final fact in facts)
        if (fact.value != null && fact.value!.isNotEmpty) fact,
    ];
    final rows = <Widget>[];
    for (var at = 0; at < known.length; at++) {
      final fact = known[at];
      final next = at + 1 < known.length ? known[at + 1] : null;
      if (_wide(fact) || (next != null && _wide(next)) || next == null && rows.isNotEmpty == false && known.length == 1) {
        rows.add(_FactTile(fact, color));
      } else {
        rows.add(
          IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 8,
              children: [
                Expanded(child: _FactTile(fact, color)),
                Expanded(child: next == null ? const SizedBox.shrink() : _FactTile(next, color)),
              ],
            ),
          ),
        );
        at++;
      }
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 8, children: rows);
  }
}

class _FactTile extends StatelessWidget {
  const _FactTile(this.fact, this.color);

  final Fact fact;
  final Color? color;

  @override
  Widget build(BuildContext context) => Semantics(
    container: true,
    child: DecoratedBox(
      decoration: BoxDecoration(color: color ?? Shade.page, borderRadius: Shade.round(16)),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          spacing: 10,
          children: [
            UiIcon(fact.icon, size: 28, color: Shade.brand),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(fact.label, style: Letter.tiny),
                  Text(fact.value!, style: Letter.label),
                ],
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

typedef Total = ({String icon, String label, String value, String? to, bool alert});

/// Headline numbers, two in a row. One with a link opens the list behind it.
class UiTotals extends StatelessWidget {
  const UiTotals(this.totals, {super.key});

  final List<Total> totals;

  @override
  Widget build(BuildContext context) => UiGrid(
    columns: 2,
    children: [
      for (final total in totals)
        UiTap(
          to: total.to,
          border: true,
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              spacing: 10,
              children: [
                UiWell(total.icon, size: 54, tone: total.alert ? Tone.amber : Tone.brand),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      FittedBox(
                        fit: BoxFit.scaleDown,
                        child: Text(total.value, maxLines: 1, style: Letter.title.copyWith(height: 1.15)),
                      ),
                      Text(total.label, style: Letter.tiny.copyWith(height: 1.3)),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
    ],
  );
}

/// A row of tiles that opens parts of the app: a large icon over its name.
class UiDoor extends StatelessWidget {
  const UiDoor({super.key, required this.icon, required this.label, this.to, this.onTap, this.ink, this.warm});

  final String icon;
  final String label;
  final String? to;
  final VoidCallback? onTap;
  final Color? ink;
  final Endpoint<Object?>? warm;

  @override
  Widget build(BuildContext context) => UiTap(
    to: to,
    onTap: onTap,
    warm: warm,
    border: true,
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 14),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        spacing: 8,
        children: [
          UiIcon(icon, size: 40, color: ink ?? Shade.brand),
          Text(
            label,
            textAlign: TextAlign.center,
            style: Letter.label.copyWith(fontSize: 14.5, height: 1.25, color: ink),
          ),
        ],
      ),
    ),
  );
}

/// A line that stands out: an icon, a title, a sentence and maybe a button.
class UiNotice extends StatelessWidget {
  const UiNotice({super.key, required this.icon, required this.title, this.body, this.tone = Tone.brand, this.child});

  final String icon;
  final String title;
  final String? body;
  final Tone tone;
  final Widget? child;

  @override
  Widget build(BuildContext context) {
    final (back, ink) = Shade.of(tone);
    return DecoratedBox(
      decoration: BoxDecoration(color: back, borderRadius: Shade.round(18)),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: 12,
          children: [
            Row(
              spacing: 12,
              children: [
                UiIcon(icon, size: 34, color: ink),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(title, style: Letter.label.on(ink)),
                      if (body != null) Text(body!, style: Letter.note.on(ink)),
                    ],
                  ),
                ),
              ],
            ),
            ?child,
          ],
        ),
      ),
    );
  }
}

/// A sentence for the reader inside a panel.
class UiHint extends StatelessWidget {
  const UiHint(this.text, {super.key, this.icon});

  final String text;
  final String? icon;

  @override
  Widget build(BuildContext context) => Row(
    crossAxisAlignment: CrossAxisAlignment.start,
    spacing: 8,
    children: [
      if (icon != null) UiIcon(icon!, size: 22, color: Shade.brand),
      Expanded(child: Text(text, style: Letter.note)),
    ],
  );
}

extension Doors on BuildContext {
  /// Opens a page, whatever area it belongs to.
  void open(String path) => kernel.navigation.open(path);

  /// Leaves a finished form for the page it belongs to.
  void leave(String to) => kernel.navigation.leave(to);
}
