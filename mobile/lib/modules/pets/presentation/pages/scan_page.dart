import '../../../../core/presentation/ui.dart';
import '../../../family/presentation/widgets/family_tree.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';
import '../widgets/contacts.dart';
import '../widgets/owner_line.dart';
import '../widgets/pet_photo.dart';

/// What opens when someone scans the tag. The way to help comes before anything else.
class ScanPage extends StatelessWidget {
  const ScanPage(this.code, {super.key});

  final String code;

  @override
  Widget build(BuildContext context) => LoadPage(PetsApi.scan(code), builder: _page);

  Widget _page(BuildContext context, PetCard card) {
    final t = context.t;
    final doctor = card.showsHealth ? card.doctor?.name : null;
    final help = <Fact>[
      (label: t('lost.approach'), value: card.emergency, icon: 'hand-heart'),
      (label: t('pet.allergies'), value: card.allergies, icon: 'wheat-off'),
      (label: t('pet.chronic'), value: card.chronic, icon: 'activity'),
      (label: t('pet.vet'), value: doctor, icon: 'stethoscope'),
      (label: t('lost.reward'), value: card.alert?.reward, icon: 'gift'),
      (label: t('lost.notes'), value: card.alert?.notes, icon: 'notebook-pen'),
      (label: t('pet.temperament'), value: card.temperament, icon: 'smile'),
      (label: t('pet.marks'), value: card.marks, icon: 'fingerprint-pattern'),
    ];
    final family = card.family;
    final tabs = <TabView>[
      if (help.any((fact) => fact.value != null)) (key: 'help', label: t('scan.tab.help'), icon: 'hand-heart', count: 0, children: (_) => [UiFacts(help)]),
      if (card.showsHealth && card.vaccines.isNotEmpty) (key: 'health', label: t('scan.tab.health'), icon: 'syringe', count: 0, children: (_) => [VaccineRows(card.vaccines)]),
      if (family != null && !family.isEmpty) (key: 'family', label: t('scan.tab.family'), icon: 'network', count: 0, children: (_) => [FamilyTree(chart: family, pet: card)]),
    ];
    return UiPage(
      children: [
        _Opening(card),
        if (card.alert != null)
          Contacts(card)
        else ...[
          if (card.phone != null) UiButton(t('scan.call'), icon: 'phone', size: ButtonSize.lg, wide: true, to: Calls.phone(card.phone!)),
          UiButton(t('scan.send_place'), icon: 'map-pin', size: ButtonSize.lg, wide: true, tone: ButtonTone.mint, to: '/q/$code/place'),
          if (card.owner case final owner?) UiPanel(children: [OwnerLine(owner)]),
        ],
        if (tabs.isNotEmpty) UiTabbed(tabs: tabs),
        if (card.isPublic) UiButton(t('scan.full_card'), icon: 'id-card', size: ButtonSize.lg, wide: true, tone: ButtonTone.soft, to: '/pets/${card.slug}'),
        UiButton(
          t(context.kernel.session.can(Permission.sign) ? 'scan.open_file' : 'scan.i_am_vet'),
          icon: 'stethoscope',
          size: ButtonSize.lg,
          wide: true,
          tone: ButtonTone.line,
          to: '/vet/open?code=$code',
        ),
      ],
    );
  }
}

/// A full picture under the first thing the finder must know.
class _Opening extends StatelessWidget {
  const _Opening(this.card);

  final PetCard card;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final isLost = card.alert != null;
    final back = isLost ? Color.lerp(Shade.red, Shade.deep, 0.18)! : Shade.brand;
    final about = show.dots([card.kind, if (card.gender != null) t('pet.${card.gender}'), show.age(card.birthDate, estimated: card.isBirthEstimated)]);
    return ClipRRect(
      borderRadius: Shade.round(28),
      child: ColoredBox(
        color: back,
        child: Stack(
          children: [
            PetPhoto(card, width: double.infinity, height: 420, full: true, icon: 180),
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    stops: const [0.35, 0.72, 1],
                    colors: [back.withValues(alpha: 0), back.withValues(alpha: 0.86), back],
                  ),
                ),
              ),
            ),
            Positioned.fill(
              top: null,
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: 6,
                  children: [
                    UiTag(t(isLost ? 'scan.is_lost' : 'scan.is_known'), icon: isLost ? 'siren' : 'paw-print', tone: isLost ? TagTone.light : TagTone.solid),
                    Semantics(header: true, child: Text(card.name, style: Letter.hero.on(Shade.white).copyWith(fontSize: 38))),
                    Text(about, style: Letter.strong.on(Shade.white)),
                    Text(t(isLost ? 'scan.lost_sub' : 'scan.found_sub'), style: Letter.body.on(Shade.white.withValues(alpha: 0.9))),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
