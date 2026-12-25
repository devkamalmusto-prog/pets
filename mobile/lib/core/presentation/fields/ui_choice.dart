import 'package:flutter/widgets.dart';

import '../../domain/shared.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../kit/ui_basics.dart';
import '../kit/ui_button.dart';
import '../kit/ui_tap.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'field.dart';

typedef Choice = ({String value, String label, String icon, Media? media});

/// A list of names becomes choices with their icons.
List<Choice> choicesOf(Map<String, String> icons, String Function(String key) label) => [
  for (final MapEntry(:key, :value) in icons.entries) (value: key, label: label(key), icon: value, media: null),
];

/// Large picture buttons for a short list: species, gender, kind of place.
class UiChoice extends StatefulWidget {
  const UiChoice({super.key, required this.choices, this.name, this.label, this.columns = 3, this.small = false, this.first, this.value, this.onChanged});

  final List<Choice> choices;
  final String? name;
  final String? label;
  final int columns;
  final bool small;

  /// A long list opens with this many, unless the choice made is further down.
  final int? first;
  final Object? value;
  final ValueChanged<Object?>? onChanged;

  @override
  State<UiChoice> createState() => _UiChoiceState();
}

class _UiChoiceState extends State<UiChoice> {
  bool _all = false;

  List<Choice> _shown(String? value) {
    final first = widget.first;
    if (first == null || _all || widget.choices.length <= first + 1) return widget.choices;
    final head = widget.choices.take(first).toList();
    final picked = widget.choices.where((choice) => choice.value == value).firstOrNull;
    return picked == null || head.contains(picked) ? head : [...head.take(first - 1), picked];
  }

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: widget.name,
    value: widget.value,
    onChanged: widget.onChanged,
    builder: (context, link) {
      final shown = _shown(link.value as String?);
      final rest = widget.choices.length - shown.length;
      return FieldFrame(
        link: link,
        label: widget.label,
        bare: true,
        child: UiGrid(
          columns: widget.columns,
          spacing: 8,
          children: [
            for (final choice in shown)
              _ChoiceTile(
                choice,
                small: widget.small,
                on: link.value == choice.value,
                onTap: () => link.change(link.value == choice.value && !link.isRequired ? null : choice.value),
              ),
            if (rest > 0)
              _ChoiceTile(
                (value: '', label: context.t('common.more_n', {'n': rest}), icon: 'plus', media: null),
                small: widget.small,
                on: false,
                onTap: () => setState(() => _all = true),
              ),
          ],
        ),
      );
    },
  );
}

class _ChoiceTile extends StatelessWidget {
  const _ChoiceTile(this.choice, {required this.small, required this.on, required this.onTap});

  final Choice choice;
  final bool small;
  final bool on;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final ink = on ? Shade.card : Shade.ink;
    final parts = [
      if (choice.media != null) UiAvatar(media: choice.media, size: small ? 32 : 58) else UiIcon(choice.icon, size: small ? 24 : 44, color: on ? Shade.card : Shade.brand),
      Flexible(
        child: Text(
          choice.label,
          textAlign: TextAlign.center,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: Letter.label.copyWith(fontSize: 14.5, height: 1.25, color: ink),
        ),
      ),
    ];
    return UiTap(
      onTap: onTap,
      selected: on,
      radius: 18,
      color: on ? Shade.brand : Shade.page,
      child: ConstrainedBox(
        constraints: BoxConstraints(minHeight: small ? 54 : 92),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
          child: small
              ? Row(mainAxisAlignment: MainAxisAlignment.center, spacing: 8, children: parts)
              : Column(mainAxisAlignment: MainAxisAlignment.center, spacing: 6, children: parts),
        ),
      ),
    );
  }
}

/// Yes or no, as a switch with its sentence.
class UiToggle extends StatelessWidget {
  const UiToggle({super.key, required this.label, this.name, this.icon, this.hint, this.value, this.onChanged, this.enabled = true});

  final String label;
  final String? name;
  final String? icon;
  final String? hint;
  final bool? value;
  final ValueChanged<bool>? onChanged;
  final bool enabled;

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    value: value,
    onChanged: (now) => onChanged?.call(now == true),
    builder: (context, link) {
      final on = link.value == true;
      return Semantics(
        toggled: on,
        child: UiTap(
          onTap: enabled ? () => link.change(!on) : null,
          radius: 16,
          color: Shade.page,
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              spacing: 12,
              children: [
                if (icon != null) UiIcon(icon!, size: 28, color: Shade.brand),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(label, style: Letter.label),
                      if (hint != null) Text(hint!, style: Letter.tiny),
                    ],
                  ),
                ),
                AnimatedContainer(
                  duration: const Duration(milliseconds: 140),
                  width: 56,
                  height: 32,
                  padding: const EdgeInsets.all(3),
                  alignment: on ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
                  decoration: BoxDecoration(color: on ? Shade.good : Shade.edge, borderRadius: Shade.round(16)),
                  child: DecoratedBox(
                    decoration: BoxDecoration(color: Shade.card, shape: BoxShape.circle),
                    child: SizedBox.square(dimension: 26),
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    },
  );
}

/// A small number, changed with two large buttons.
class UiCount extends StatelessWidget {
  const UiCount({super.key, this.name, this.label, this.min = 1, this.max = 99, this.value, this.onChanged});

  final String? name;
  final String? label;
  final int min;
  final int max;
  final int? value;
  final ValueChanged<int>? onChanged;

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    value: value,
    onChanged: (now) => onChanged?.call(now! as int),
    builder: (context, link) {
      final now = int.tryParse(link.text) ?? min;
      return FieldFrame(
        link: link,
        label: label,
        bare: true,
        child: Row(
          spacing: 12,
          children: [
            UiButton.icon('minus', label: context.t('form.less'), tone: ButtonTone.soft, enabled: now > min, onTap: () => link.change(now - 1)),
            SizedBox(
              width: 56,
              child: Text('$now', textAlign: TextAlign.center, style: Letter.title),
            ),
            UiButton.icon('plus', label: context.t('form.more'), tone: ButtonTone.soft, enabled: now < max, onTap: () => link.change(now + 1)),
          ],
        ),
      );
    },
  );
}
