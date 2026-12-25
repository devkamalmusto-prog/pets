import '../../../../core/presentation/ui.dart';
import '../../application/directory_api.dart';
import '../widgets/browser.dart';
import '../widgets/place_tiles.dart';

/// Clinics, shelters, shops and every other place, by kind and area.
class DirectoryPage extends StatelessWidget {
  const DirectoryPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('directory.title'),
          icon: 'hospital',
          actions: [
            UiButton(t('nav.vets'), icon: 'stethoscope', tone: ButtonTone.soft, to: '/vets'),
            UiButton(t('directory.register'), icon: 'plus', tone: ButtonTone.line, to: '/org/new'),
          ],
        ),
        Kinds(
          open: start('kind'),
          kinds: [
            (key: 'all', label: t('common.all'), icon: 'paw-print', count: 0),
            for (final MapEntry(:key, value: icon) in Looks.organizations.entries) (key: key, label: t('directory.kinds.$key'), icon: icon, count: 0),
          ],
          builder: (context, tabs, kind) => Filtered(
            const ['q', 'governorate_id', 'city_id', 'service_id', 'rating', 'sort', 'open_now', 'bookable', 'emergency', 'lat', 'lng', 'km'],
            sorts: const ['newest', 'rating', 'nearest'],
            start: start,
            placeholder: t('directory.search'),
            above: tabs,
            builder: (context, query) => Browser(
              map: start('view') == 'map',
              to: DirectoryApi.organizations,
              query: {...query, 'kind': ?kind},
              empty: t('directory.none'),
              card: OrganizationTile.new,
              pins: (rows) => [
                for (final row in rows)
                  for (final branch in row.branches)
                    if (branch.address.location case final at?)
                      (at: at, label: [row.name, branch.name].where((part) => part.isNotEmpty).join(' - '), tone: Tone.brand, to: '/directory/${row.slug}'),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

/// The verified vets.
class VetsPage extends StatelessWidget {
  const VetsPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('directory.vets_title'),
          icon: 'stethoscope',
          actions: [UiButton(t('directory.places'), icon: 'hospital', tone: ButtonTone.soft, to: '/directory')],
        ),
        Filtered(
          const ['q', 'governorate_id', 'city_id', 'specialty_id', 'rating', 'sort', 'open_now', 'bookable', 'lat', 'lng', 'km'],
          sorts: const ['newest', 'rating', 'nearest'],
          start: start,
          placeholder: t('directory.search_vets'),
          builder: (context, query) => Browser(
            map: start('view') == 'map',
            to: DirectoryApi.vets,
            query: query,
            icon: 'stethoscope',
            empty: t('directory.none'),
            card: VetTile.new,
            pins: (rows) => [
              for (final row in rows)
                if (row.address.location case final at?) (at: at, label: t('directory.doctor', {'name': row.person.name}), tone: Tone.brand, to: '/vets/${row.slug}'),
            ],
          ),
        ),
      ],
    );
  }
}
