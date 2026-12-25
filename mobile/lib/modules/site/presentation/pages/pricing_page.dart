import '../../../../core/application/config.dart';
import '../../../../core/presentation/ui.dart';
import '../../../billing/presentation/widgets/prices.dart';
import '../../../tags/application/tags_api.dart';
import '../../../tags/domain/tag.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';
import '../widgets/home_sections.dart';

/// What the platform costs: the plans, and what can be printed for a collar.
class PricingPage extends StatelessWidget {
  const PricingPage({super.key});

  static const _notes = {'confirm': 'badge-check', 'stay': 'shield-check', 'change': 'arrow-left-right'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('price.title'), sub: t('price.sub'), icon: 'badge-percent', back: '/'),
        UiTabbed(
          panel: false,
          tabs: [
            (
              key: 'plans',
              label: t('home.plans'),
              icon: 'credit-card',
              count: 0,
              children: (_) => [
                const Plans(),
                UiPanel(
                  children: [for (final MapEntry(:key, value: icon) in _notes.entries) HomePoint(icon: icon, title: t('price.note.$key'), body: t('price.note.${key}_body'))],
                ),
              ],
            ),
            (
              key: 'prints',
              label: t('order.products_title'),
              icon: 'printer',
              count: 0,
              children: (_) => [
                Load(
                  TagsApi.products,
                  waiting: const UiSkeleton(tall: true),
                  builder: (context, products, _) => cards(products, _ProductCard.new),
                ),
              ],
            ),
          ],
        ),
      ],
    );
  }
}

class _ProductCard extends StatelessWidget {
  const _ProductCard(this.product);

  final PrintProduct product;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final kernel = context.kernel;
    return UiPanel(
      children: [
        Row(
          spacing: 16,
          children: [
            SizedBox(
              width: 112,
              child: QrTag(value: Config.site, look: plainLook(kernel.platform).but({'shape': product.shape}), name: t('home.sample.cat'), icon: 'cat'),
            ),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: 6,
                children: [
                  Text(product.name, style: Letter.heading),
                  if (product.summary != null) Text(product.summary!, style: Letter.note),
                  PriceTag(product.price),
                ],
              ),
            ),
          ],
        ),
        UiButton(t('order.new'), icon: 'printer', tone: ButtonTone.soft, wide: true, to: kernel.session.signedIn ? '/app' : '/register'),
      ],
    );
  }
}
