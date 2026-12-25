import '../../../../core/presentation/ui.dart';
import '../../application/site_api.dart';

/// A text page the team wrote: about, privacy, terms.
class ContentPageView extends StatelessWidget {
  const ContentPageView(this.slug, {super.key});

  final String slug;

  @override
  Widget build(BuildContext context) => LoadPage(
    SiteApi.page(slug),
    builder: (context, page) => UiPage(
      children: [
        UiHead(page.title, back: '/', sub: context.show.date(page.updatedAt)),
        UiPanel(children: [Text(page.body, style: Letter.body)]),
      ],
    ),
  );
}
