import '../../../../core/presentation/ui.dart';
import '../../../care/application/care_api.dart';
import '../../../care/domain/care.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_photo.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/tags_api.dart';
import '../../domain/designed_tags.dart';
import '../../domain/tag.dart';
import '../widgets/pet_tag.dart';
import '../widgets/qr_tag.dart';

/// Pictures in their printed size: the tag, a card for the wallet and the pet's papers.
class PrintPage extends StatelessWidget {
  const PrintPage(this.id, {super.key, this.design, this.tab});

  final String id;
  final String? design;
  final String? tab;

  @override
  Widget build(BuildContext context) => PetSheet(
    id,
    bare: true,
    title: context.t('common.print'),
    beside: [TagsApi.designs(id)],
    children: (context, pet) => [
      Load(
        TagsApi.designs(id),
        waiting: const UiSkeleton(tall: true),
        builder: (context, designs, _) {
          final chosen = designs.where((one) => one.id == design).firstOrNull ?? designs.where((one) => one.isMain).firstOrNull;
          final look = chosen?.look ?? plainLook(context.kernel.platform);
          final (small, large) = qrFrames[look.shape]!.printed;
          return UiTabbed(
            open: tab,
            panel: false,
            tabs: [
              (
                key: 'tag',
                label: context.t('print.tag'),
                icon: 'tag',
                count: 0,
                children: (context) => [
                  for (final size in [small, large])
                    _Sheet(
                      name: '${pet.slug}-$size',
                      caption: context.t('print.size', {'n': size}),
                      millimetres: size,
                      share: size / large,
                      child: PetTag(pet, look),
                    ),
                  _Sheet(
                    name: '${pet.slug}-card',
                    caption: context.t('print.wallet'),
                    millimetres: _Wallet.width,
                    child: _Wallet(pet, look),
                  ),
                ],
              ),
              (
                key: 'passport',
                label: context.t('print.passport'),
                icon: 'plane',
                count: 0,
                children: (context) => [
                  _Sheet(
                    name: '${pet.slug}-passport',
                    caption: context.t('print.passport_title'),
                    millimetres: _Passport.width,
                    child: _Passport(pet, look),
                  ),
                ],
              ),
            ],
          );
        },
      ),
    ],
  );
}

/// One thing to print, with the button that hands its picture over.
class _Sheet extends StatefulWidget {
  const _Sheet({
    required this.name,
    required this.caption,
    required this.millimetres,
    required this.child,
    this.share = 1,
  });

  final String name;
  final String caption;
  final int millimetres;

  /// How much of the width it takes on screen, so sizes can be compared.
  final double share;
  final Widget child;

  @override
  State<_Sheet> createState() => _SheetState();
}

class _SheetState extends State<_Sheet> {
  final _shot = GlobalKey<UiShotState>();
  bool _busy = false;

  Future<void> _share() async {
    setState(() => _busy = true);
    await _shot.currentState!.share(
      widget.name,
      millimetres: widget.millimetres.toDouble(),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => UiPanel(
    children: [
      Center(
        child: FractionallySizedBox(
          widthFactor: widget.share,
          child: UiShot(key: _shot, child: widget.child),
        ),
      ),
      Text(widget.caption, textAlign: TextAlign.center, style: Letter.note),
      UiButton(
        context.t('tag.save'),
        icon: 'download',
        tone: ButtonTone.soft,
        wide: true,
        busy: _busy,
        onTap: _share,
      ),
    ],
  );
}

/// The size of a bank card.
class _Wallet extends StatelessWidget {
  const _Wallet(this.pet, this.look);

  final Pet pet;
  final QrLook look;

  static const width = 86;
  static const _height = 54;

  @override
  Widget build(BuildContext context) => AspectRatio(
    aspectRatio: width / _height,
    child: DecoratedBox(
      decoration: BoxDecoration(
        color: Shade.brand,
        borderRadius: Shade.round(18),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          spacing: 12,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const UiBrand('mark', width: 44),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        pet.name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: Letter.title.on(Shade.white),
                      ),
                      Text(
                        pet.kind,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: Letter.note.on(
                          Shade.white.withValues(alpha: 0.85),
                        ),
                      ),
                    ],
                  ),
                  Text(
                    context.t('print.found_me'),
                    style: Letter.tiny.on(Shade.mint),
                  ),
                ],
              ),
            ),
            Column(
              mainAxisAlignment: MainAxisAlignment.center,
              spacing: 6,
              children: [
                Expanded(
                  child: ClipRRect(
                    borderRadius: Shade.round(12),
                    child: PetTag(pet, look, bare: true),
                  ),
                ),
                Text(Format.ltr(pet.code), style: Letter.label.on(Shade.white)),
              ],
            ),
          ],
        ),
      ),
    ),
  );
}

/// Who the pet is and which vaccines it had, on one page.
class _Passport extends StatelessWidget {
  const _Passport(this.pet, this.look);

  final Pet pet;
  final QrLook look;

  static const width = 190;
  static const _photo = 76.0;
  static const _most = 12;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final facts = {
      t('pet.code'): Format.ltr(pet.code),
      t('filters.species'): [pet.species.name, ?pet.breed].join(' - '),
      t('pet.gender'): pet.gender == null ? null : t('pet.${pet.gender}'),
      t('owner.form.birth'): pet.birthDate == null ? null : '${show.date(pet.birthDate)} (${show.age(pet.birthDate, estimated: pet.isBirthEstimated)})',
      t('owner.form.chip'): pet.microchip,
      t('owner.form.passport'): pet.passport,
      t('pet.color'): pet.color,
      t('pet.weight'): pet.weight == null ? null : show.weight(pet.weight),
      t('pet.marks'): pet.marks,
      t('pet.allergies'): pet.allergies,
      t('card.owned_by'): context.kernel.session.me?.name,
      t('profile.area'): show.area(pet.address),
    };
    return ColoredBox(
      color: Shade.white,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 10,
          children: [
            Row(
              spacing: 12,
              children: [
                ClipRRect(
                  borderRadius: Shade.round(16),
                  child: PetPhoto(
                    pet,
                    width: _photo,
                    height: _photo,
                    full: true,
                    icon: 48,
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(t('print.passport_title'), style: Letter.tiny),
                      Text(pet.name, style: Letter.title.on(Shade.brand)),
                    ],
                  ),
                ),
                SizedBox(width: _photo, child: PetTag(pet, look, bare: true)),
              ],
            ),
            for (final MapEntry(:key, :value) in facts.entries)
              if (value != null && value.isNotEmpty) _line(key, value),
            Load(
              CareApi(Door.owner, pet.id).records,
              query: const {'kind': 'vaccine', 'per_page': _most},
              waiting: const SizedBox.shrink(),
              builder: (context, vaccines, _) => vaccines.isEmpty ? const SizedBox.shrink() : _vaccines(context, vaccines),
            ),
            Text(
              t('print.note', {'date': show.date(Calendar.day())}),
              style: Letter.tiny,
            ),
          ],
        ),
      ),
    );
  }

  Widget _line(String label, String value) => Row(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Expanded(flex: 2, child: Text(label, style: Letter.tiny)),
      Expanded(flex: 3, child: Text(value, style: Letter.note.on(Shade.ink))),
    ],
  );

  Widget _vaccines(BuildContext context, List<MedicalRecord> rows) {
    final (t, show) = (context.t, context.show);
    TableRow row(List<String> cells, {bool head = false}) => TableRow(
      decoration: BoxDecoration(color: head ? Shade.well : null),
      children: [
        for (final cell in cells)
          Padding(
            padding: const EdgeInsets.all(5),
            child: Text(
              cell,
              style: head ? Letter.tiny.on(Shade.brand) : Letter.tiny.on(Shade.ink),
            ),
          ),
      ],
    );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 6,
      children: [
        Text(t('print.vaccines'), style: Letter.strong),
        Table(
          columnWidths: const {0: FlexColumnWidth(1.4)},
          children: [
            row([
              t('record.title'),
              t('record.on'),
              t('record.next_on'),
              t('print.seal'),
            ], head: true),
            for (final one in rows)
              row([
                one.title,
                show.date(one.recordedOn, short: true),
                show.date(one.nextDueOn, short: true),
                one.sealed ? one.doctor?.name ?? t('record.sealed') : t('record.by_owner'),
              ]),
          ],
        ),
      ],
    );
  }
}
