import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/tags_api.dart';
import '../../domain/designed_tags.dart';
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
            : Load(
                TagsApi.designs(id),
                fresh: true,
                builder: (context, designs, _) => _Studio(
                  pet,
                  design: designs.where((one) => one.id == design).firstOrNull,
                ),
              ),
      ],
    );
  }
}

/// Every part of a look: its shape, dots, colours, pictures and words.
class _Studio extends StatefulWidget {
  const _Studio(this.pet, {this.design});

  final Pet pet;
  final QrDesign? design;

  @override
  State<_Studio> createState() => _StudioState();
}

class _StudioState extends State<_Studio> {
  /// The form keeps the ids of the pictures, the drawing needs the pictures themselves.
  late Media? _picture = widget.design?.look.picture;
  late Media? _backdrop = widget.design?.look.backdrop;

  static const _height = 268.0;

  String _open = 'shape';

  Pet get _pet => widget.pet;
  late final Json _initial = _start();

  Json _start() {
    final look = {...plainLook(context.kernel.platform).raw, ...?widget.design?.look.raw}
      ..remove('picture')
      ..remove('backdrop');
    return {
      'name': widget.design?.name ?? context.t('tag.shape.card'),
      ...look,
      'caption': look['caption'] ?? '',
      'note': look['note'] ?? '',
      'picture_id': _picture?.id,
      'backdrop_id': _backdrop?.id,
    };
  }

  QrLook _lookOf(FormController form) => QrLook({
    ...form.values,
    'picture': _picture?.raw,
    'backdrop': _backdrop?.raw,
  });

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = widget.design;
    return UiForm(
      to: (_) => one == null ? TagsApi.add(_pet.id) : TagsApi.design(_pet.id, one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: _initial,
      required: {
        'name',
        'ink',
        'paper',
        'accent',
        if (_initial['center'] == 'picture') 'picture_id',
      },
      watch: _initial.keys.toSet(),
      accepts: (form) => _lookOf(form).isReadable,
      ask: (form) => Question(
        t('tag.save_ask', {'name': form.text('name')}),
        body: t('tag.save_body'),
        yes: t('common.yes_save'),
        icon: 'palette',
      ),
      send: t('tag.keep'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave('/app/pets/${_pet.id}/qr'),
      builder: (context, form) {
        final look = _lookOf(form);
        final tabs = {
          'shape': ('id-card', () => _shapes(context, form, look)),
          'dots': (
            'qr-code',
            () => [
              for (final part in ['dots', 'corners', 'pupils']) _options(context, form, look, part, label: t('tag.${part}_label')),
            ],
          ),
          'colors': ('palette', () => _paints(context, form, look)),
          'picture': ('image', () => _pictures(context, form, look)),
          'words': ('type', () => _words(context)),
        };
        return [
          UiStick(
            height: _height,
            head: ColoredBox(
              color: Shade.page,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 8,
                children: [
                  Expanded(child: _preview(context, form, look)),
                  UiTabs(
                    tabs: [for (final MapEntry(:key, :value) in tabs.entries) (key: key, label: t('tag.tab.$key'), icon: value.$1, count: 0)],
                    open: _open,
                    onOpen: (key) => setState(() => _open = key),
                  ),
                ],
              ),
            ),
            child: UiPanel(key: ValueKey(_open), children: tabs[_open]!.$2()),
          ),
        ];
      },
    );
  }

  List<Widget> _words(BuildContext context) {
    final t = context.t;
    return [
      UiText(name: 'caption', icon: 'type', length: 40, label: t('tag.caption'), placeholder: _pet.name, hint: t('tag.caption_hint')),
      UiText(name: 'note', icon: 'phone', length: 40, label: t('tag.note'), hint: t('tag.note_hint')),
      UiText(name: 'name', icon: 'tag', length: 60, label: t('tag.name')),
    ];
  }

  Widget _preview(BuildContext context, FormController form, QrLook look) => DecoratedBox(
    decoration: BoxDecoration(
      color: Shade.well,
      borderRadius: Shade.round(22),
    ),
    child: Padding(
      padding: const EdgeInsets.all(10),
      child: Column(
        spacing: 8,
        children: [
          Expanded(child: PetTag(_pet, look)),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            spacing: 8,
            children: [
              Flexible(
                child: UiTag(
                  context.t(
                    look.isReadable ? 'tag.readable' : 'tag.unreadable',
                  ),
                  icon: look.isReadable ? 'scan-line' : 'circle-alert',
                  tone: look.isReadable ? TagTone.mint : TagTone.red,
                ),
              ),
              UiButton(
                context.t('tag.surprise'),
                icon: 'shuffle',
                size: ButtonSize.sm,
                tone: ButtonTone.line,
                onTap: () => _dress(
                  form,
                  QrLook.surprise(tagColors(context.kernel.platform)),
                ),
              ),
            ],
          ),
        ],
      ),
    ),
  );

  void _dress(FormController form, Json part) => part.forEach(form.change);

  /// Every option is drawn with the choices made so far, so what you tap is what you get.
  Widget _options(
    BuildContext context,
    FormController form,
    QrLook look,
    String part, {
    String? label,
    ValueChanged<String>? onPick,
  }) => TagOptions(
    [
      for (final value in tagKinds[part]!)
        (
          value: value,
          label: context.t('tag.$part.$value'),
          look: look.but({part: value}),
        ),
    ],
    pet: _pet,
    label: label,
    bare: part != 'shape',
    chosen: form.text(part),
    onPick: onPick ?? (value) => form.change(part, value),
  );

  /// A short list of words with icons.
  Widget _choice(
    BuildContext context,
    String name, {
    required String group,
    String? label,
    Map<String, String>? icons,
    int columns = 2,
    bool small = true,
  }) => UiChoice(
    name: name,
    small: small,
    columns: columns,
    label: context.t('tag.${label ?? '${group}_label'}'),
    choices: [
      for (final MapEntry(:key, :value) in (icons ?? tagIcons[group]!).entries)
        (
          value: key,
          label: context.t('tag.$group.$key'),
          icon: value,
          media: null,
        ),
    ],
  );

  List<Widget> _shapes(
    BuildContext context,
    FormController form,
    QrLook look,
  ) => [
    _options(
      context,
      form,
      look,
      'shape',
      onPick: (shape) => _pickShape(context, form, shape),
    ),
    _choice(context, 'line', group: 'line'),
    if (qrFrames[look.shape]?.ornament != null) _choice(context, 'ornament', group: 'ornament', columns: 3),
  ];

  /// A look keeps the name of its shape until the owner writes another.
  void _pickShape(BuildContext context, FormController form, String shape) {
    final names = {
      for (final one in tagKinds['shape']!) context.t('tag.shape.$one'),
    };
    if (names.contains(form.text('name'))) form.change('name', context.t('tag.shape.$shape'));
    form.change('shape', shape);
  }

  /// Dark colours are judged against the ground, so a new ground asks about them again.
  void _askDark(FormController form) {
    for (final name in QrLook.darkNames) {
      if (form[name] != null) form.change(name, form[name]);
    }
  }

  static const _plainColors = {
    'ink_3': null,
    'ink_4': null,
    'eye': null,
    'pupil': null,
    'paper_2': null,
    'accent_2': null,
    'lettering': null,
  };

  List<Widget> _paints(BuildContext context, FormController form, QrLook look) {
    final t = context.t;
    UiColor color(String name, {String? label, String? none}) => UiColor(
      name: name,
      label: label ?? t('tag.$name'),
      none: none == null ? null : t('tag.$none'),
      onChanged: name.startsWith('paper') ? (_) => _askDark(form) : null,
    );
    return [
      UiGrid(
        columns: 5,
        spacing: 8,
        children: [
          for (final paint in tagColors(context.kernel.platform))
            UiTap(
              label: paint.inks.join(' '),
              radius: 16,
              color: Shade.parse(paint.paper),
              border: true,
              borderColor: Shade.parse(paint.accent),
              selected: paint.raw.entries.every(
                (part) => form[part.key] == part.value,
              ),
              onTap: () => _dress(form, {...paint.raw, ..._plainColors}),
              child: SizedBox(
                height: 54,
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    for (final ink in paint.inks)
                      UiIcon(
                        'paw-print',
                        size: paint.inks.length > 1 ? 22 : 32,
                        color: Shade.parse(ink),
                      ),
                  ],
                ),
              ),
            ),
        ],
      ),
      UiGrid(
        columns: 2,
        children: [
          color('ink'),
          for (final (at, name) in QrLook.inkNames.indexed.skip(1)) color(name, label: t('tag.ink_n', {'n': at + 1}), none: 'none'),
        ],
      ),
      if (look.inks.length > 1) _choice(context, 'blend', group: 'blend'),
      UiGrid(
        columns: 2,
        children: [
          color('eye', none: 'as_code'),
          color('pupil', none: 'as_corners'),
          color('lettering', none: 'as_code'),
          color('paper'),
          color('paper_2', none: 'none'),
          color('accent'),
          color('accent_2', none: 'none'),
        ],
      ),
    ];
  }

  List<Widget> _pictures(
    BuildContext context,
    FormController form,
    QrLook look,
  ) {
    final t = context.t;
    final photo = _pet.photo;
    void behind(Media? media) {
      setState(() => _backdrop = media);
      form.change('backdrop_id', media?.id);
      _askDark(form);
    }

    return [
      UiChoice(
        name: 'center',
        label: t('tag.center_label'),
        onChanged: (center) => form.require('picture_id', on: center == 'picture'),
        choices: [
          for (final MapEntry(:key, :value) in tagIcons['center']!.entries)
            if (key != 'photo' || photo != null)
              (
                value: key,
                label: t('tag.center.$key'),
                icon: key == 'species' ? _pet.species.icon : value,
                media: null,
              ),
        ],
      ),
      if (look.center == 'picture')
        UiPhoto(
          name: 'picture_id',
          collection: 'design',
          icon: 'image',
          current: _picture,
          label: t('tag.picture'),
          onPicked: (media) => setState(() => _picture = media),
        ),
      if (look.center != 'none')
        _choice(
          context,
          'center_size',
          group: 'size',
          icons: const {
            'small': 'minus',
            'medium': 'circle-dot',
            'large': 'plus',
          },
          columns: 3,
        ),
      if (look.hasPhoto)
        _choice(
          context,
          'center_edge',
          group: 'edge',
          icons: const {'round': 'circle-dot', 'soft': 'square'},
        ),
      UiPhoto(
        name: 'backdrop_id',
        collection: 'design',
        icon: 'image',
        wide: true,
        current: _backdrop,
        label: t('tag.backdrop'),
        hint: t('tag.backdrop_hint'),
        onPicked: behind,
      ),
      if (photo != null && _backdrop?.id != photo.id)
        UiButton(
          t('tag.use_photo', {'name': _pet.name}),
          icon: 'camera',
          tone: ButtonTone.soft,
          wide: true,
          onTap: () => behind(photo),
        ),
      if (_backdrop != null)
        UiChoice(
          small: true,
          columns: 2,
          label: t('tag.veil_label'),
          value: '${form['veil']}',
          onChanged: (veil) {
            form.change('veil', int.parse('$veil'));
            _askDark(form);
          },
          choices: [
            for (final veil in tagVeils)
              (
                value: '$veil',
                label: t('unit.percent', {'n': veil}),
                icon: 'qr-code',
                media: null,
              ),
          ],
        ),
    ];
  }
}
