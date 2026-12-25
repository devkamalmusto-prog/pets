import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/presentation/widgets/pet_choices.dart';
import '../../../pets/presentation/widgets/request_line.dart';
import '../../application/occasions_api.dart';
import '../../domain/occasion.dart';
import '../widgets/occasion_card.dart';
import '../widgets/occasion_form.dart';
import '../widgets/occasion_view.dart';

/// As many pets as one person keeps on one page of choices.
const _myPets = {'per_page': 50};

/// Occasions I host, and those my pets go to.
class MyOccasionsPage extends StatelessWidget {
  const MyOccasionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('nav.occasions'),
          sub: t('occasion.mine_sub'),
          icon: 'party-popper',
          actions: [
            UiButton(t('occasion.new'), icon: 'plus', to: '/app/occasions/new'),
            UiButton(t('occasion.public_list'), icon: 'globe', tone: ButtonTone.soft, to: '/occasions'),
          ],
        ),
        Listing(
          OccasionsApi.mine,
          query: const {'per_page': 9},
          icon: 'party-popper',
          empty: t('occasion.none_mine'),
          body: t('occasion.none_mine_body'),
          waiting: const UiSkeleton(tall: true),
          builder: (_, rows) => cards(rows, (row) => OccasionCard(row, to: '/app/occasions/${row.id}')),
        ),
      ],
    );
  }
}

class NewOccasionPage extends StatelessWidget {
  const NewOccasionPage({super.key});

  @override
  Widget build(BuildContext context) => UiSheet(
    icon: 'party-popper',
    back: '/app/occasions',
    title: context.t('occasion.new'),
    sub: context.t('occasion.new_sub'),
    children: [
      Load(
        PetsApi.mine,
        query: _myPets,
        builder: (context, pets, _) => pets.isEmpty ? const _NoPets() : OccasionForm(pets: pets),
      ),
    ],
  );
}

class EditOccasionPage extends StatelessWidget {
  const EditOccasionPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    OccasionsApi.one(id),
    fresh: true,
    builder: (context, occasion) => UiSheet(
      icon: 'pencil',
      back: '/app/occasions/$id',
      title: context.t('occasion.edit'),
      sub: occasion.title,
      children: [OccasionForm(occasion: occasion)],
    ),
  );
}

class _NoPets extends StatelessWidget {
  const _NoPets();

  @override
  Widget build(BuildContext context) => UiEmpty(
    icon: 'paw-print',
    title: context.t('occasion.no_pets'),
    actions: [UiButton(context.t('nav.add'), icon: 'plus', to: '/app/pets/new')],
  );
}

/// The occasion as its host and its guests see it, with the answers that wait for them.
class MyOccasionPage extends StatelessWidget {
  const MyOccasionPage(this.id, {super.key});

  final String id;

  /// A request waits for the host, an invitation waits for the guest.
  static bool _waitsForMe(Occasion occasion, OccasionGuest guest) => guest.status == 'pending' && (guest.asked ? occasion.hosting : guest.mine);

  void _answer(BuildContext context, OccasionGuest guest, {required bool yes}) => context.kernel.act(
    Verb.post,
    OccasionsApi.answerGuest(guest.id),
    body: {'approve': yes},
    ask: Question(
      context.t(yes ? 'occasion.accept_ask' : 'occasion.decline_ask', {'name': guest.pet.name}),
      yes: context.t(yes ? 'requests.accept_yes' : 'requests.decline_yes'),
      icon: yes ? 'check' : 'x',
      tone: yes ? Tone.mint : Tone.red,
    ),
  );

  void _drop(BuildContext context, OccasionGuest guest) => context.kernel.act(
    Verb.delete,
    OccasionsApi.leave(guest.id),
    ask: Question(context.t('occasion.leave_ask', {'name': guest.pet.name}), yes: context.t('occasion.leave_yes'), icon: 'log-out', tone: Tone.red),
  );

  void _cancel(BuildContext context, Occasion occasion) => context.kernel.act(
    Verb.post,
    OccasionsApi.cancel(id),
    ask: Question(
      context.t('occasion.cancel_ask', {'title': occasion.title}),
      body: context.t('occasion.cancel_body'),
      yes: context.t('occasion.cancel_yes'),
      icon: 'ban',
      tone: Tone.red,
    ),
  );

  @override
  Widget build(BuildContext context) => LoadPage(
    OccasionsApi.one(id),
    builder: (context, occasion) {
      final t = context.t;
      final mine = occasion.hosting && !occasion.cancelled;
      final guests = [
        for (final guest in occasion.guests)
          if (occasion.hosting || guest.mine || guest.status == 'pending') guest,
      ];
      return UiPage(
        children: [
          UiHead(
            occasion.title,
            back: '/app/occasions',
            actions: [
              if (mine) ...[
                UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.soft, to: '/app/occasions/$id/edit'),
                UiButton(t('occasion.cancel'), icon: 'ban', tone: ButtonTone.line, onTap: () => _cancel(context, occasion)),
              ],
            ],
          ),
          OccasionView(
            occasion,
            actions: [
              if (mine && occasion.kind != 'marriage') UiButton(t('occasion.invite'), icon: 'user-plus', tone: ButtonTone.mint, to: '/app/occasions/$id/invite'),
              if (occasion.isPublic) ShareButton('/occasions/${occasion.slug}'),
            ],
            guests: guests.isEmpty ? null : lines(guests, (guest) => _guest(context, occasion, guest)),
          ),
        ],
      );
    },
  );

  Widget _guest(BuildContext context, Occasion occasion, OccasionGuest guest) => UiRow(
    lead: UiAvatar(media: guest.pet.photo, icon: guest.pet.species.icon, size: 52),
    title: guest.pet.name,
    sub: context.t(guest.asked ? 'occasion.asked' : 'occasion.invited'),
    state: _waitsForMe(occasion, guest) ? null : RequestTag(guest.status),
    actions: _waitsForMe(occasion, guest) ? answerButtons(context, ({required yes}) => _answer(context, guest, yes: yes)) : const [],
    trailing: _waitsForMe(occasion, guest) || occasion.cancelled
        ? null
        : UiButton.icon('log-out', label: context.t('occasion.leave'), size: ButtonSize.sm, onTap: () => _drop(context, guest)),
  );
}

/// Inviting another pet by the code on its collar.
class InvitePage extends StatelessWidget {
  const InvitePage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    OccasionsApi.one(id),
    builder: (context, occasion) {
      final t = context.t;
      return UiSheet(
        icon: 'user-plus',
        back: '/app/occasions/$id',
        title: t('occasion.invite'),
        sub: occasion.title,
        children: [
          UiForm(
            to: (_) => OccasionsApi.invite(id),
            initial: const {'guest_code': ''},
            required: const {'guest_code'},
            ask: (_) => Question(t('occasion.invite_ask'), yes: t('common.yes_send'), icon: 'user-plus'),
            send: t('common.send'),
            sendIcon: 'send',
            onSaved: (_, _) => context.leave('/app/occasions/$id'),
            builder: (_, _) => [UiText(name: 'guest_code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('occasion.guest_code'), hint: t('occasion.guest_code_hint'))],
          ),
        ],
      );
    },
  );
}

/// Asking to join someone else's occasion with one of my pets.
class JoinPage extends StatelessWidget {
  const JoinPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    OccasionsApi.one(id),
    builder: (context, occasion) {
      final t = context.t;
      return UiSheet(
        icon: 'paw-print',
        back: occasion.isPublic ? '/occasions/${occasion.slug}' : '/app/occasions',
        title: t('occasion.join'),
        sub: occasion.title,
        children: [
          Load(
            PetsApi.mine,
            query: _myPets,
            builder: (context, pets, _) => pets.isEmpty
                ? const _NoPets()
                : UiForm(
                    to: (_) => OccasionsApi.join(id),
                    initial: const {'pet_id': null},
                    required: const {'pet_id'},
                    ask: (_) => Question(t('occasion.join_ask', {'title': occasion.title}), yes: t('common.yes_send'), icon: 'paw-print'),
                    send: t('common.send'),
                    sendIcon: 'send',
                    tone: ButtonTone.mint,
                    onSaved: (_, _) => context.leave('/app/occasions/$id'),
                    builder: (_, _) => [UiChoice(name: 'pet_id', label: t('occasion.who_comes'), choices: petChoices(pets))],
                  ),
          ),
        ],
      );
    },
  );
}
