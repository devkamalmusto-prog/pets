import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';
import '../widgets/pet_desk.dart';
import '../widgets/pet_tile.dart';
import '../widgets/pet_sheet.dart';

/// The owner's first page: the pets as faces, and everything about the chosen one.
class OwnerHomePage extends StatefulWidget {
  const OwnerHomePage({super.key, this.pet});

  /// The pet a link asked for.
  final String? pet;

  @override
  State<OwnerHomePage> createState() => _OwnerHomePageState();
}

class _OwnerHomePageState extends State<OwnerHomePage> {
  static const _most = 30;

  late String? _chosen = widget.pet;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('owner.hello', {'name': context.kernel.session.me?.name.split(' ').first}), icon: 'paw-print'),
        Load(
          PetsApi.mine,
          query: const {'per_page': _most},
          waiting: const UiSkeleton(rows: 3, tall: true),
          builder: (context, pets, _) {
            if (pets.isEmpty) {
              return UiPanel(
                children: [
                  UiEmpty(
                    icon: 'paw-print',
                    title: t('owner.first'),
                    body: t('owner.first_body'),
                    actions: [UiButton(t('owner.add'), icon: 'plus', size: ButtonSize.lg, to: '/app/pets/new')],
                  ),
                ],
              );
            }
            final now = pets.where((pet) => pet.id == _chosen).firstOrNull ?? pets.first;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 16,
              children: [
                _Faces(pets, chosen: now.id, onChoose: (id) => setState(() => _chosen = id)),
                PetDesk(now.id, key: ValueKey(now.id)),
              ],
            );
          },
        ),
      ],
    );
  }
}

/// The pets as faces. One tap moves the whole screen to another pet.
class _Faces extends StatelessWidget {
  const _Faces(this.pets, {required this.chosen, required this.onChoose});

  final List<PetSummary> pets;
  final String chosen;
  final ValueChanged<String> onChoose;

  static const _face = 60.0;
  static const _width = 88.0;

  Widget _cell({required Widget picture, required String label, bool on = false, String? to, VoidCallback? onTap, Endpoint<Object?>? warm}) => SizedBox(
    width: _width,
    child: UiTap(
      to: to,
      onTap: onTap,
      warm: warm,
      selected: on,
      radius: 20,
      color: on ? Shade.well : Shade.clear,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
        child: Column(
          spacing: 4,
          children: [
            picture,
            Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.label.on(on ? Shade.brand : Shade.ink)),
          ],
        ),
      ),
    ),
  );

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
    scrollDirection: Axis.horizontal,
    child: Row(
      spacing: 4,
      children: [
        for (final pet in pets)
          _cell(
            picture: UiAvatar(
              media: pet.photo,
              icon: pet.species.icon,
              size: _face,
              ring: pet.isLost
                  ? Shade.red
                  : pet.isAgeVerified
                  ? Shade.mint
                  : null,
            ),
            label: pet.name,
            on: pet.id == chosen,
            warm: PetsApi.one(pet.id),
            onTap: () => onChoose(pet.id),
          ),
        _cell(
          picture: const UiWell('plus', size: _face),
          label: context.t('common.add'),
          to: '/app/pets/new',
        ),
      ],
    ),
  );
}

/// One pet of the owner, on a page of its own.
class PetPage extends StatelessWidget {
  const PetPage(this.id, {super.key, this.tab});

  final String id;
  final String? tab;

  @override
  Widget build(BuildContext context) => UiPage(
    children: [
      UiHead(context.t('nav.my_pets'), back: '/app/pets'),
      PetDesk(id, tab: tab),
    ],
  );
}

/// All pets of the person, with the deleted ones beside them.
class MyPetsPage extends StatelessWidget {
  const MyPetsPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('nav.my_pets'),
          icon: 'paw-print',
          actions: [UiButton(t('owner.add'), icon: 'plus', to: '/app/pets/new')],
        ),
        Kinds(
          open: start('tab'),
          kinds: [(key: 'current', label: t('common.current'), icon: 'paw-print', count: 0), (key: 'deleted', label: t('common.deleted'), icon: 'trash-2', count: 0)],
          builder: (context, tabs, deleted) => Filtered(
            const ['q', 'species_id'],
            start: start,
            placeholder: t('owner.search'),
            above: tabs,
            builder: (context, query) => Listing(
              PetsApi.mine,
              query: {...query, 'per_page': 12, if (deleted != null) 'trashed': 1},
              empty: t(deleted == null ? 'pet.none' : 'owner.none_deleted'),
              waiting: const UiSkeleton(tall: true),
              builder: (context, pets) => cards(
                pets,
                (pet) => deleted == null ? PetTile(pet, to: PetSheet.home(pet.id), warm: PetsApi.one(pet.id)) : _DeletedPet(pet),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

/// A deleted pet: it can come back, or go for good when nothing depends on it.
class _DeletedPet extends StatelessWidget {
  const _DeletedPet(this.pet);

  final PetSummary pet;

  void _restore(BuildContext context) => context.kernel.act(
    Verb.post,
    PetsApi.restore(pet.id),
    ask: Question(context.t('owner.restore_ask', {'name': pet.name}), yes: context.t('common.yes_restore'), icon: 'undo-2'),
  );

  void _purge(BuildContext context) => context.kernel.act(
    Verb.delete,
    PetsApi.purge(pet.id),
    ask: Question(context.t('owner.purge_ask', {'name': pet.name}), body: context.t('owner.purge_body'), yes: context.t('common.purge'), icon: 'triangle-alert', tone: Tone.red),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final linked = [
      for (final MapEntry(:key, :value) in pet.linked.entries)
        if (value is num && value > 0) t('owner.links.$key'),
    ];
    return PetTile(
      pet,
      children: [
        Text(linked.isEmpty ? t('owner.not_linked') : t('owner.linked', {'what': context.show.join(linked)}), style: Letter.tiny),
        UiWrap([
          UiButton(t('common.restore'), icon: 'undo-2', tone: ButtonTone.soft, size: ButtonSize.sm, onTap: () => _restore(context)),
          if (linked.isEmpty) UiButton.icon('trash-2', label: t('common.purge'), size: ButtonSize.sm, onTap: () => _purge(context)),
        ]),
      ],
    );
  }
}
