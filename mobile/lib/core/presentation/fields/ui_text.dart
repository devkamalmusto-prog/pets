import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../context.dart';
import '../icons/ui_icon.dart';
import '../kit/ui_words.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'field.dart';
import 'form.dart' show FormScope;

enum TextKind { text, email, phone, password, whole, decimal, link, search, code }

/// One line of text, or several with [rows].
class UiText extends StatefulWidget {
  const UiText({
    super.key,
    this.name,
    this.label,
    this.icon,
    this.hint,
    this.placeholder,
    this.kind = TextKind.text,
    this.rows = 1,
    this.length,
    this.value,
    this.onChanged,
    this.onDone,
    this.last = false,
    this.locked = false,
    this.autofill,
    this.trailing,
  });

  final String? name;
  final String? label;
  final String? icon;
  final String? hint;
  final String? placeholder;
  final TextKind kind;
  final int rows;
  final int? length;
  final Object? value;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onDone;

  /// The last input of a short form: the keyboard's own button sends it.
  final bool last;
  final bool locked;
  final Iterable<String>? autofill;
  final Widget? trailing;

  @override
  State<UiText> createState() => _UiTextState();
}

class _UiTextState extends State<UiText> {
  final _text = TextEditingController();
  final _focus = FocusNode();
  VoidCallback? _leave;
  bool _shown = false;

  /// Codes, links and numbers read left to right in every language.
  static const _ltr = {TextKind.email, TextKind.phone, TextKind.password, TextKind.whole, TextKind.decimal, TextKind.link, TextKind.code};

  @override
  void initState() {
    super.initState();
    _focus.addListener(() {
      if (!_focus.hasFocus) _leave?.call();
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _text.dispose();
    _focus.dispose();
    super.dispose();
  }

  /// The value was changed by something else than the keyboard.
  void _follow(String now) {
    if (_text.text != now) {
      _text.value = TextEditingValue(
        text: now,
        selection: TextSelection.collapsed(offset: now.length),
      );
    }
  }

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: widget.name,
    value: widget.value,
    onChanged: (value) => widget.onChanged?.call('${value ?? ''}'),
    builder: (context, link) {
      _follow(link.text);
      _leave = link.leave;
      final many = widget.rows > 1;
      final ltr = _ltr.contains(widget.kind);
      final direction = ltr ? TextDirection.ltr : UiWords.directionOf(link.text);
      return FieldFrame(
        link: link,
        label: widget.label,
        icon: widget.icon,
        hint: widget.hint,
        focused: _focus.hasFocus,
        locked: widget.locked,
        child: Row(
          children: [
            Expanded(
              // The label stands above the box, so a screen reader is told that it belongs to this input.
              child: MergeSemantics(
                child: Semantics(
                  label: widget.label ?? widget.placeholder,
                  child: TextField(
                    controller: _text,
                    focusNode: _focus,
                    readOnly: widget.locked,
                    obscureText: widget.kind == TextKind.password && !_shown,
                    enableSuggestions: widget.kind == TextKind.text,
                    autocorrect: widget.kind == TextKind.text,
                    autofillHints: widget.autofill,
                    minLines: widget.rows,
                    maxLines: many ? widget.rows + 4 : 1,
                    maxLength: widget.length,
                    textDirection: direction,
                    textAlign: UiWords.alignOf(context, direction),
                    keyboardType: switch (widget.kind) {
                      TextKind.email => TextInputType.emailAddress,
                      TextKind.phone => TextInputType.phone,
                      TextKind.whole => TextInputType.number,
                      TextKind.decimal => const TextInputType.numberWithOptions(decimal: true),
                      TextKind.link => TextInputType.url,
                      TextKind.password => TextInputType.visiblePassword,
                      _ => many ? TextInputType.multiline : TextInputType.text,
                    },
                    textInputAction: widget.kind == TextKind.search
                        ? TextInputAction.search
                        : many
                        ? TextInputAction.newline
                        : widget.last || widget.onDone != null
                        ? TextInputAction.done
                        : TextInputAction.next,
                    inputFormatters: [if (ltr && widget.kind != TextKind.password) const _LatinDigits()],
                    onChanged: link.change,
                    onSubmitted: widget.last ? (_) => FormScope.maybeOf(context)?.submit() : widget.onDone,
                    onTapOutside: (_) => _focus.unfocus(),
                    style: Letter.body,
                    decoration: InputDecoration(
                      hintText: widget.placeholder,
                      hintStyle: Letter.body.on(Shade.hint),
                      border: InputBorder.none,
                      isCollapsed: true,
                      contentPadding: const EdgeInsets.symmetric(vertical: 13),
                      counterText: '',
                    ),
                  ),
                ),
              ),
            ),
            if (widget.kind == TextKind.password)
              Semantics(
                button: true,
                label: context.t(_shown ? 'form.hide' : 'form.show'),
                child: InkResponse(
                  onTap: () => setState(() => _shown = !_shown),
                  child: Padding(
                    padding: const EdgeInsets.all(8),
                    child: UiIcon(_shown ? 'eye-off' : 'eye', color: Shade.mute),
                  ),
                ),
              ),
            ?widget.trailing,
          ],
        ),
      );
    },
  );
}

/// Digits typed on an Arabic keyboard mean the same as Latin ones.
class _LatinDigits extends TextInputFormatter {
  const _LatinDigits();

  static final _arabic = RegExp('[\u0660-\u0669\u06F0-\u06F9]');

  @override
  TextEditingValue formatEditUpdate(TextEditingValue before, TextEditingValue now) =>
      now.text.contains(_arabic) ? now.copyWith(text: now.text.replaceAllMapped(_arabic, (digit) => '${digit[0]!.codeUnitAt(0) & 0xF}')) : now;
}
