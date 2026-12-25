import '../../../../core/presentation/ui.dart';
import '../../application/directory_api.dart';

/// One search over everything the platform holds.
class SearchPage extends StatefulWidget {
  const SearchPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  State<SearchPage> createState() => _SearchPageState();
}

class _SearchPageState extends State<SearchPage> {
  static const _types = {'pet': 'paw-print', 'vet': 'stethoscope', 'organization': 'hospital', 'post': 'message-circle-heart', 'group': 'users'};

  Json _counts = const {};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('nav.search'), icon: 'search', back: '/'),
        Kinds(
          open: widget.start('type'),
          kinds: [
            (key: 'all', label: t('common.all'), icon: 'search', count: 0),
            for (final MapEntry(:key, value: icon) in _types.entries) (key: key, label: t('search.$key'), icon: icon, count: _counts.whole(key)),
          ],
          builder: (context, tabs, type) => Filtered(
            const ['q', 'governorate_id', 'city_id', 'species_id', 'verified', 'lat', 'lng', 'km'],
            start: widget.start,
            placeholder: t('home.search'),
            builder: (context, query) => query.isEmpty
                ? UiEmpty(icon: 'search', title: t('search.start'), body: t('search.start_body'))
                : UiPanel(
                    padding: 14,
                    children: [
                      tabs,
                      Listing(
                        DirectoryApi.search,
                        query: {...query, 'type': ?type},
                        icon: 'search',
                        empty: t('search.none'),
                        body: t('search.none_body'),
                        waiting: const UiSkeleton(rows: 6),
                        // The counts come with the first page only, so they are kept while paging.
                        onMeta: (meta) {
                          final counts = meta.one('counts', (row) => row) ?? const {};
                          if ('$counts' != '$_counts') setState(() => _counts = counts);
                        },
                        builder: (context, hits) => lines(
                          hits,
                          (hit) => UiRow(
                            title: hit.title,
                            sub: hit.subtitle,
                            to: hit.link,
                            lead: UiAvatar(media: hit.image, icon: hit.icon, size: 56),
                            state: UiWrap([
                              UiTag(t('search.one.${hit.type}'), icon: _types[hit.type]),
                              if (hit.verified) UiTag(t('directory.verified'), icon: 'badge-check', tone: TagTone.mint),
                              if (hit.distance != null) UiTag(context.show.distance(hit.distance!), icon: 'navigation'),
                            ]),
                          ),
                        ),
                      ),
                    ],
                  ),
          ),
        ),
      ],
    );
  }
}
