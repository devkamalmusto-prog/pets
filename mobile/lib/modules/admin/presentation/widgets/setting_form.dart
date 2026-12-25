import 'dart:convert';

import '../../../../core/application/platform.dart';
import '../../../../core/presentation/ui.dart';
import '../../application/control_api.dart';
import '../../domain/admin.dart';
import '../../domain/control.dart';
import '../../domain/designed_admin.dart';
import 'described_fields.dart';
import 'look_preview.dart';

/// One group of settings, drawn from what the API says about it. A saved change shows everywhere at once.
class SettingFields extends StatefulWidget {
  const SettingFields(this.group, {super.key, this.tab});

  final SettingForm group;
  final String? tab;

  @override
  State<SettingFields> createState() => _SettingFieldsState();
}

class _SettingFieldsState extends State<SettingFields> {
  static final _numbered = RegExp(r'^(\w+)_(\d+)$');
  static const _links = {'site', 'owner', 'vet', 'footer'};

  SettingForm get _group => widget.group;
  late final Map<String, (String, List<String>)> _parts = formParts[_group.key] ?? const {};
  late String? _open = _parts.containsKey(widget.tab) ? widget.tab : _parts.keys.firstOrNull;
  bool get _isLook => _group.key == 'look';
  late final Platform _platform;

  @override
  void initState() {
    super.initState();
    _platform = context.kernel.platform;
  }

  String _name(BuildContext context) => context.t('control.group.${_group.key}');

  /// Numbered fields, such as the third colour of the codes, share one name.
  String _label(BuildContext context, String name) {
    final t = context.t;
    final shared = _numbered.firstMatch(name);
    final key = 'control.field.${shared?[1]}_n';
    return shared != null && t.has(key) ? t(key, {'n': shared[2]}) : t('control.field.$name');
  }

  String? _hint(BuildContext context, ReferenceField field) {
    final (t, show) = (context.t, context.show);
    final own = 'control.hint.${field.name}';
    if (t.has(own)) return t(own);
    if (field.type == 'place') return t('admin.place_hint');
    return switch (field.between) {
      (final from, final to) => t('control.between', {'from': show.number(from), 'to': show.number(to)}),
      null => null,
    };
  }

  static (String, String?) _choice(BuildContext context, String key, ReferenceField field) {
    final t = context.t;
    return switch (field.name) {
      'sections' => (t('control.section.$key'), placeIcons[key]),
      'doors' => (t('home.doors.$key'), doorLinks[key]?.$2),
      final name when _links.contains(name) => (t('nav.$key'), (menuLinks[name] ?? menuLinks['site']!)[key]?.$2),
      _ => (t('nav.$key'), null),
    };
  }

  /// Colours and sizes show on the whole app while they are chosen.
  void _preview(FormController form) {
    if (_isLook) _platform.preview({..._group.values, ...form.values});
  }

  @override
  void dispose() {
    if (_isLook) WidgetsBinding.instance.addPostFrameCallback((_) => _platform.preview(null));
    super.dispose();
  }

  Future<void> _reset() async {
    final (t, kernel) = (context.t, context.kernel);
    final done = await kernel.act(
      Verb.delete,
      ControlApi.group(_group.key),
      ask: Question(t('control.reset_ask', {'name': _name(context)}), body: t('control.reset_body'), yes: t('control.reset_yes'), icon: 'undo-2', tone: Tone.red),
    );
    if (done == null) return;
    kernel.platform.preview(null);
    await kernel.platform.load();
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final fields = _group.fields;
    final shown = _parts.isEmpty ? fields : fields.where((field) => _parts[_open]!.$2.contains(field.name)).toList();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiForm(
          key: ValueKey(jsonEncode(_group.values)),
          to: (_) => ControlApi.group(_group.key),
          verb: Verb.put,
          initial: fields.filled(_group.values),
          required: fields.plainRequired,
          watch: {if (_isLook) ..._group.values.keys},
          ask: (form) => Question(
            t('control.save_ask', {'name': _name(context)}),
            body: t(_group.key == 'service' && form['closed'] == true ? 'control.close_body' : 'control.save_body'),
            yes: t('common.yes_save'),
            icon: _group.icon,
          ),
          send: t('common.save'),
          sendIcon: 'check',
          onSaved: (_, _) => context.kernel.platform.load().ignore(),
          builder: (context, form) => [
            if (_parts.isNotEmpty)
              UiTabs(
                open: _open!,
                onOpen: (key) => setState(() => _open = key),
                tabs: [for (final MapEntry(:key, :value) in _parts.entries) (key: key, label: t('control.tab.$key'), icon: value.$1, count: 0)],
              ),
            if (_isLook) LookPreview(form, onChanged: () => _preview(form)),
            DescribedFields(
              shown,
              key: ValueKey(_open),
              label: (name) => _label(context, name),
              choice: (choice, field) => _choice(context, choice, field),
              hint: (field) => _hint(context, field),
              pictures: _group.pictures,
            ),
          ],
        ),
        if (_group.changed.isNotEmpty) UiButton(t('control.reset'), icon: 'undo-2', tone: ButtonTone.ghost, onTap: _reset),
      ],
    );
  }
}
