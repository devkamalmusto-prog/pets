import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../../pets/presentation/widgets/pet_passport.dart';
import '../../application/lost_api.dart';

/// One lost pet: who it is, where it was, and the two ways to help.
class AlertPage extends StatelessWidget {
  const AlertPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    LostApi.one(id),
    builder: (context, alert) {
      final (t, show) = (context.t, context.show);
      final card = alert.card;
      return UiPage(
        children: [
          UiHead(t('lost.title'), back: '/lost'),
          PetPassport(
            card,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: [
                if (card.phone != null) UiButton(t('lost.call'), icon: 'phone', tone: ButtonTone.light, size: ButtonSize.lg, wide: true, to: Calls.phone(card.phone!)),
                UiButton(t('lost.i_saw'), icon: 'eye', tone: ButtonTone.mint, size: ButtonSize.lg, wide: true, to: '/lost/$id/seen'),
              ],
            ),
          ),
          UiPanel(
            title: t('lost.details'),
            icon: 'siren',
            action: ShareButton('/lost/$id', small: true),
            children: [
              UiFacts([
                (label: t('lost.last_seen'), value: show.time(alert.lastSeenAt), icon: 'clock'),
                (label: t('lost.where'), value: show.area(alert.address), icon: 'map-pin'),
                (label: t('lost.reward'), value: alert.reward, icon: 'gift'),
                (label: t('lost.notes'), value: alert.notes, icon: 'notebook-pen'),
                (label: t('lost.approach'), value: card.emergency, icon: 'hand-heart'),
                (label: t('pet.allergies'), value: card.allergies, icon: 'wheat-off'),
              ]),
              if (alert.address.location case final at?) UiMap(pins: [(at: at, label: t('lost.last_seen'), tone: Tone.red, to: null)]),
            ],
          ),
        ],
      );
    },
  );
}

/// Someone saw a lost pet. No account is needed to say where.
class SightingPage extends StatelessWidget {
  const SightingPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    LostApi.one(id),
    builder: (context, alert) {
      final t = context.t;
      final back = '/lost/$id';
      return UiSheet(
        icon: 'eye',
        back: back,
        title: t('lost.i_saw_name', {'name': alert.pet.name}),
        sub: t('lost.i_saw_sub'),
        children: [
          UiForm(
            to: (_) => LostApi.sighting(id),
            initial: {'location': null, 'seen_at': Calendar.minute(), 'phone': '', 'note': '', 'attachments': const <String>[]},
            required: const {'location', 'seen_at'},
            shape: (values) => {...values, 'seen_at': Calendar.moment(values.maybe('seen_at'))},
            ask: (_) => Question(t('lost.sighting_ask'), body: t('lost.sighting_body'), yes: t('common.yes_send'), icon: 'map-pin'),
            send: t('common.send'),
            sendIcon: 'send',
            onSaved: (_, _) => context.leave(back),
            builder: (context, _) => [
              UiPin(name: 'location', center: alert.address.location, label: t('lost.where_seen')),
              UiDate(name: 'seen_at', kind: DateKind.minute, icon: 'clock', label: t('lost.when_seen'), max: Calendar.minute()),
              UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', label: t('lost.your_phone')),
              UiText(name: 'note', rows: 2, length: 300, label: t('lost.notes')),
              UiFiles(name: 'attachments', collection: 'sighting', most: 3, label: t('social.photos')),
            ],
          ),
        ],
      );
    },
  );
}
