import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/tags_api.dart';
import '../../domain/tag.dart';
import '../widgets/pet_tag.dart';
import '../widgets/qr_tag.dart';

/// The look of a code, drawn again with every touch.
class StudioPage extends StatelessWidget {
  const StudioPage(this.id, this.design, {super.key});

  final String id;

  /// The design to change, or "new".
  final String design;

  @override
  Widget build(BuildContext context) {
    final isNew = design == 'new';
    return PetSheet(
      id,
      bare: true,
      back: '/app/pets/$id/qr',
      title: context.t(isNew ? 'tag.new' : 'tag.edit'),
      beside: [if (!isNew) TagsApi.designs(id)],
      children: (context, pet) => [
        isNew
            ? _Studio(pet)
            : Load(TagsApi.designs(id), fresh: true, builder: (context, designs, _) => _Studio(pet, design: designs.where((one) => one.id == design).firstOrNull)),
      ],
    );
  }
}

class _Studio extends StatelessWidget {
  const _Studio(this.pet, {this.design});

  final Pet pet;
  final QrDesign? design;

  static const _look = {'shape', 'dots', 'corners', 'center', 'ink', 'paper', 'accent', 'caption'};
  static const _colors = {'ink', 'paper', 'accent'};
  static const _height = 230.0;

  static QrLook _lookOf(FormController form) => QrLook({for (final name in _look) name: form[name]});

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = design;
    return UiForm(
      to: (_) => one == null ? TagsApi.add(pet.id) : TagsApi.design(pet.id, one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: {'name': one?.name ?? t('tag.shape.card'), ...plainLook(context.kernel.platform).raw, ...?one?.look.raw, 'caption': one?.look.caption ?? ''},
      required: const {'name', ..._colors},
      watch: const {..._look, 'name'},
      ask: (form) => Question(t('tag.save_ask', {'name': form.text('name')}), body: t('tag.save_body'), yes: t('common.yes_save'), icon: 'palette'),
      send: t('tag.keep'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave('/app/pets/${pet.id}/qr'),
      builder: (context, form) {
        final look = _lookOf(form);
        return [
          SizedBox(height: _height, child: Center(child: PetTag(pet, look))),
          UiTabbed(
            tabs: [
              _tab(context, 'shape', 'id-card', () => [_options(context, form, look, 'shape', QrLook.shapes.keys, (shape) => _pickShape(context, form, shape))]),
              _tab(
                context,
                'dots',
                'qr-code',
                () => [
                  _options(context, form, look, 'dots', QrLook.dotKinds, (dots) => form.change('dots', dots), label: t('tag.tab.dots')),
                  _options(context, form, look, 'corners', QrLook.cornerKinds, (corners) => form.change('corners', corners), label: t('tag.corners_label')),
                ],
              ),
              _tab(context, 'colors', 'palette', () => _paints(context, form, look)),
              _tab(
                context,
                'words',
                'type',
                () => [
                  UiChoice(
                    name: 'center',
                    label: t('tag.center_label'),
                    choices: [
                      for (final MapEntry(:key, :value) in QrLook.centers.entries)
                        if (key != 'photo' || pet.photo != null) (value: key, label: t('tag.center.$key'), icon: key == 'species' ? pet.species.icon : value, media: null),
                    ],
                  ),
                  UiText(name: 'caption', icon: 'type', length: 40, label: t('tag.caption'), placeholder: pet.name, hint: t('tag.caption_hint')),
                  UiText(name: 'name', icon: 'tag', length: 60, label: t('tag.name')),
                ],
              ),
            ],
          ),
        ];
      },
    );
  }

  TabView _tab(BuildContext context, String key, String icon, List<Widget> Function() children) =>
      (key: key, label: context.t('tag.tab.$key'), icon: icon, count: 0, children: (_) => children());

  /// Every option is drawn with the choices made so far, so what you tap is what you get.
  Widget _options(BuildContext context, FormController form, QrLook look, String part, Iterable<String> values, ValueChanged<String> onPick, {String? label}) => TagOptions(
    [for (final value in values) (value: value, label: context.t('tag.$part.$value'), look: look.but({part: value}))],
    pet: pet,
    label: label,
    bare: part != 'shape',
    chosen: form.text(part),
    onPick: onPick,
  );

  /// A look keeps the name of its shape until the owner writes another.
  void _pickShape(BuildContext context, FormController form, String shape) {
    final names = {for (final one in QrLook.shapes.keys) context.t('tag.shape.$one')};
    if (names.contains(form.text('name'))) form.change('name', context.t('tag.shape.$shape'));
    form.change('shape', shape);
  }

  List<Widget> _paints(BuildContext context, FormController form, QrLook look) {
    final t = context.t;
    return [
      UiWrap([
        for (final pair in tagColors(context.kernel.platform))
          UiTap(
            label: pair.ink,
            radius: 18,
            color: Shade.parse(pair.paper),
            border: true,
            borderColor: Shade.parse(pair.accent),
            selected: pair.ink == look.ink && pair.paper == look.paper && pair.accent == look.accent,
            onTap: () {
              for (final name in _colors) {
                form.change(name, pair.raw[name]);
              }
            },
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: UiIcon('paw-print', size: 34, color: Shade.parse(pair.ink)),
            ),
          ),
      ]),
      // Ink is judged against its paper, so a new paper asks about the ink again.
      for (final name in _colors) UiColor(name: name, label: t('tag.$name'), onChanged: name == 'paper' ? (_) => form.change('ink', form['ink']) : null),
    ];
  }
}
