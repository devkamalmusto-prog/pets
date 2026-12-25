import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../application/occasions_api.dart';
import '../widgets/occasion_card.dart';
import '../widgets/occasion_view.dart';

/// Open occasions near and far.
class OccasionsPage extends StatelessWidget {
  const OccasionsPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('occasion.page_title'),
          sub: t('occasion.sub'),
          icon: 'party-popper',
          actions: [UiButton(t('occasion.new'), icon: 'plus', to: '/app/occasions/new')],
        ),
        Kinds(
          open: start('kind'),
          kinds: [
            (key: 'all', label: t('common.all'), icon: 'calendar-days', count: 0),
            for (final MapEntry(:key, value: icon) in Looks.occasions.entries) (key: key, label: t('occasion.kind.$key'), icon: icon, count: 0),
          ],
          builder: (context, tabs, kind) => Filtered(
            const ['species_id', 'governorate_id', 'city_id'],
            start: start,
            above: tabs,
            builder: (context, query) => Listing(
              OccasionsApi.open,
              query: {...query, 'kind': ?kind, 'per_page': 12},
              icon: 'party-popper',
              empty: t('occasion.none'),
              body: t('occasion.none_body'),
              waiting: const UiSkeleton(tall: true),
              builder: (context, rows) => cards(rows, (row) => OccasionCard(row, to: '/occasions/${row.slug}')),
            ),
          ),
        ),
      ],
    );
  }
}

/// One open occasion.
class OccasionPage extends StatelessWidget {
  const OccasionPage(this.slug, {super.key});

  final String slug;

  @override
  Widget build(BuildContext context) => LoadPage(
    OccasionsApi.bySlug(slug),
    builder: (context, occasion) => UiPage(
      children: [
        UiHead(context.t('occasion.page_title'), back: '/occasions'),
        OccasionView(
          occasion,
          actions: [
            if (occasion.isOpen) UiButton(context.t('occasion.join'), icon: 'paw-print', tone: ButtonTone.mint, size: ButtonSize.lg, to: '/app/occasions/${occasion.id}/join'),
            ShareButton('/occasions/${occasion.slug}'),
          ],
        ),
      ],
    ),
  );
}
