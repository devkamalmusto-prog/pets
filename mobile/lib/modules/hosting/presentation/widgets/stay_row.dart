import '../../../../core/presentation/ui.dart';
import '../../application/hosting_api.dart';
import '../../domain/hosting.dart';
import 'host_tile.dart';

class StayTag extends StatelessWidget {
  const StayTag(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) => UiTag.look(context.t('stay.status.$status'), Looks.stay[status]!);
}

/// One stay in a list. [open] is a call read by people who may answer it.
class StayRow extends StatelessWidget {
  const StayRow(this.stay, {super.key, this.open = false});

  final Stay stay;
  final bool open;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final to = '/app/stays/${stay.id}';
    return UiRow(
      title: stay.pet.name,
      sub: show.join([open ? stay.area : stay.other?.name ?? t('stay.no_host'), if (stay.price != null) priceOf(context, stay.price)]),
      when: '${show.date(stay.startsOn, short: true)} – ${show.date(stay.endsOn, short: true)}',
      lead: UiAvatar(media: stay.pet.photo, icon: stay.pet.species.icon, size: 56),
      to: to,
      state: UiWrap([
        if (stay.myTurn) UiTag(t('stay.your_turn'), icon: 'bell-ring', tone: TagTone.red) else if (!open) StayTag(stay.status),
        if (stay.offers > 0) UiTag(t('stay.offers', const {}, stay.offers), icon: 'hand-heart', tone: TagTone.mint),
      ]),
      actions: [if (open) UiButton(t('stay.offer'), icon: 'hand-heart', tone: ButtonTone.mint, size: ButtonSize.sm, to: to)],
    );
  }
}

/// Takes or refuses a request or an offer. What was taken becomes the stay itself: its host, phone and guide are there.
List<Widget> stayAnswers(BuildContext context, Stay stay, {required String page, ButtonSize size = ButtonSize.md}) {
  final (t, kernel) = (context.t, context.kernel);
  Future<void> answer({required bool yes}) async {
    final done = await kernel.act(
      Verb.post,
      HostingApi.answer(stay.id),
      body: {'approve': yes},
      ask: Question(
        t(yes ? 'stay.accept_ask' : 'stay.decline_ask', {'name': stay.pet.name}),
        body: t(yes ? 'stay.accept_body' : 'stay.decline_body'),
        yes: t(yes ? 'stay.accept' : 'stay.decline'),
        icon: yes ? 'handshake' : 'circle-x',
        tone: yes ? Tone.mint : Tone.red,
      ),
    );
    if (done != null && yes && stay.id != page) kernel.navigation.leave('/app/stays/${stay.id}');
  }

  return [
    UiButton(t('stay.accept'), icon: 'handshake', tone: ButtonTone.mint, size: size, onTap: () => answer(yes: true)),
    UiButton(t('stay.decline'), icon: 'x', tone: ButtonTone.line, size: size, onTap: () => answer(yes: false)),
  ];
}
