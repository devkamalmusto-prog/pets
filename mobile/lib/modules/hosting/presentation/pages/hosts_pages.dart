import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../../directory/presentation/widgets/business_card.dart';
import '../../../directory/presentation/widgets/profile_head.dart';
import '../../../ratings/presentation/widgets/rating_list.dart';
import '../../../ratings/presentation/widgets/stars.dart';
import '../../application/hosting_api.dart';
import '../../domain/hosting.dart';
import '../widgets/host_tile.dart';
import '../widgets/stay_row.dart';

/// Homes that take pets in for some days, and pets that look for one.
class HostsPage extends StatelessWidget {
  const HostsPage({super.key, required this.start});

  final String? Function(String name) start;

  static const _tabs = {'hosts': 'house-heart', 'calls': 'megaphone'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('host.title'),
          sub: t('host.sub'),
          icon: 'house-heart',
          actions: [
            UiButton(t('stay.call'), icon: 'megaphone', to: '/app/stays/new'),
            UiButton(t('host.become'), icon: 'hand-heart', tone: ButtonTone.soft, to: '/app/stays/home'),
          ],
        ),
        Kinds(
          open: start('tab'),
          kinds: [for (final MapEntry(:key, value: icon) in _tabs.entries) (key: key, label: t('host.$key'), icon: icon, count: 0)],
          builder: (context, tabs, kind) => kind == null
              ? Filtered(
                  const ['q', 'governorate_id', 'city_id', 'species_id', 'comfort', 'rating', 'sort', 'free', 'lat', 'lng', 'km'],
                  start: start,
                  above: tabs,
                  sorts: const ['rating', 'price', 'newest', 'nearest'],
                  placeholder: t('host.search'),
                  builder: (context, query) => Listing(
                    HostingApi.hosts,
                    query: {
                      ...{...query}..remove('comfort'),
                      'comforts[0]': ?query['comfort'],
                      'per_page': 12,
                    },
                    icon: 'house-heart',
                    empty: t('host.none'),
                    body: t('host.none_body'),
                    waiting: const UiSkeleton(tall: true),
                    builder: (context, rows) => cards(rows, HostTile.new),
                  ),
                )
              : Filtered(
                  const ['governorate_id', 'city_id', 'species_id'],
                  start: start,
                  above: tabs,
                  builder: (context, query) => UiPanel(
                    children: [
                      Listing(
                        HostingApi.calls,
                        query: {...query, 'per_page': 12},
                        icon: 'megaphone',
                        empty: t('stay.no_calls'),
                        body: t('stay.no_calls_body'),
                        builder: (context, rows) => lines(rows, (row) => StayRow(row, open: true)),
                      ),
                    ],
                  ),
                ),
        ),
      ],
    );
  }
}

class HostPage extends StatelessWidget {
  const HostPage(this.slug, {super.key, this.tab});

  final String slug;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(HostingApi.host(slug), builder: _page);

  Widget _page(BuildContext context, Host row) {
    final (t, show) = (context.t, context.show);
    final person = row.person;
    final mine = person.id == context.kernel.session.me?.id;
    return UiPage(
      children: [
        ProfileHead(
          name: person.name,
          sub: show.dots([t('host.one'), show.area(row.address)]),
          media: person.avatar,
          cover: row.photos.firstOrNull,
          icon: 'house-heart',
          tags: [
            if (row.rating != null) StarsTag(row.rating!),
            UiTag(t(row.isOpen ? 'host.open' : 'host.closed'), icon: row.isOpen ? 'house-heart' : 'lock', tone: row.isOpen ? TagTone.mint : TagTone.soft),
            UiTag(priceOf(context, row.price), icon: 'banknote'),
          ],
          actions: [
            if (mine)
              UiButton(t('common.edit'), icon: 'pencil', to: '/app/stays/home')
            else ...[
              if (row.isOpen) UiButton(t('stay.ask'), icon: 'calendar-plus', tone: ButtonTone.mint, to: '/app/stays/new?host=${person.slug}'),
              if (row.takesMessages) MessageButton(person: person.id, name: person.name),
            ],
            ShareButton('/hosts/${person.slug}'),
          ],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            (key: 'about', label: t('profile.about'), icon: 'house-heart', count: 0, children: (_) => [_About(row)]),
            (key: 'ratings', label: t('profile.ratings'), icon: 'star', count: row.rating?.count ?? 0, children: (_) => [RatingList(kind: 'host', id: row.id, answers: mine)]),
            (
              key: 'card',
              label: t('profile.card'),
              icon: 'contact',
              count: 0,
              children: (_) => [
                BusinessCard(name: person.name, title: t('host.one'), path: '/hosts/${person.slug}', icon: 'house-heart', media: person.avatar, area: show.area(row.address)),
              ],
            ),
          ],
        ),
      ],
    );
  }
}

class _About extends StatelessWidget {
  const _About(this.host);

  final Host host;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return FutureBuilder(
      future: context.kernel.options('species'),
      builder: (context, species) {
        final taken = [
          for (final one in species.data ?? const <Option>[])
            if (host.species.contains(one.value)) one.label,
        ];
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            if (host.about != null) Text(host.about!, style: Letter.body),
            UiFacts([
              (label: t('host.price'), value: priceOf(context, host.price), icon: 'banknote'),
              (label: t('host.max_pets'), value: show.number(host.mostPets), icon: 'paw-print'),
              (label: t('host.species'), value: taken.isEmpty ? t('host.any_species') : show.join(taken), icon: 'cat'),
              (label: t('profile.area'), value: show.area(host.address), icon: 'map-pin'),
            ]),
            if (host.comforts.isNotEmpty)
              UiWrap([
                for (final MapEntry(:key, value: icon) in Looks.comforts.entries)
                  if (host.comforts.contains(key)) UiTag(t('mark.$key'), icon: icon, tone: TagTone.mint),
              ]),
            if (host.photos.length > 1) UiPapers(host.photos, label: t('host.photo_of', {'name': host.person.name})),
          ],
        );
      },
    );
  }
}
