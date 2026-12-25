import '../../../../core/presentation/ui.dart';
import '../../../billing/presentation/widgets/prices.dart';
import '../../application/site_api.dart';
import '../../domain/site.dart';
import '../widgets/home_hero.dart';
import '../widgets/home_sample.dart';
import '../widgets/home_sections.dart';
import '../widgets/home_syria.dart';
import '../widgets/home_tags.dart';

/// The first page. The team chooses its sections and their order.
class HomePage extends StatelessWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context) => Load(
    SiteApi.site,
    waiting: _page(context, const Site({})),
    builder: (context, site, _) => _page(context, site),
  );

  Widget _page(BuildContext context, Site site) => UiPage(
    spacing: 28,
    children: [for (final section in context.kernel.platform.sections) ?_section(context, section, site)],
  );

  Widget? _section(BuildContext context, String name, Site site) => switch (name) {
    'hero' => HomeHero(site),
    'doors' => const HomeDoors(),
    'card' => const HomeSample(),
    'blocks' => site.blocks.isEmpty ? null : HomeBlocks(site.blocks),
    'tags' => const HomeTags(),
    'steps' => const HomeSteps(),
    'plans' => HomeSection(
      title: context.t('home.plans'),
      action: UiButton(context.t('home.plans_all'), icon: 'badge-percent', tone: ButtonTone.soft, size: ButtonSize.sm, to: '/pricing'),
      children: const [Plans()],
    ),
    'syria' => const HomeSyria(),
    'faq' => site.faqs.isEmpty ? null : HomeFaq(site.faqs),
    // The section about getting the app says nothing new inside it.
    _ => null,
  };
}
