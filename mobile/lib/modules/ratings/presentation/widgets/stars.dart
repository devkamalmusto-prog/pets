import '../../../../core/presentation/ui.dart';
import '../../domain/rating.dart';

/// The average in one small tag.
class StarsTag extends StatelessWidget {
  const StarsTag(this.rating, {super.key});

  final Stars rating;

  @override
  Widget build(BuildContext context) => UiTag('${context.show.number(rating.stars)} (${rating.count})', icon: 'star', tone: TagTone.amber);
}

/// Five stars, filled up to the given one. With [onPick] a finger chooses them.
class StarRow extends StatelessWidget {
  const StarRow(this.stars, {super.key, this.size = 22, this.onPick});

  final int stars;
  final double size;
  final ValueChanged<int>? onPick;

  static const _most = 5;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    Widget star(int n) {
      final on = n <= stars;
      final icon = UiIcon('star', size: size, color: on ? Shade.amber : Shade.edge, fill: on ? Shade.amber : null);
      return onPick == null
          ? icon
          : UiTap(
              onTap: () => onPick!(n),
              label: t('rating.stars', const {}, n),
              selected: n == stars,
              color: Shade.clear,
              radius: 16,
              child: Padding(padding: const EdgeInsets.all(6), child: icon),
            );
    }

    final row = Row(mainAxisSize: MainAxisSize.min, children: [for (var n = 1; n <= _most; n++) star(n)]);
    return onPick == null ? Semantics(label: t('rating.stars', const {}, stars), child: row) : row;
  }
}
