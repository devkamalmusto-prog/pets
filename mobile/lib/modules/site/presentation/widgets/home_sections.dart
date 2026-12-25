import '../../../../core/presentation/ui.dart';
import '../../domain/site.dart';

/// A titled part of the first page.
class HomeSection extends StatelessWidget {
  const HomeSection({super.key, required this.title, required this.children, this.body, this.action});

  final String title;
  final String? body;
  final Widget? action;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 14,
    children: [
      Row(
        spacing: 10,
        children: [
          Expanded(
            child: Semantics(header: true, child: Text(title, style: Letter.title)),
          ),
          ?action,
        ],
      ),
      if (body != null) Text(body!, style: Letter.body.on(Shade.mute)),
      ...children,
    ],
  );
}

/// An icon beside a few words.
class HomePoint extends StatelessWidget {
  const HomePoint({super.key, required this.icon, required this.title, required this.body});

  final String icon;
  final String title;
  final String body;

  @override
  Widget build(BuildContext context) => Row(
    crossAxisAlignment: CrossAxisAlignment.start,
    spacing: 14,
    children: [
      UiWell(icon, size: 60),
      Expanded(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: Letter.strong),
            Text(body, style: Letter.note),
          ],
        ),
      ),
    ],
  );
}

/// The parts of the platform, each one tap away.
class HomeDoors extends StatelessWidget {
  const HomeDoors({super.key});

  @override
  Widget build(BuildContext context) => UiGrid(
    columns: 2,
    children: [for (final door in context.kernel.platform.doors) UiDoor(icon: door.icon, label: context.t('home.doors.${door.key}'), to: door.to)],
  );
}

class HomeSteps extends StatelessWidget {
  const HomeSteps({super.key});

  static const _steps = {'account': 'user-plus', 'pet': 'paw-print', 'tag': 'qr-code', 'care': 'calendar-check'};

  @override
  Widget build(BuildContext context) => HomeSection(
    title: context.t('home.steps.title'),
    children: [
      UiPanel(
        children: [for (final MapEntry(:key, value: icon) in _steps.entries) HomePoint(icon: icon, title: context.t('home.steps.$key'), body: context.t('home.steps.${key}_body'))],
      ),
    ],
  );
}

/// Sections written in the admin area.
class HomeBlocks extends StatelessWidget {
  const HomeBlocks(this.blocks, {super.key});

  final List<SiteBlock> blocks;

  @override
  Widget build(BuildContext context) => cards(
    blocks,
    (block) => UiPanel(
      children: [
        if (block.picture case final picture?) ClipRRect(borderRadius: Shade.round(18), child: UiPicture(picture.url, height: 200)),
        Row(
          spacing: 12,
          children: [
            if (block.icon != null) UiWell(block.icon!, size: 60),
            Expanded(child: Text(block.title, style: Letter.heading)),
          ],
        ),
        if (block.body != null) Text(block.body!, style: Letter.body),
        if (block.button != null && block.link != null) UiButton(block.button!, size: ButtonSize.lg, to: block.link),
      ],
    ),
  );
}

class HomeFaq extends StatefulWidget {
  const HomeFaq(this.faqs, {super.key});

  final List<Faq> faqs;

  @override
  State<HomeFaq> createState() => _HomeFaqState();
}

class _HomeFaqState extends State<HomeFaq> {
  int? _open;

  @override
  Widget build(BuildContext context) => HomeSection(
    title: context.t('home.faq'),
    children: [
      for (final (at, faq) in widget.faqs.indexed)
        UiTap(
          border: true,
          selected: _open == at,
          onTap: () => setState(() => _open = _open == at ? null : at),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 8,
              children: [
                Row(
                  spacing: 10,
                  children: [
                    Expanded(child: Text(faq.question, style: Letter.strong)),
                    AnimatedRotation(
                      turns: _open == at ? 0.5 : 0,
                      duration: const Duration(milliseconds: 160),
                      child: UiIcon('chevron-down', size: 28, color: Shade.brand),
                    ),
                  ],
                ),
                if (_open == at) Text(faq.answer, style: Letter.body.on(Shade.mute)),
              ],
            ),
          ),
        ),
    ],
  );
}
