import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../application/occasions_api.dart';
import '../../domain/occasion.dart';

/// Pets as faces to choose from.
List<Choice> petChoices(List<PetSummary> pets) => [for (final pet in pets) (value: pet.id, label: pet.name, icon: pet.species.icon, media: pet.photo)];

/// Planning an occasion and changing it: who and what, when and where, then the details.
class OccasionForm extends StatefulWidget {
  const OccasionForm({super.key, this.occasion, this.pets = const []});

  final Occasion? occasion;

  /// The pets that may host a new occasion.
  final List<PetSummary> pets;

  @override
  State<OccasionForm> createState() => _OccasionFormState();
}

class _OccasionFormState extends State<OccasionForm> {
  static const _week = 7;
  static const _hour = 'T16:00';

  Occasion? get _one => widget.occasion;

  /// Names of the ancestors a couple shares. The owner decides, knowing who they are.
  String? _common;
  String _suggested = '';

  bool _isMarriage(FormController form) => form.text('kind') == 'marriage';

  /// A name to start from, until the owner writes their own.
  void _suggest(FormController form) {
    final kind = form.text('kind');
    final host = widget.pets.where((pet) => pet.id == form.text('host_pet_id')).firstOrNull;
    final title = form.text('title') ?? '';
    form.require('guest_code', on: kind == 'marriage');
    if (kind == null || host == null || title.isNotEmpty && title != _suggested) return;
    _suggested = context.t('occasion.name.$kind', {'name': host.name});
    form.change('title', _suggested);
  }

  void _refused(FormController form) {
    final refusal = form.refusal;
    if (refusal?.code == 'kinship') setState(() => _common = context.show.join(refusal!.meta.words('common')));
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = _one;
    return UiForm(
      to: (_) => one == null ? OccasionsApi.plan : OccasionsApi.one(one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: {
        if (one == null) ...{'host_pet_id': widget.pets.length == 1 ? widget.pets.first.id : null, 'kind': null, 'guest_code': '', 'accept_kinship': false},
        'title': one?.title ?? '',
        'starts_at': one == null ? '${Calendar.day(_week)}$_hour' : Calendar.minute(one.startsAt),
        ...Address.fields(one?.address ?? context.kernel.session.me?.address),
        'about': one?.about ?? '',
        'photo_id': one?.photo?.id,
        'is_public': one?.isPublic ?? true,
        'max_guests': one?.maxGuests,
      },
      required: {if (one == null) ...{'host_pet_id', 'kind'}, 'title', 'starts_at', 'governorate_id'},
      shape: (values) => {...values, 'starts_at': Calendar.moment(values.maybe('starts_at'))},
      watch: const {'kind'},
      accepts: (form) => _common == null || form['accept_kinship'] == true,
      ask: (form) => Question(
        t(one == null ? 'occasion.new_ask' : 'occasion.save_ask', {'title': form.text('title')}),
        body: _common == null ? null : t('family.kin_body', {'names': _common}),
        yes: t(one == null ? 'common.yes_add' : 'common.yes_save'),
        icon: 'party-popper',
      ),
      send: t(one == null ? 'occasion.create' : 'common.save'),
      sendIcon: 'party-popper',
      onRefused: _refused,
      onSaved: (envelope, _) => context.leave('/app/occasions/${Occasion(envelope['data'] as Json).id}'),
      steps: [
        if (one == null) FormStep(label: t('occasion.step.who'), icon: 'paw-print', names: const {'host_pet_id', 'kind', 'guest_code'}, fields: _who),
        FormStep(
          label: t('occasion.step.when'),
          icon: 'calendar-clock',
          names: const {'title', 'starts_at', 'governorate_id', 'city_id', 'district', 'address', 'location'},
          fields: (_) => [
            UiText(name: 'title', icon: 'pencil', length: 80, label: t('occasion.title')),
            UiDate(name: 'starts_at', kind: DateKind.minute, icon: 'calendar-clock', min: Calendar.minute(), label: t('occasion.when')),
            UiPlace(pin: true, pinLabel: t('occasion.pin')),
          ],
        ),
        FormStep(label: t('occasion.step.more'), icon: 'notebook-pen', names: const {}, fields: _more),
      ],
    );
  }

  List<Widget> _who(FormController form) {
    final t = context.t;
    final marriage = _isMarriage(form);
    return [
      UiChoice(name: 'kind', label: t('occasion.what'), choices: choicesOf(Looks.occasions, (kind) => t('occasion.kind.$kind')), onChanged: (_) => _suggest(form)),
      UiChoice(name: 'host_pet_id', label: t(marriage ? 'occasion.first_partner' : 'occasion.which_pet'), choices: petChoices(widget.pets), onChanged: (_) => _suggest(form)),
      if (marriage) UiText(name: 'guest_code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('occasion.second_partner'), hint: t('occasion.guest_code_hint')),
    ];
  }

  List<Widget> _more(FormController form) {
    final t = context.t;
    final marriage = _one == null ? _isMarriage(form) : _one!.kind == 'marriage';
    return [
      UiText(name: 'about', rows: 4, length: 1000, label: t('occasion.about')),
      UiPhoto(name: 'photo_id', collection: 'pet', current: _one?.photo, label: t('occasion.photo')),
      UiToggle(name: 'is_public', icon: 'globe', label: t('occasion.is_public')),
      if (!marriage) UiText(name: 'max_guests', kind: TextKind.whole, icon: 'users', label: t('occasion.max_guests')),
      if (_common != null) UiToggle(name: 'accept_kinship', icon: 'triangle-alert', label: t('occasion.kin_accept', {'names': _common})),
    ];
  }
}
