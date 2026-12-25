import '../../../../core/application/config.dart';
import '../../../../core/presentation/ui.dart';
import '../../../tags/domain/tag.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';
import 'home_sections.dart';

/// One code in the shapes an owner can choose for a collar.
class HomeTags extends StatelessWidget {
  const HomeTags({super.key});

  static const _looks = [
    ('cat', 0, {'shape': 'bone', 'dots': 'round', 'corners': 'round', 'center': 'paw'}),
    ('dog', 1, {'shape': 'round', 'dots': 'soft', 'corners': 'soft', 'center': 'species'}),
    ('cat', 2, {'shape': 'heart', 'dots': 'round', 'corners': 'round', 'center': 'paw'}),
    ('dog', 4, {'shape': 'house', 'dots': 'square', 'corners': 'square', 'center': 'species'}),
    ('dog', 3, {'shape': 'bracelet', 'dots': 'round', 'corners': 'soft', 'center': 'paw'}),
  ];

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final colors = tagColors(context.kernel.platform);
    final tags = [
      for (final (kind, color, shape) in _looks) QrTag(value: Config.site, look: QrLook({...shape, ...colors[color].raw}), name: t('home.sample.$kind'), icon: kind),
    ];
    return HomeSection(
      title: t('home.tags.title'),
      body: t('home.tags.body'),
      children: [
        UiPanel(
          color: Shade.well,
          children: [
            UiGrid(columns: 2, spacing: 18, children: [for (final tag in tags.take(4)) SizedBox(height: 130, child: Center(child: tag))]),
            tags.last,
          ],
        ),
        UiButton(t('home.tags.start'), icon: 'qr-code', size: ButtonSize.lg, wide: true, to: '/app/pets/new'),
      ],
    );
  }
}
