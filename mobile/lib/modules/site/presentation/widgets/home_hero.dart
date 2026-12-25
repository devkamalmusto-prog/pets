import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/waves.dart';
import '../../domain/site.dart';

/// The opening picture: what the platform is, the search and the two most needed ways in.
class HomeHero extends StatelessWidget {
  const HomeHero(this.site, {super.key});

  final Site site;

  static const _totals = {'pets': 'paw-print', 'vets': 'stethoscope', 'organizations': 'hospital', 'reunited': 'heart-handshake'};

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final white = Shade.white;
    // Real totals only. A number that is still zero is not shown.
    final totals = [
      for (final MapEntry(:key, value: icon) in _totals.entries)
        if (site.totals.whole(key) > 0) (key: key, icon: icon, count: site.totals.whole(key)),
    ];
    return Waves(
      color: Shade.brand,
      radius: 30,
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            Semantics(
              image: true,
              label: t('home.dog_alt'),
              child: ClipRRect(borderRadius: Shade.round(22), child: const UiBrand.photo('dog', height: 230)),
            ),
            Semantics(header: true, child: Text(site.texts.text('hero_title'), style: Letter.hero.on(white))),
            Text(site.texts.text('hero_subtitle'), style: Letter.body.on(white.withValues(alpha: 0.88))),
            UiTap(
              to: '/search',
              color: white,
              radius: 18,
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                child: Row(
                  spacing: 10,
                  children: [
                    UiIcon('search', size: 28, color: Shade.brand),
                    Expanded(
                      child: Text(t('home.search'), maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.note),
                    ),
                  ],
                ),
              ),
            ),
            UiButton(t('home.start'), icon: 'plus', tone: ButtonTone.mint, size: ButtonSize.lg, wide: true, to: '/app/pets/new'),
            UiButton(t('home.lost'), icon: 'siren', tone: ButtonTone.light, size: ButtonSize.lg, wide: true, to: '/lost'),
            if (totals.isNotEmpty)
              UiGrid(
                columns: 2,
                spacing: 14,
                children: [
                  for (final total in totals)
                    Row(
                      spacing: 10,
                      children: [
                        UiIcon(total.icon, size: 36, color: Shade.mint),
                        Flexible(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(show.number(total.count), style: Letter.heading.on(white)),
                              Text(t('home.totals.${total.key}'), style: Letter.tiny.on(white.withValues(alpha: 0.8))),
                            ],
                          ),
                        ),
                      ],
                    ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}
