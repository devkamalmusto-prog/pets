import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../widgets/pet_passport.dart';

/// What a caretaker needs while the owner is away. The link is enough to open it.
class CarePage extends StatelessWidget {
  const CarePage(this.token, {super.key});

  final String token;

  @override
  Widget build(BuildContext context) => LoadPage(
    PetsApi.care(token),
    builder: (context, card) {
      final t = context.t;
      final stay = card.stay;
      return UiPage(
        children: [
          UiHead(t('care.title', {'name': card.name}), back: '/'),
          PetPassport(
            card,
            child: stay == null
                ? null
                : PetStrip(icon: 'hand-heart', title: t('care.with', {'name': stay.caretaker}), sub: t('care.until', {'date': context.show.date(stay.endsOn)})),
          ),
          if (card.phone != null) UiButton(t('scan.call'), icon: 'phone', size: ButtonSize.lg, wide: true, to: Calls.phone(card.phone!)),
          UiPanel(
            title: t('care.guide'),
            icon: 'clipboard-list',
            children: [
              UiFacts([
                (label: t('pet.food'), value: card.diet, icon: 'bone'),
                (label: t('pet.allergies'), value: card.allergies, icon: 'wheat-off'),
                (label: t('pet.chronic'), value: card.chronic, icon: 'activity'),
                (label: t('pet.temperament'), value: card.temperament, icon: 'smile'),
                (label: t('lost.approach'), value: card.emergency, icon: 'shield-alert'),
                (label: t('pet.vet'), value: card.showsHealth ? card.doctor?.name : null, icon: 'stethoscope'),
                (label: t('care.notes'), value: stay?.notes, icon: 'notebook-pen'),
              ]),
            ],
          ),
        ],
      );
    },
  );
}
