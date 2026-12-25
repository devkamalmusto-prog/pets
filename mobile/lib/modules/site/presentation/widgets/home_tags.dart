import '../../../../core/application/config.dart';
import '../../../../core/presentation/ui.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';
import 'home_sections.dart';

/// One code in the shapes an owner can choose for a collar.
class HomeTags extends StatelessWidget {
  const HomeTags({super.key});

  static const _looks = [
    (
      'cat',
      0,
      {'shape': 'cat', 'dots': 'heart', 'corners': 'round', 'pupils': 'heart'},
    ),
    (
      'dog',
      7,
      {
        'shape': 'round',
        'dots': 'soft',
        'pupils': 'round',
        'center': 'species',
      },
    ),
    (
      'cat',
      6,
      {
        'shape': 'heart',
        'dots': 'round',
        'corners': 'round',
        'pupils': 'round',
      },
    ),
    (
      'dog',
      4,
      {
        'shape': 'bone',
        'dots': 'square',
        'corners': 'leaf',
        'pupils': 'star',
        'center': 'species',
      },
    ),
    ('dog', 3, {'shape': 'bracelet'}),
  ];

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final colors = tagColors(context.kernel.platform);
    final tags = [
      for (final (kind, color, look) in _looks)
        QrTag(
          value: Config.site,
          look: colors[color].but(look),
          name: t('home.sample.$kind'),
          icon: kind,
        ),
    ];
    return HomeSection(
      title: t('home.tags.title'),
      body: t('home.tags.body'),
      children: [
        UiPanel(
          color: Shade.well,
          children: [
            UiGrid(
              columns: 2,
              spacing: 18,
              children: [
                for (final tag in tags.take(4)) SizedBox(height: 130, child: Center(child: tag)),
              ],
            ),
            tags.last,
          ],
        ),
        UiButton(
          t('home.tags.start'),
          icon: 'qr-code',
          size: ButtonSize.lg,
          wide: true,
          to: '/app/pets/new',
        ),
      ],
    );
  }
}
