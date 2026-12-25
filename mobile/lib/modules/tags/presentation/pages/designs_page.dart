import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/tags_api.dart';
import '../../domain/tag.dart';
import '../widgets/pet_tag.dart';
import '../widgets/qr_tag.dart';

/// One code, as many looks as the owner likes. The main look is the one on the card.
class DesignsPage extends StatelessWidget {
  const DesignsPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final most = context.kernel.platform.group('tags').whole('designs_per_pet');
    final base = '/app/pets/$id/qr';
    return PetSheet(
      id,
      bare: true,
      title: t('tag.title'),
      sub: t('tag.sub'),
      beside: [TagsApi.designs(id)],
      children: (context, pet) => [
        UiWrap([
          UiButton(
            t('order.new'),
            icon: 'printer',
            tone: ButtonTone.mint,
            to: '$base/order',
          ),
          UiButton(
            t('common.share'),
            icon: 'share-2',
            tone: ButtonTone.soft,
            onTap: () => context.kernel.device.share(pet.link),
          ),
        ]),
        Load(
          TagsApi.designs(id),
          waiting: const UiSkeleton(tall: true),
          builder: (context, designs, _) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 14,
            children: [
              if (designs.isEmpty)
                _Design(
                  pet,
                  QrDesign({
                    'id': '',
                    'name': t('tag.default'),
                    'look': plainLook(context.kernel.platform).raw,
                    'is_main': true,
                  }),
                ),
              for (final row in designs) _Design(pet, row, key: ValueKey(row.id)),
              if (designs.length < most)
                UiTap(
                  to: '$base/new',
                  border: true,
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      spacing: 6,
                      children: [
                        UiIcon('palette', size: 60, color: Shade.brand),
                        Text(t('tag.new'), style: Letter.heading),
                        Text(
                          t('tag.new_body'),
                          textAlign: TextAlign.center,
                          style: Letter.note,
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}

class _Design extends StatelessWidget {
  const _Design(this.pet, this.row, {super.key});

  final Pet pet;
  final QrDesign row;

  static const _height = 220.0;

  void _main(BuildContext context) => context.kernel.act(
    Verb.post,
    TagsApi.main(pet.id, row.id),
    ask: Question(
      context.t('tag.main_ask', {'name': row.name}),
      yes: context.t('tag.main_yes'),
      icon: 'star',
    ),
  );

  void _remove(BuildContext context) => context.kernel.act(
    Verb.delete,
    TagsApi.design(pet.id, row.id),
    ask: Question(
      context.t('tag.delete_ask', {'name': row.name}),
      body: context.t('tag.delete_body'),
      yes: context.t('common.yes_delete'),
      icon: 'trash-2',
      tone: Tone.red,
    ),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final kept = row.id.isNotEmpty;
    return UiPanel(
      children: [
        SizedBox(
          height: _height,
          child: Center(child: PetTag(pet, row.look)),
        ),
        Row(
          spacing: 8,
          children: [
            Expanded(child: Text(row.name, style: Letter.heading)),
            if (row.isMain) UiTag(t('tag.main'), icon: 'star', tone: TagTone.mint),
          ],
        ),
        UiWrap([
          if (kept)
            UiButton(
              t('common.edit'),
              icon: 'palette',
              tone: ButtonTone.soft,
              size: ButtonSize.sm,
              to: '/app/pets/${pet.id}/qr/${row.id}',
            ),
          UiButton(
            t('common.print'),
            icon: 'printer',
            tone: ButtonTone.soft,
            size: ButtonSize.sm,
            to: '/app/pets/${pet.id}/print${kept ? '?design=${row.id}' : ''}',
          ),
          if (kept && !row.isMain)
            UiButton.icon(
              'star',
              label: t('tag.make_main'),
              size: ButtonSize.sm,
              onTap: () => _main(context),
            ),
          if (kept)
            UiButton.icon(
              'trash-2',
              label: t('common.delete'),
              size: ButtonSize.sm,
              onTap: () => _remove(context),
            ),
        ]),
      ],
    );
  }
}
