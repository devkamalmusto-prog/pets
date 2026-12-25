import '../../../../core/presentation/ui.dart';
import '../../application/billing_api.dart';
import '../../domain/billing.dart';

/// A price in dollars and in Syrian pounds. While an offer runs, the price before it stays in sight.
class PriceTag extends StatelessWidget {
  const PriceTag(this.price, {super.key, this.per, this.large = false, this.ink});

  final Price price;
  final String? per;
  final bool large;
  final Color? ink;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final color = ink ?? Shade.ink;
    final soft = Letter.note.on(color.withValues(alpha: 0.8));
    final gone = soft.copyWith(decoration: TextDecoration.lineThrough);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 4,
      children: [
        if (price.saving > 0)
          UiWrap([
            Text(show.usd(price.listUsd), style: Letter.strong.on(color.withValues(alpha: 0.75)).copyWith(decoration: TextDecoration.lineThrough)),
            UiTag(t('price.saving', {'n': price.saving}), icon: 'badge-percent', tone: TagTone.solid),
          ]),
        if (price.usd == 0)
          Text(t('price.free'), style: Letter.hero.on(color).copyWith(fontSize: large ? 36 : 26))
        else ...[
          Row(
            crossAxisAlignment: CrossAxisAlignment.baseline,
            textBaseline: TextBaseline.alphabetic,
            spacing: 6,
            children: [
              Text(show.usd(price.usd), style: Letter.hero.on(color).copyWith(fontSize: large ? 44 : 28)),
              if (per != null) Text(per!, style: soft),
            ],
          ),
          if (price.syp != null)
            Wrap(
              spacing: 8,
              children: [
                Text(show.syp(price.syp!), style: Letter.label.on(color)),
                if (price.saving > 0 && price.listSyp != null) Text(show.syp(price.listSyp!), style: gone),
              ],
            ),
        ],
        if (price.offerEndsOn != null) Text(t('price.until', {'date': show.date(price.offerEndsOn)}), style: soft),
      ],
    );
  }
}

/// The plans, the same on the first page, the price page and in the account.
class Plans extends StatelessWidget {
  const Plans({super.key, this.current, this.member = false});

  /// The plan the person has now.
  final String? current;

  /// The free plan starts by itself, so members do not choose it.
  final bool member;

  @override
  Widget build(BuildContext context) => Load(
    BillingApi.plans,
    waiting: const UiSkeleton(tall: true),
    builder: (context, plans, _) {
      final shown = [
        for (final plan in plans)
          if (!member || !plan.isFree) plan,
      ];
      if (shown.isEmpty) return UiEmpty(icon: 'badge-percent', title: context.t('price.none'));
      return cards(shown, (plan) => _PlanCard(plan, isCurrent: plan.id == current));
    },
  );
}

class _PlanCard extends StatelessWidget {
  const _PlanCard(this.plan, {required this.isCurrent});

  final Plan plan;
  final bool isCurrent;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final strong = plan.isFeatured;
    final (ink, soft, mark) = strong ? (Shade.white, Shade.white.withValues(alpha: 0.85), Shade.mint) : (Shade.ink, Shade.mute, Shade.brand);
    final size = plan.petLimit == null ? t('price.any_pets') : t('price.pets', const {}, plan.petLimit);
    final per = plan.months == 1
        ? t('price.month')
        : plan.months == 12
        ? t('price.year')
        : t('price.months', const {}, plan.months);
    return UiPanel(
      color: strong ? Shade.brand : null,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(plan.name, style: Letter.heading.on(ink)),
                  if (plan.summary != null) Text(plan.summary!, style: Letter.note.on(soft)),
                ],
              ),
            ),
            UiIcon(
              plan.petLimit == 1
                  ? 'paw-print'
                  : plan.petLimit == null
                  ? 'house-heart'
                  : 'heart-handshake',
              size: 44,
              color: mark,
            ),
          ],
        ),
        PriceTag(plan.price, per: plan.isFree ? null : per, ink: ink),
        Column(
          spacing: 7,
          children: [
            for (final line in [size, ...plan.features])
              Row(
                spacing: 8,
                children: [
                  UiIcon('circle-check', size: 22, color: strong ? Shade.mint : Shade.mintInk),
                  Expanded(child: Text(line, style: Letter.note.on(ink))),
                ],
              ),
          ],
        ),
        if (isCurrent) UiTag(t('price.current'), icon: 'circle-check', tone: TagTone.solid),
        UiButton(
          t(
            isCurrent
                ? 'price.renew'
                : plan.isFree
                ? 'price.start_free'
                : 'price.choose',
          ),
          icon: plan.isFree ? 'paw-print' : 'credit-card',
          size: ButtonSize.lg,
          wide: true,
          tone: strong ? ButtonTone.mint : ButtonTone.soft,
          to: plan.isFree ? '/app/pets/new' : '/app/billing/${plan.id}',
        ),
      ],
    );
  }
}

/// One line about the best running offer. It leads to the prices and shows nothing when there is none.
class BestOffer extends StatelessWidget {
  const BestOffer({super.key});

  @override
  Widget build(BuildContext context) => Load(
    BillingApi.plans,
    waiting: const SizedBox.shrink(),
    builder: (context, plans, _) {
      final offers = [
        for (final plan in plans)
          if (plan.price.saving > 0) plan,
      ]..sort((a, b) => a.isFeatured != b.isFeatured ? (a.isFeatured ? -1 : 1) : b.price.saving - a.price.saving);
      final best = offers.firstOrNull;
      if (best == null) return const SizedBox.shrink();
      final show = context.show;
      return UiTap(
        to: '/pricing',
        color: Shade.mintWell,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            spacing: 12,
            children: [
              UiIcon('badge-percent', size: 44, color: Shade.mintInk),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(context.t('price.offer', {'name': best.name, 'n': best.price.saving}), style: Letter.label.on(Shade.mintInk)),
                    Text.rich(
                      TextSpan(
                        children: [
                          TextSpan(
                            text: show.usd(best.price.listUsd),
                            style: const TextStyle(decoration: TextDecoration.lineThrough),
                          ),
                          TextSpan(text: '  ${show.dots([show.usd(best.price.usd), if (best.price.syp != null) show.syp(best.price.syp!)])}'),
                        ],
                      ),
                      style: Letter.note.on(Shade.mintInk),
                    ),
                  ],
                ),
              ),
              UiIcon('chevron-left', color: Shade.mintInk),
            ],
          ),
        ),
      );
    },
  );
}
