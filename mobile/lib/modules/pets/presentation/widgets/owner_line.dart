import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/person_line.dart';
import '../../domain/pet.dart';

/// Who keeps the pet, when the card may say it.
class OwnerLine extends StatelessWidget {
  const OwnerLine(this.owner, {super.key});

  final CardOwner owner;

  @override
  Widget build(BuildContext context) {
    final place = owner.isOrganization;
    return PersonLine(
      name: owner.name,
      avatar: owner.avatar,
      icon: place ? 'building-2' : 'user',
      to: '${place ? '/directory' : '/people'}/${owner.slug}',
      sub: context.t(place ? 'card.kept_by' : 'card.owned_by'),
    );
  }
}

/// Vaccines as the public card shows them.
class VaccineRows extends StatelessWidget {
  const VaccineRows(this.vaccines, {super.key});

  final List<CardVaccine> vaccines;

  @override
  Widget build(BuildContext context) => lines(
    vaccines,
    (vaccine) => UiRow(
      icon: 'syringe',
      title: vaccine.title,
      when: context.show.date(vaccine.on),
      state: vaccine.sealed ? UiTag(context.t('card.sealed'), icon: 'shield-check', tone: TagTone.mint) : null,
    ),
  );
}
