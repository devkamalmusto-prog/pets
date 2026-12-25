import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';
import 'pet_photo.dart';

/// A pet in any list: its picture beside who it is.
class PetTile extends StatelessWidget {
  const PetTile(this.pet, {super.key, this.to, this.warm, this.children = const []});

  final PetSummary pet;
  final String? to;
  final Endpoint<Object?>? warm;
  final List<Widget> children;

  static const _side = 118.0;

  @override
  Widget build(BuildContext context) {
    final area = context.show.area(pet.address);
    return UiTap(
      to: to,
      warm: warm,
      border: true,
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ConstrainedBox(
              constraints: const BoxConstraints(minHeight: _side),
              child: PetPhoto(pet, width: _side, icon: 64),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: 5,
                  children: [
                    Text(pet.name, style: Letter.heading.copyWith(height: 1.2)),
                    Text(pet.kind, style: Letter.note),
                    PetStatusTag(pet.status),
                    Wrap(
                      spacing: 6,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        if (pet.gender != null) UiIcon(Looks.genders[pet.gender]!, size: 18, color: Shade.mute),
                        Text(context.show.age(pet.birthDate, estimated: pet.isBirthEstimated), style: Letter.tiny),
                        if (area.isNotEmpty) ...[UiIcon('map-pin', size: 18, color: Shade.mute), Text(area, style: Letter.tiny)],
                      ],
                    ),
                    ...children,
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

/// Public pets: for adoption, of a person, of an organization.
class PublicPets extends StatelessWidget {
  const PublicPets({super.key, this.query = const {}, this.title, this.body});

  final Json query;
  final String? title;
  final String? body;

  @override
  Widget build(BuildContext context) => Listing(
    PetsApi.all,
    query: {'per_page': 12, ...query},
    empty: title ?? context.t('pet.none'),
    body: body,
    waiting: const UiSkeleton(tall: true),
    builder: (context, pets) => cards(pets, (pet) => PetTile(pet, to: '/pets/${pet.slug}', warm: PetsApi.card(pet.slug))),
  );
}
