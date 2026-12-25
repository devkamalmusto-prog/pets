import '../../../../core/application/kernel.dart';
import '../../../../core/presentation/ui.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_choices.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../domain/family.dart';
import '../widgets/kinship.dart';

/// A mating of the past or one that is planned. With the other keeper's word it stands in both trees.
class MatingPage extends StatelessWidget {
  const MatingPage(this.id, {super.key, this.mating});

  final String id;

  /// The one to edit. Without it, a new one is written.
  final String? mating;

  @override
  Widget build(BuildContext context) => PetSheet(
    id,
    tab: 'family',
    title: context.t(mating == null ? 'family.mating' : 'family.mating_edit_title'),
    sub: context.t('family.mating_sub'),
    beside: [if (mating != null) FamilyApi.mating(mating!)],
    children: (context, pet) => [
      if (mating == null)
        _New(pet)
      else
        Load(
          FamilyApi.mating(mating!),
          fresh: true,
          builder: (context, row, _) => _form(context, pet: pet, mating: row),
        ),
    ],
  );
}

Widget _form(BuildContext context, {required Pet pet, Mating? mating, Json who = const {}, List<Widget> fields = const [], Key? key}) {
  final t = context.t;
  final kernel = context.kernel;
  void leave(Kernel kernel) => kernel.navigation.leave(PetSheet.home(pet.id, 'family'));
  return UiForm(
    key: key,
    to: (_) => mating == null ? FamilyApi.addMating(pet.id) : FamilyApi.mating(mating.id),
    verb: mating == null ? Verb.post : Verb.put,
    initial: {...who, 'met_on': mating == null ? Calendar.day() : mating.metOn, 'note': mating?.note ?? ''},
    required: {...who.keys},
    ask: (_) => Question(t(mating == null ? 'family.mating_ask' : 'family.mating_edit'), body: t('family.mating_body'), yes: t('common.yes_save'), icon: 'heart'),
    send: t('common.save'),
    sendIcon: 'heart',
    onSaved: (_, _) => leave(kernel),
    onRefused: (form) async {
      if (await askKinship(kernel, form, FamilyApi.addMating(pet.id))) leave(kernel);
    },
    builder: (context, _) => [
      ...fields,
      UiDate(name: 'met_on', label: t('family.met_on'), hint: t('family.met_on_hint')),
      UiText(name: 'note', icon: 'notebook-pen', length: 300, label: t('record.notes')),
    ],
  );
}

class _New extends StatefulWidget {
  const _New(this.pet);

  final Pet pet;

  @override
  State<_New> createState() => _NewState();
}

class _NewState extends State<_New> {
  static const _ways = {'code': 'qr-code', 'mine': 'paw-print', 'find': 'search'};

  String _way = _ways.keys.first;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final pet = widget.pet;
    final other = pet.gender == 'male' ? 'female' : 'male';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiTabs(
          tabs: [for (final MapEntry(:key, value: icon) in _ways.entries) (key: key, label: t('family.mate_by.$key'), icon: icon, count: 0)],
          open: _way,
          onOpen: (key) => setState(() => _way = key),
        ),
        if (_way == 'code')
          _form(
            context,
            key: const ValueKey('code'),
            pet: pet,
            who: const {'mate_code': ''},
            fields: [UiText(name: 'mate_code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('family.mate_code'), hint: t('family.code_hint'))],
          )
        else
          Load(
            _way == 'mine' ? PetsApi.mine : PetsApi.all,
            key: ValueKey(_way),
            query: _way == 'mine' ? const {'per_page': 50} : {'seeks_mate': 1, 'species_id': pet.species.id, 'gender': other, 'per_page': 12},
            builder: (context, rows, _) {
              final fit = [
                for (final one in rows)
                  if (one.id != pet.id && one.species.id == pet.species.id && one.gender == other) one,
              ];
              return fit.isEmpty
                  ? UiEmpty(icon: 'heart', title: t('family.no_mate_$_way'))
                  : _form(
                      context,
                      pet: pet,
                      who: const {'mate_id': null},
                      fields: [UiChoice(name: 'mate_id', label: t('family.mate'), choices: petChoices(fit))],
                    );
            },
          ),
      ],
    );
  }
}

/// Links a child that already has a card, whoever keeps it now.
class ChildPage extends StatelessWidget {
  const ChildPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return PetSheet(
      id,
      tab: 'family',
      title: t('family.child_title'),
      sub: t('family.child_sub'),
      children: (context, pet) => [
        UiForm(
          to: (_) => FamilyApi.children(id),
          initial: const {'child_code': ''},
          required: const {'child_code'},
          ask: (_) => Question(t('family.child_ask', {'name': pet.name}), body: t('family.link_body'), yes: t('common.yes_send'), icon: 'baby'),
          send: t('family.link'),
          sendIcon: 'link',
          onSaved: (_, _) => context.leave(PetSheet.home(id, 'family')),
          builder: (context, _) => [UiText(name: 'child_code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('family.child_code'), hint: t('family.code_hint'))],
        ),
        UiButton(t('family.child_written'), icon: 'pencil', tone: ButtonTone.line, to: '/app/pets/$id/family/relatives/new?kind=child'),
      ],
    );
  }
}
