import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/pet_photo.dart';
import '../../../pets/presentation/widgets/waves.dart';
import '../../domain/occasion.dart';
import 'occasion_card.dart';

/// The page of one occasion, the same for a visitor, a guest and the host.
class OccasionView extends StatelessWidget {
  const OccasionView(this.occasion, {super.key, this.actions = const [], this.guests});

  final Occasion occasion;
  final List<Widget> actions;

  /// What the host may do with the guests.
  final Widget? guests;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final when = show.dots([show.day(occasion.startsAt), show.clock(occasion.startsAt)]);
    final coming = [
      for (final guest in occasion.guests)
        if (guest.status == 'accepted') guest.pet,
    ];
    // A marriage shows both of them.
    final pair = [
      if (occasion.kind == 'marriage' && occasion.guests.isNotEmpty) ...[occasion.host, occasion.guests.first.pet],
    ];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        Waves(
          color: Shade.brand,
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                if (pair.isNotEmpty)
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    spacing: 12,
                    children: [
                      for (final (at, pet) in pair.indexed) ...[
                        if (at > 0) UiIcon('heart', size: 44, color: Shade.mint, fill: Shade.mint),
                        Column(
                          spacing: 6,
                          children: [
                            ClipOval(child: PetPhoto(pet, width: 112, height: 112)),
                            Text(pet.name, style: Letter.label.on(Shade.white)),
                          ],
                        ),
                      ],
                    ],
                  )
                else if (occasion.picture case final photo?)
                  ClipRRect(
                    borderRadius: Shade.round(20),
                    child: UiPicture(photo.url, height: 190, label: occasion.title),
                  )
                else
                  UiIcon(occasion.icon, size: 120, color: Shade.mint),
                Align(alignment: AlignmentDirectional.centerStart, child: OccasionTag(occasion)),
                Semantics(header: true, child: Text(occasion.title, style: Letter.hero.on(Shade.white))),
                Text(when, style: Letter.body.on(Shade.white.withValues(alpha: 0.9))),
                if (actions.isNotEmpty) UiWrap(actions),
              ],
            ),
          ),
        ),
        UiPanel(
          children: [
            UiFacts([
              (label: t('occasion.when'), value: when, icon: 'calendar-clock'),
              (label: t('occasion.where'), value: show.area(occasion.address), icon: 'map-pin'),
              (label: t('occasion.street'), value: occasion.address.street, icon: 'signpost'),
              (
                label: t('occasion.room'),
                value: occasion.maxGuests == null ? t('occasion.room_open') : t('occasion.room_n', {'n': occasion.guestsCount, 'most': occasion.maxGuests}),
                icon: 'users',
              ),
            ]),
            if (occasion.about != null) Text(occasion.about!, style: Letter.body),
            if (occasion.address.location case final at?) UiMap(pins: [(at: at, label: occasion.title, tone: Tone.brand, to: null)], height: 220),
          ],
        ),
        UiPanel(
          title: t('occasion.guests'),
          icon: 'paw-print',
          children: [
            Wrap(
              spacing: 8,
              runSpacing: 12,
              children: [
                for (final pet in [occasion.host, ...coming])
                  UiTap(
                    to: '/pets/${pet.slug}',
                    color: Shade.clear,
                    radius: 18,
                    child: SizedBox(
                      width: 96,
                      child: Column(
                        spacing: 4,
                        children: [
                          UiAvatar(media: pet.photo, icon: pet.species.icon, size: 76, name: pet.name),
                          Text(pet.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.label),
                          if (pet.id == occasion.host.id) Text(t('occasion.host'), style: Letter.tiny),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
            ?guests,
          ],
        ),
      ],
    );
  }
}
