import '../../../../core/presentation/ui.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../domain/family.dart';
import 'family_tree.dart';
import 'mating_row.dart';

/// The tree the owner builds: cards linked by their code, and relatives they write themselves.
class FamilyDesk extends StatelessWidget {
  const FamilyDesk(this.pet, {super.key});

  final Pet pet;

  String get _base => '/app/pets/${pet.id}/family';

  /// What can be added besides the tapped places: where each opens, and its icon.
  static const _more = {
    'sibling': ('relatives/new?kind=sibling', 'users'),
    'mate': ('relatives/new?kind=mate', 'user-plus'),
    'child': ('child', 'baby'),
    'mating': ('mating', 'heart'),
  };
  static const _roles = {'s': 'sire', 'd': 'dam'};

  void _unlink(BuildContext context, String place) => context.kernel.act(
    Verb.delete,
    FamilyApi.parent(pet.id, _roles[place]!),
    ask: Question(context.t('family.unlink_ask', {'role': context.t('family.role.$place')}), yes: context.t('family.unlink_yes'), icon: 'unlink', tone: Tone.red),
  );

  void _erase(BuildContext context, FamilyNode node) => context.kernel.act(
    Verb.delete,
    FamilyApi.relative(pet.id, node.id),
    ask: Question(context.t('family.erase_ask', {'name': node.name}), yes: context.t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
  );

  /// A child with a card of its own leaves the family from either side.
  void _disown(BuildContext context, FamilyNode node) => context.kernel.act(
    Verb.delete,
    FamilyApi.child(pet.id, node.id),
    ask: Question(context.t('family.disown_ask', {'name': node.name}), body: context.t('family.disown_body'), yes: context.t('family.unlink_yes'), icon: 'unlink', tone: Tone.red),
  );

  /// What can be done with the place someone tapped: fill it, or change who is there.
  List<Widget> _actions(BuildContext context, Pedigree tree, String? place, FamilyNode? node) {
    final t = context.t;
    final parent = _roles.containsKey(place);
    if (node == null) {
      return [
        if (parent) UiButton(t('family.link'), icon: 'link', size: ButtonSize.sm, to: '$_base/parent?role=${_roles[place]}'),
        if (place != null)
          UiButton(t('family.write'), icon: 'pencil', size: ButtonSize.sm, tone: parent ? ButtonTone.soft : ButtonTone.brand, to: '$_base/relatives/new?place=$place'),
      ];
    }
    if (node.written && node.mine) {
      return [
        UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.soft, size: ButtonSize.sm, to: '$_base/relatives/${node.id}'),
        UiButton.icon('trash-2', label: t('common.delete'), size: ButtonSize.sm, onTap: () => _erase(context, node)),
      ];
    }
    final isChild = !node.written && tree.offspring.any((one) => one.id == node.id);
    return [
      if (parent || isChild)
        UiButton(t('family.unlink'), icon: 'unlink', tone: ButtonTone.line, size: ButtonSize.sm, onTap: () => parent ? _unlink(context, place!) : _disown(context, node)),
    ];
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Load(
      FamilyApi.pedigree(pet.id),
      waiting: const UiSkeleton(tall: true),
      builder: (context, tree, _) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 14,
        children: [
          Text(t('family.hint'), style: Letter.note),
          FamilyTree(
            chart: tree,
            pet: pet,
            pending: [
              for (final MapEntry(:key, :value) in _roles.entries)
                if (tree.pending.contains(value)) key,
            ],
            actions: (place, node) => _actions(context, tree, place, node),
          ),
          UiWrap([
            for (final MapEntry(:key, value: (to, icon)) in _more.entries) UiButton(t('family.add.$key'), icon: icon, tone: ButtonTone.soft, to: '$_base/$to'),
            if (pet.gender != 'male') UiButton(t('family.birth'), icon: 'plus', to: '$_base/litter'),
          ]),
          if (tree.matings.isNotEmpty) ...[UiHeading(t('family.matings'), icon: 'heart'), lines(tree.matings, (row) => MatingRow(row, pet: pet.id))],
          if (tree.litters.isNotEmpty) ...[
            UiHeading(t('family.litters'), icon: 'baby'),
            lines(
              tree.litters,
              (litter) => UiRow(
                icon: 'baby',
                tone: Tone.mint,
                title: show.join(litter.names),
                sub: litter.mate == null ? null : t('family.with', {'name': litter.mate}),
                when: show.date(litter.bornOn),
                state: litter.confirmed
                    ? UiTag(t('family.born', const {}, litter.count), icon: 'circle-check', tone: TagTone.mint)
                    : UiTag(t('family.waiting'), icon: 'clock', tone: TagTone.amber),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
