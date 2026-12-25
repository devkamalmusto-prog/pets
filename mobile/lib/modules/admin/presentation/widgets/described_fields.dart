import '../../../../core/application/words.dart';
import '../../../../core/presentation/icons/shapes.dart';
import '../../../../core/presentation/ui.dart';
import '../../domain/admin.dart';

/// Inputs drawn from the fields the API describes. Used by every managed list and every group of settings.
class DescribedFields extends StatelessWidget {
  const DescribedFields(this.fields, {super.key, required this.label, required this.choice, this.hint, this.pictures = const {}, this.locked = const {}});

  final List<ReferenceField> fields;
  final String Function(String name) label;

  /// How a choice is shown.
  final (String label, String? icon) Function(String choice, ReferenceField field) choice;
  final String? Function(ReferenceField field)? hint;
  final Json pictures;

  /// Fields that cannot change any more.
  final Set<String> locked;

  static const _longest = {'body': 8};
  static final _shapes = [for (final name in iconShapes.keys) Option.of(name, name, icon: name)];

  /// How each plain field is typed.
  static const _inputs = <String, (String icon, TextKind kind)>{
    'text': ('pencil', TextKind.text),
    'number': ('hash', TextKind.whole),
    'money': ('circle-dollar-sign', TextKind.decimal),
    'link': ('link', TextKind.link),
    'place': ('link', TextKind.link),
  };

  /// Words come first. Switches close the form.
  static int _turn(ReferenceField field) => field.isSpoken
      ? 0
      : field.type == 'toggle'
      ? 2
      : 1;

  List<Option> _options(ReferenceField field) => [
    for (final value in field.choices)
      if (choice(value, field) case (final label, final icon)) Option.of(value, label, icon: icon),
  ];

  Widget _input(BuildContext context, ReferenceField field) {
    final (name, words, about) = (field.name, label(field.name), hint?.call(field));
    return switch (field.type) {
      'translated' || 'translated_long' => _Spoken(name, label: words, hint: about, rows: field.type == 'translated' ? 1 : _longest[name] ?? 4),
      'toggle' => UiToggle(name: name, label: words, hint: about),
      'pin' => UiPin(name: name, label: words),
      'order' => UiOrder(name: name, label: words, hint: about, options: _options(field)),
      'color' => UiColor(name: name, label: words, hint: about),
      'date' => UiDate(name: name, label: words, hint: about),
      'picture' => Builder(
        builder: (context) =>
            UiPhoto(name: name, collection: 'site', icon: 'image', label: words, hint: about, current: pictures.one('${FormScope.maybeOf(context)!.form[name]}', Media.new)),
      ),
      'reference' => UiSelect(name: name, list: field.options, icon: 'network', label: words),
      'icon' => UiSelect(name: name, options: _shapes, icon: 'list-checks', label: words),
      'choice' || 'choices' => UiSelect(name: name, options: _options(field), many: field.type == 'choices', locked: locked.contains(name), icon: 'list-checks', label: words),
      final type => _plain(name, _inputs[type] ?? _inputs['text']!, words, about),
    };
  }

  static Widget _plain(String name, (String, TextKind) how, String label, String? hint) => UiText(name: name, icon: how.$1, kind: how.$2, label: label, hint: hint);

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 14,
    children: [
      for (final turn in [0, 1, 2])
        for (final field in fields)
          if (_turn(field) == turn) KeyedSubtree(key: ValueKey(field.name), child: _input(context, field)),
    ],
  );
}

/// One text in both languages.
class _Spoken extends StatelessWidget {
  const _Spoken(this.name, {required this.label, required this.rows, this.hint});

  final String name;
  final String label;
  final int rows;
  final String? hint;

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    builder: (context, link) => SpokenInputs(
      link.value is Json ? link.value! as Json : const {},
      label: label,
      rows: rows,
      hint: link.status.state == FieldState.bad ? link.status.message : hint,
      onChanged: link.change,
    ),
  );
}

/// The same words side by side in every language of the platform.
class SpokenInputs extends StatelessWidget {
  const SpokenInputs(this.words, {super.key, required this.onChanged, this.label, this.hint, this.rows = 4, this.length, this.below});

  final Json words;
  final ValueChanged<Json> onChanged;
  final String? label;
  final String? hint;
  final int rows;
  final int? length;

  /// Something under each language, such as a way back to the original.
  final Widget? Function(String language)? below;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [
      for (final code in Words.languages) ...[
        UiText(
          key: ValueKey(code),
          icon: 'languages',
          rows: rows,
          length: length,
          label: label == null ? context.t('languages.$code') : '$label (${context.t('languages.$code')})',
          hint: hint,
          value: words.text(code),
          onChanged: (now) => onChanged({...words, code: now}),
        ),
        ?below?.call(code),
      ],
    ],
  );
}
