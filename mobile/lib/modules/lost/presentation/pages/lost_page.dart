import '../../../../core/presentation/ui.dart';
import '../../../directory/presentation/widgets/browser.dart';
import '../../../pets/presentation/widgets/pet_tile.dart';
import '../../application/lost_api.dart';

/// Pets their people look for, near first when the phone may say where it is.
class LostPage extends StatelessWidget {
  const LostPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(
          t('lost.title'),
          sub: t('lost.sub'),
          icon: 'siren',
          actions: [UiButton(t('lost.report'), icon: 'siren', tone: ButtonTone.red, to: '/app/pets')],
        ),
        Filtered(
          const ['species_id', 'governorate_id', 'city_id', 'lat', 'lng', 'km'],
          start: start,
          builder: (context, query) => Browser(
            to: LostApi.all,
            query: query,
            icon: 'siren',
            empty: t('lost.none'),
            card: (row) => PetTile(
              row.pet,
              to: '/lost/${row.id}',
              warm: LostApi.one(row.id),
              children: [
                Text(show.dots([show.area(row.address), if (row.distance != null) show.distance(row.distance!)]), style: Letter.tiny),
                Row(
                  spacing: 6,
                  children: [
                    UiIcon('eye', size: 20, color: Shade.red),
                    Expanded(child: Text(t('lost.seen_ago', {'ago': show.ago(row.lastSeenAt)}), style: Letter.label.on(Shade.red))),
                  ],
                ),
              ],
            ),
            pins: (rows) => [
              for (final row in rows)
                if (row.address.location case final at?) (at: at, label: row.pet.name, tone: Tone.red, to: '/lost/${row.id}'),
            ],
          ),
        ),
      ],
    );
  }
}
