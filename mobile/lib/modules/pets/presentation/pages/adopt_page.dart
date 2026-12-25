import '../../../../core/presentation/ui.dart';
import '../widgets/pet_tile.dart';

/// Pets that wait for a home.
class AdoptPage extends StatelessWidget {
  const AdoptPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('adopt.title'), sub: t('adopt.sub'), icon: 'house-heart'),
        Filtered(
          const ['species_id', 'breed_id', 'gender', 'governorate_id', 'city_id', 'lat', 'lng', 'km'],
          start: start,
          builder: (context, query) => PublicPets(query: {...query, 'status': 'for_adoption'}, title: t('adopt.none'), body: t('adopt.none_body')),
        ),
      ],
    );
  }
}
