import '../../../../core/presentation/ui.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../domain/family.dart';
import '../widgets/kinship.dart';

/// Joins the card of a father or a mother by its code. Its owner has to agree.
class ParentPage extends StatelessWidget {
  const ParentPage(this.id, {super.key, required this.mother});

  final String id;
  final bool mother;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return PetSheet(
      id,
      tab: 'family',
      title: t('family.link_title', {'role': t('family.role.${mother ? 'd' : 's'}')}),
      children: (context, _) => [
        UiForm(
          to: (_) => FamilyApi.parents(id),
          initial: {'role': mother ? 'dam' : 'sire', 'parent_code': ''},
          required: const {'parent_code'},
          ask: (_) => Question(t('family.link_ask'), body: t('family.link_body'), yes: t('common.yes_send'), icon: 'link'),
          send: t('family.link'),
          sendIcon: 'link',
          onSaved: (_, _) => context.leave(PetSheet.home(id, 'family')),
          builder: (context, _) => [UiText(name: 'parent_code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('pet.code'), hint: t('family.code_hint'))],
        ),
      ],
    );
  }
}

/// A relative without a card: from before the platform, or one whose owner is unknown.
class RelativePage extends StatelessWidget {
  const RelativePage(this.id, this.relative, {super.key, this.place, this.kind});

  final String id;

  /// The relative to edit, or "new".
  final String relative;
  final String? place;
  final String? kind;

  static final _places = RegExp(r'^[sd]{1,3}$');
  static const _kinds = {'sibling', 'child', 'mate'};
  static const _great = 3;

  @override
  Widget build(BuildContext context) {
    if (relative != 'new') return LoadPage(FamilyApi.relative(id, relative), fresh: true, beside: [PetsApi.one(id)], builder: _page);
    return _page(context, null);
  }

  Widget _page(BuildContext context, WrittenRelative? one) {
    final t = context.t;
    final place = one?.place ?? (_places.hasMatch(this.place ?? '') ? this.place : null);
    final kind =
        one?.kind ??
        (place != null
            ? 'ancestor'
            : _kinds.contains(this.kind)
            ? this.kind!
            : _kinds.first);
    final title = one != null
        ? t('family.edit_title', {'name': one.name})
        : place != null
        ? t('family.write_title', {'role': t('family.role.${place.length == _great ? 'great_${place[_great - 1]}' : place}')})
        : t('family.add.$kind');
    return PetSheet(id, tab: 'family', title: title, children: (context, pet) => [_form(context, pet, one, kind, place)]);
  }

  Widget _form(BuildContext context, Pet pet, WrittenRelative? one, String kind, String? place) {
    final t = context.t;
    return UiForm(
      to: (_) => one == null ? FamilyApi.relatives(id) : FamilyApi.relative(id, one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: {
        'name': one?.name ?? '',
        'gender': one?.gender,
        'breed_id': one == null ? pet.breedId : one.breed?.id,
        'photo_id': one?.photo?.id,
        'birth_year': one?.birthYear,
        'note': one?.note ?? '',
      },
      required: const {'name'},
      shape: (values) => {...values, 'kind': kind, 'place': place},
      ask: (form) => Question(t('family.write_ask', {'name': form.text('name')}), yes: t(one == null ? 'common.yes_add' : 'common.yes_save'), icon: 'network'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave(PetSheet.home(id, 'family')),
      builder: (context, _) => [
        UiPhoto(name: 'photo_id', collection: 'pet', current: one?.photo, label: t('family.photo')),
        UiText(name: 'name', icon: 'paw-print', length: 60, label: t('family.name')),
        if (kind != 'ancestor') UiChoice(name: 'gender', small: true, columns: 2, label: t('pet.gender'), choices: choicesOf(Looks.genders, (key) => t('pet.$key'))),
        UiSelect(name: 'breed_id', list: 'breeds', icon: 'dna', parent: pet.species.id, label: t('filters.breed')),
        UiText(name: 'birth_year', kind: TextKind.whole, icon: 'cake', length: 4, label: t('family.birth_year')),
        UiText(name: 'note', rows: 2, length: 300, label: t('record.notes'), placeholder: t('family.note_hint')),
      ],
    );
  }
}

/// A birth registers every newborn with its own card at once.
class LitterPage extends StatelessWidget {
  const LitterPage(this.id, {super.key, this.mating});

  final String id;

  /// An agreed mating already names the father.
  final String? mating;

  static const _most = 20;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    int count(FormController form) => (form['newborns']! as List).length;
    Widget form(Mating? mating) {
      final due = mating?.expectedOn;
      return UiForm(
        to: (_) => FamilyApi.litters(id),
        initial: {
          'born_on': due != null && due.compareTo(Calendar.day()) < 0 ? due : Calendar.day(),
          if (mating == null) 'sire_code': '' else 'mating_id': mating.id,
          'newborns': const [
            {'name': '', 'gender': null},
          ],
        },
        required: const {'born_on'},
        accepts: (form) => (form['newborns']! as List).every((row) => (row as Json).text('name').trim().isNotEmpty),
        ask: (form) => Question(t('family.birth_ask', const {}, count(form)), body: t('family.birth_body'), yes: t('common.yes_add'), icon: 'baby'),
        send: t('common.save'),
        sendIcon: 'check',
        onRefused: (form) async {
          final kernel = context.kernel;
          if (await askKinship(kernel, form, FamilyApi.litters(id))) kernel.navigation.leave(PetSheet.home(id, 'family'));
        },
        onSaved: (_, _) => context.leave(PetSheet.home(id, 'family')),
        builder: (context, _) => [
          UiDate(name: 'born_on', icon: 'cake', max: Calendar.day(), label: t('family.born_on')),
          if (mating != null)
            UiRow(
              title: t('family.father', {'name': mating.male.name}),
              lead: UiAvatar(media: mating.male.photo, icon: mating.male.species.icon, size: 48),
            )
          else
            UiText(name: 'sire_code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('family.sire_code')),
          FormRows(
            name: 'newborns',
            least: 1,
            most: _most,
            add: t('family.add_newborn'),
            blank: const {'name': '', 'gender': null},
            inputs: (at, row, edit) => [
              UiText(icon: 'baby', length: 40, placeholder: t('family.newborn', {'n': at + 1}), value: row.text('name'), onChanged: (now) => edit({'name': now})),
              UiChoice(small: true, columns: 2, choices: choicesOf(Looks.genders, (key) => t('pet.$key')), value: row.maybe('gender'), onChanged: (now) => edit({'gender': now})),
            ],
          ),
        ],
      );
    }

    return PetSheet(
      id,
      tab: 'family',
      title: t('family.birth'),
      sub: t('family.litters_body'),
      beside: [if (mating != null) FamilyApi.mating(mating!)],
      children: (context, _) => [if (mating == null) form(null) else Load(FamilyApi.mating(mating!), builder: (_, row, _) => form(row))],
    );
  }
}
