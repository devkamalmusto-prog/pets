import 'package:material_ui/material_ui.dart';

import '../../domain/shared.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import '../voice.dart';
import 'field.dart';
import 'ui_text.dart';

/// The one drop-down of the platform: a sheet from below with search inside.
/// Give it [options], or the name of a managed [list] and, for a list under another, its [parent].
class UiSelect extends StatefulWidget {
  const UiSelect({
    super.key,
    this.name,
    this.label,
    this.icon,
    this.hint,
    this.placeholder,
    this.options,
    this.list,
    this.parent,
    this.needsParent = false,
    this.only,
    this.many = false,
    this.locked = false,
    this.value,
    this.onChanged,
    this.onOption,
  });

  final String? name;
  final String? label;
  final String? icon;
  final String? hint;
  final String? placeholder;
  final List<Option>? options;
  final String? list;
  final String? parent;

  /// The list opens only after its parent is chosen.
  final bool needsParent;

  /// Leaves out the lines of the list that do not fit here.
  final bool Function(Option option)? only;
  final bool many;
  final bool locked;
  final Object? value;
  final ValueChanged<Object?>? onChanged;

  /// Hears about the chosen line with everything it carries.
  final ValueChanged<Option?>? onOption;

  @override
  State<UiSelect> createState() => _UiSelectState();
}

class _UiSelectState extends State<UiSelect> {
  List<Option> _rows = const [];

  bool get _closed => widget.locked || widget.needsParent && (widget.parent == null || widget.parent!.isEmpty);
  List<Option> get _all {
    final rows = widget.options ?? (_closed && !widget.locked ? const <Option>[] : _rows);
    return widget.only == null ? rows : rows.where(widget.only!).toList();
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(UiSelect old) {
    super.didUpdateWidget(old);
    if (old.list != widget.list || old.parent != widget.parent) _load();
  }

  Future<void> _load() async {
    final list = widget.list;
    if (list == null || _closed) return;
    final (parent, rows) = (widget.parent, await context.kernel.options(list, widget.parent));
    if (mounted && parent == widget.parent) setState(() => _rows = rows);
  }

  static List<String> _chosen(Object? value) => switch (value) {
    null || '' => const [],
    final List list => [for (final one in list) '$one'],
    final other => ['$other'],
  };

  Future<void> _open(FieldLink link) async {
    FocusManager.instance.primaryFocus?.unfocus();
    if (widget.options == null && _rows.isEmpty) await _load();
    if (!mounted) return;
    final title = widget.label ?? widget.placeholder ?? context.t('form.choose');
    final picked = await openSheet<List<String>>(context, (_) => _OptionsSheet(title: title, options: _all, chosen: _chosen(link.value), many: widget.many));
    if (picked == null) return link.leave?.call();
    link.change(widget.many ? picked : picked.first);
    if (!widget.many) widget.onOption?.call(_all.where((option) => option.value == picked.first).firstOrNull);
  }

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: widget.name,
    value: widget.value,
    onChanged: widget.onChanged,
    builder: (context, link) {
      final chosen = _chosen(link.value);
      final text = context.show.join([
        for (final option in _all)
          if (chosen.contains(option.value)) option.label,
      ]);
      return FieldFrame(
        link: link,
        label: widget.label,
        icon: widget.icon,
        hint: widget.hint,
        locked: widget.locked,
        child: Row(
          children: [
            Expanded(
              child: Semantics(
                button: true,
                label: widget.label ?? widget.placeholder,
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTap: _closed ? null : () => _open(link),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 13),
                    child: Row(
                      children: [
                        Expanded(child: Text(text.isEmpty ? widget.placeholder ?? context.t('form.choose') : text, style: Letter.body.on(text.isEmpty ? Shade.hint : Shade.ink))),
                        UiIcon('chevron-down', size: 22, color: _closed ? Shade.line : Shade.mute),
                      ],
                    ),
                  ),
                ),
              ),
            ),
            if (text.isNotEmpty && !link.isRequired && !_closed)
              Semantics(
                button: true,
                label: context.t('common.clear'),
                child: InkResponse(
                  onTap: () {
                    link.change(widget.many ? const <String>[] : null);
                    widget.onOption?.call(null);
                  },
                  child: Padding(
                    padding: EdgeInsetsDirectional.only(start: 10, top: 8, bottom: 8),
                    child: UiIcon('x', size: 20, color: Shade.mute),
                  ),
                ),
              ),
          ],
        ),
      );
    },
  );
}

class _OptionsSheet extends StatefulWidget {
  const _OptionsSheet({required this.title, required this.options, required this.chosen, required this.many});

  final String title;
  final List<Option> options;
  final List<String> chosen;
  final bool many;

  @override
  State<_OptionsSheet> createState() => _OptionsSheetState();
}

class _OptionsSheetState extends State<_OptionsSheet> {
  late final _chosen = [...widget.chosen];
  String _term = '';

  static const _searchFrom = 8;
  static const _rowHeight = 56.0;
  static final _marks = RegExp('[\u064B-\u065F\u0670\u0640]');

  /// Arabic is written many ways; searching should not care which.
  static String _plain(String word) =>
      word.toLowerCase().replaceAll(_marks, '').replaceAll(RegExp('[\u0622\u0623\u0625\u0671]'), '\u0627').replaceAll('\u0649', '\u064A').replaceAll('\u0629', '\u0647');

  void _pick(String value) {
    if (!widget.many) return Navigator.of(context).pop([value]);
    setState(() => _chosen.contains(value) ? _chosen.remove(value) : _chosen.add(value));
  }

  @override
  Widget build(BuildContext context) {
    final wanted = _plain(_term.trim());
    final shown = wanted.isEmpty
        ? widget.options
        : [
            for (final option in widget.options)
              if (_plain(option.label).contains(wanted)) option,
          ];
    final height = MediaQuery.sizeOf(context).height;
    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: height * 0.8),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 20, 12, 10),
            child: Row(
              children: [
                Expanded(child: Text(widget.title, style: Letter.heading)),
                InkResponse(
                  onTap: () => Navigator.of(context).pop(widget.many ? _chosen : null),
                  child: Padding(
                    padding: const EdgeInsets.all(8),
                    child: Semantics(
                      button: true,
                      label: context.t(widget.many ? 'common.done' : 'common.close'),
                      child: UiIcon(widget.many ? 'check' : 'x', size: 28, color: Shade.brand),
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (widget.options.length >= _searchFrom)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
              child: UiText(kind: TextKind.search, icon: 'search', placeholder: context.t('common.search'), value: _term, onChanged: (now) => setState(() => _term = now)),
            ),
          if (shown.isEmpty)
            Padding(
              padding: const EdgeInsets.all(24),
              child: Text(context.t('common.nothing'), textAlign: TextAlign.center, style: Letter.note),
            ),
          Flexible(
            child: ListView.builder(
              shrinkWrap: shown.length < _searchFrom,
              padding: const EdgeInsets.only(bottom: 12),
              itemExtent: _rowHeight,
              itemCount: shown.length,
              itemBuilder: (context, at) {
                final option = shown[at];
                final on = _chosen.contains(option.value);
                return Semantics(
                  selected: on,
                  button: true,
                  child: InkWell(
                    onTap: () => _pick(option.value),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 20),
                      child: Row(
                        spacing: 12,
                        children: [
                          if (option.icon != null) UiIcon(option.icon!, size: 28, color: Shade.brand),
                          Expanded(
                            child: Text(option.label, maxLines: 1, overflow: TextOverflow.ellipsis, style: on ? Letter.strong.on(Shade.brand) : Letter.body),
                          ),
                          if (on) UiIcon('check', color: Shade.brand),
                        ],
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
