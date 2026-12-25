import 'package:flutter/widgets.dart';

import '../../domain/shared.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../kit/ui_button.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'field.dart';

/// Parts to show or hide, and their order. The value holds the shown ones from first to last.
class UiOrder extends StatelessWidget {
  const UiOrder({super.key, required this.name, required this.options, this.label, this.hint});

  final String name;
  final String? label;
  final String? hint;
  final List<Option> options;

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    builder: (context, link) {
      final t = context.t;
      final chosen = [for (final key in link.value is List ? link.value as List : const []) '$key'];
      final shown = [for (final key in chosen) ...options.where((option) => option.value == key)];
      final hidden = [
        for (final option in options)
          if (!chosen.contains(option.value)) option,
      ];
      final keys = [for (final option in shown) option.value];

      void move(int at, int step) => link.change(
        [...keys]
          ..removeAt(at)
          ..insert(at + step, keys[at]),
      );

      Widget tool(String icon, String label, VoidCallback? onTap) => UiButton.icon(icon, label: label, size: ButtonSize.sm, enabled: onTap != null, onTap: onTap);

      return FieldFrame(
        link: link,
        label: label,
        hint: hint,
        bare: true,
        child: Column(
          spacing: 6,
          children: [
            for (final (at, option) in [...shown, ...hidden].indexed)
              Builder(
                key: ValueKey(option.value),
                builder: (_) {
                  final on = at < shown.length;
                  final ink = on ? Shade.brand : Shade.mute;
                  return Container(
                    constraints: const BoxConstraints(minHeight: 56),
                    padding: const EdgeInsetsDirectional.only(start: 14, end: 4),
                    decoration: BoxDecoration(color: on ? Shade.well : Shade.page, borderRadius: Shade.round(16)),
                    child: Row(
                      children: [
                        if (option.icon != null)
                          Padding(
                            padding: const EdgeInsetsDirectional.only(end: 10),
                            child: UiIcon(option.icon!, size: 28, color: ink),
                          ),
                        Expanded(child: Text(option.label, style: Letter.label.on(ink))),
                        if (on) ...[
                          tool('chevron-up', t('form.move_up', {'name': option.label}), at == 0 ? null : () => move(at, -1)),
                          tool('chevron-down', t('form.move_down', {'name': option.label}), at == shown.length - 1 ? null : () => move(at, 1)),
                          tool('eye', t('form.hide_part', {'name': option.label}), () => link.change([...keys]..removeAt(at))),
                        ] else
                          tool('eye-off', t('form.show_part', {'name': option.label}), () => link.change([...keys, option.value])),
                      ],
                    ),
                  );
                },
              ),
          ],
        ),
      );
    },
  );
}
