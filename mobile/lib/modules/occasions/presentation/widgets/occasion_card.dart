import '../../../../core/presentation/ui.dart';
import '../../domain/occasion.dart';

class OccasionTag extends StatelessWidget {
  const OccasionTag(this.occasion, {super.key});

  final Occasion occasion;

  @override
  Widget build(BuildContext context) => occasion.cancelled
      ? UiTag(context.t('occasion.cancelled'), icon: 'ban', tone: TagTone.red)
      : UiTag(context.t('occasion.kind.${occasion.kind}'), icon: occasion.icon, tone: TagTone.solid);
}

/// One occasion in a list, its date first.
class OccasionCard extends StatelessWidget {
  const OccasionCard(this.occasion, {super.key, required this.to});

  final Occasion occasion;
  final String to;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final date = show.parts(occasion.startsAt);
    final area = show.area(occasion.address);
    Widget line(String icon, String text) => Row(
      spacing: 8,
      children: [
        UiIcon(icon, size: 20, color: Shade.brand),
        Expanded(child: Text(text, style: Letter.note)),
      ],
    );
    return Opacity(
      opacity: occasion.cancelled ? 0.7 : 1,
      child: UiTap(
        to: to,
        border: true,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SizedBox(
              height: 170,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  if (occasion.picture case final photo?)
                    UiPicture(photo.url, height: 170, label: occasion.title)
                  else
                    ColoredBox(
                      color: Shade.well,
                      child: Center(child: UiIcon(occasion.icon, size: 84, color: Shade.brand)),
                    ),
                  PositionedDirectional(
                    start: 12,
                    top: 12,
                    child: Container(
                      constraints: const BoxConstraints(minWidth: 62),
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(color: Shade.card, borderRadius: Shade.round(16)),
                      child: Column(
                        children: [
                          Text(date.day, style: Letter.title.on(Shade.brand).copyWith(height: 1.1)),
                          Text(date.month, style: Letter.tiny.bold.copyWith(height: 1.3)),
                        ],
                      ),
                    ),
                  ),
                  PositionedDirectional(end: 12, bottom: 12, child: OccasionTag(occasion)),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 6,
                children: [
                  Text(occasion.title, style: Letter.heading),
                  line('clock', show.clock(occasion.startsAt)),
                  if (area.isNotEmpty) line('map-pin', area),
                  line(
                    'paw-print',
                    show.dots([
                      t('occasion.host_line', {'name': occasion.host.name}),
                      if (occasion.guestsCount > 0) t('occasion.guests_n', const {}, occasion.guestsCount),
                    ]),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
