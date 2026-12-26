import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/code_reader.dart';
import '../../application/directory_api.dart';
import '../../domain/directory.dart';

/// One search over everything the platform holds.
class SearchPage extends StatefulWidget {
  const SearchPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  State<SearchPage> createState() => _SearchPageState();
}

class _SearchPageState extends State<SearchPage> {
  static const _rated = {'vet', 'organization', 'host'};

  Json _counts = const {};

  Future<void> _scan(BuildContext context) async {
    final page = await readCode(context);
    if (page != null && context.mounted) context.open(page);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('nav.search'),
          icon: 'search',
          back: '/',
          actions: [UiButton(t('phone.scan'), icon: 'scan-line', tone: ButtonTone.soft, onTap: () => _scan(context))],
        ),
        Kinds(
          open: widget.start('type'),
          kinds: [
            (key: 'all', label: t('common.all'), icon: 'search', count: 0),
            for (final MapEntry(:key, value: icon) in Looks.found.entries) (key: key, label: t('search.$key'), icon: icon, count: _counts.whole(key)),
          ],
          builder: (context, tabs, type) {
            final rated = type == null || _rated.contains(type);
            return Filtered(
              ['q', 'governorate_id', 'city_id', 'species_id', 'breed_id', if (Looks.marks[type] != null) 'mark', if (rated) 'rating', 'sort', 'verified', 'lat', 'lng', 'km'],
              start: widget.start,
              placeholder: t('home.search'),
              marks: Looks.marks[type] ?? const {},
              sorts: ['newest', 'nearest', if (rated) 'rating'],
              builder: (context, query) => UiPanel(
                padding: 14,
                children: [
                  tabs,
                  if (query.isEmpty && type == null) UiEmpty(icon: 'search', title: t('search.start'), body: t('search.start_body')) else _found(context, query, type),
                ],
              ),
            );
          },
        ),
      ],
    );
  }

  Widget _found(BuildContext context, Json query, String? type) {
    final t = context.t;
    final mark = query['mark'];
    return Listing(
      DirectoryApi.search,
      query: {
        ...{...query}..remove('mark'),
        'marks[0]': ?mark,
        'type': ?type,
      },
      icon: 'search',
      empty: t('search.none'),
      body: t('search.none_body'),
      waiting: const UiSkeleton(rows: 6),
      // The counts come with the first page only, so they are kept while paging.
      onMeta: (meta) {
        final counts = meta.one('counts', (row) => row) ?? const {};
        if ('$counts' != '$_counts') setState(() => _counts = counts);
      },
      builder: (context, hits) => lines(hits, _Hit.new),
    );
  }
}

class _Hit extends StatelessWidget {
  const _Hit(this.hit);

  final SearchHit hit;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiRow(
      title: hit.title,
      sub: hit.subtitle,
      to: hit.link,
      lead: UiAvatar(media: hit.image, icon: hit.icon, size: 56),
      state: UiWrap([
        UiTag(t('search.one.${hit.type}'), icon: Looks.found[hit.type]),
        if (hit.verified) UiTag(t('directory.verified'), icon: 'badge-check', tone: TagTone.mint),
        if (hit.rating != null) UiTag(show.number(hit.rating!), icon: 'star', tone: TagTone.amber),
        if (hit.marks.contains('bookable')) UiTag(t('mark.bookable'), icon: 'calendar-check', tone: TagTone.mint),
        if (hit.marks.contains('lost')) UiTag(t('mark.lost'), icon: 'siren', tone: TagTone.red),
        if (hit.distance != null) UiTag(show.distance(hit.distance!), icon: 'navigation'),
      ]),
    );
  }
}
