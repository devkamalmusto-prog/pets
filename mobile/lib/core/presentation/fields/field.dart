import 'package:flutter/widgets.dart';

import '../../application/form_controller.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'form.dart';

/// What every input shares: its value, its live check and its message.
class FieldLink {
  const FieldLink({required this.value, required this.change, this.leave, this.status = FieldStatus.idle, this.isRequired = false, this.inForm = false});

  final Object? value;
  final ValueChanged<Object?> change;
  final VoidCallback? leave;
  final FieldStatus status;
  final bool isRequired;
  final bool inForm;

  String get text => value == null ? '' : '$value';
}

/// Connects an input to the form around it by name, or to a value of its own. Only this input is drawn again when it changes.
class FieldBinding extends StatelessWidget {
  const FieldBinding({super.key, this.name, this.value, this.onChanged, required this.builder});

  final String? name;
  final Object? value;
  final ValueChanged<Object?>? onChanged;
  final Widget Function(BuildContext context, FieldLink link) builder;

  @override
  Widget build(BuildContext context) {
    final form = name == null ? null : FormScope.maybeOf(context)?.form;
    if (form == null) return builder(context, FieldLink(value: value, change: (now) => onChanged?.call(now)));
    final cell = form.cell(name!);
    return ListenableBuilder(
      listenable: cell,
      builder: (context, _) => builder(
        context,
        FieldLink(
          value: cell.value,
          status: cell.status,
          isRequired: cell.isRequired,
          inForm: true,
          change: (now) {
            form.change(name!, now);
            onChanged?.call(now);
          },
          leave: () => form.leave(name!),
        ),
      ),
    );
  }
}

/// The frame of every input: label, state colour, icon and the one line for messages.
class FieldFrame extends StatelessWidget {
  const FieldFrame({super.key, required this.link, required this.child, this.label, this.icon, this.hint, this.focused = false, this.bare = false, this.locked = false});

  final FieldLink link;
  final Widget child;
  final String? label;
  final String? icon;
  final String? hint;
  final bool focused;

  /// Without the box, for inputs that draw their own.
  final bool bare;

  /// Filled by the platform itself.
  final bool locked;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final state = link.status.state;
    final (Color edge, double width) = locked
        ? (Shade.line, 1.5)
        : switch (state) {
            FieldState.bad => (Shade.red, 2),
            FieldState.ok => (Shade.good, 2),
            FieldState.wait => (Shade.brand, 2.5),
            FieldState.idle => focused ? (Shade.brand, 2.5) : (Shade.edge, 1.5),
          };
    final ink = state == FieldState.bad
        ? Shade.red
        : focused || state == FieldState.wait
        ? Shade.brand
        : state == FieldState.ok
        ? Shade.good
        : Shade.mute;
    final message = state == FieldState.wait
        ? t('form.checking')
        : link.status.message.isNotEmpty
        ? link.status.message
        : hint ?? '';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (label != null)
          Padding(
            padding: const EdgeInsets.only(bottom: 6),
            child: Row(
              spacing: 8,
              children: [
                Expanded(child: Text(label!, style: Letter.label)),
                if (link.inForm || locked)
                  Text(
                    t(
                      locked
                          ? 'form.automatic'
                          : link.isRequired
                          ? 'form.required'
                          : 'form.optional',
                    ),
                    style: Letter.tiny,
                  ),
              ],
            ),
          ),
        if (bare)
          child
        else
          Container(
            constraints: const BoxConstraints(minHeight: 54),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            decoration: BoxDecoration(
              color: locked ? Shade.page : Shade.card,
              borderRadius: Shade.round(14),
              border: Border.all(color: edge, width: width),
            ),
            child: Row(
              spacing: 10,
              children: [
                if (locked || icon != null) UiIcon(locked ? 'lock' : icon!, color: ink),
                Expanded(child: child),
                if (state != FieldState.idle)
                  UiIcon(
                    state == FieldState.wait
                        ? 'loader-circle'
                        : state == FieldState.ok
                        ? 'circle-check'
                        : 'circle-alert',
                    size: 22,
                    color: ink,
                    spin: state == FieldState.wait,
                  ),
              ],
            ),
          ),
        if (message.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(top: 4),
            child: Semantics(
              liveRegion: true,
              child: Text(
                message,
                style: Letter.tiny.copyWith(color: state == FieldState.bad ? Shade.red : Shade.mute, fontWeight: state == FieldState.bad ? FontWeight.w700 : null),
              ),
            ),
          ),
      ],
    );
  }
}
