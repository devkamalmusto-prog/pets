import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/person_line.dart';
import '../../../family/presentation/widgets/mating_row.dart';
import '../../application/pets_api.dart';
import '../../domain/requests.dart';
import '../widgets/request_line.dart';

/// Everything that waits for an answer about a pet: adoption, a new owner, a family tie.
class RequestsPage extends StatelessWidget {
  const RequestsPage({super.key, this.tab});

  final String? tab;

  static const _most = {'per_page': 10};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    TabView view(String key, String icon, Widget list) => (key: key, label: t('requests.$key'), icon: icon, count: 0, children: (_) => [list]);
    return UiPage(
      children: [
        UiHead(t('nav.requests'), icon: 'inbox'),
        UiTabbed(
          open: tab,
          tabs: [
            view(
              'adoption',
              'house-heart',
              Listing(
                PetsApi.adoptions,
                query: _most,
                icon: 'house-heart',
                empty: t('requests.none_adoption'),
                builder: (_, rows) => lines(
                  rows,
                  (row) => RequestLine(
                    row,
                    title: row.incoming ? t('requests.wants', {'person': row.person.name, 'name': row.pet.name}) : t('requests.you_want', {'name': row.pet.name}),
                    sub: row.message,
                    to: '/app/requests/${row.id}',
                    warm: PetsApi.adoption(row.id),
                  ),
                ),
              ),
            ),
            view(
              'transfers',
              'arrow-left-right',
              Listing(PetsApi.transfers, query: _most, icon: 'arrow-left-right', empty: t('requests.none_transfers'), builder: (_, rows) => lines(rows, _Transfer.new)),
            ),
            view(
              'family',
              'heart',
              Listing(
                FamilyApi.matings,
                query: _most,
                icon: 'heart',
                empty: t('requests.none_family'),
                body: t('requests.none_family_body'),
                builder: (_, rows) => lines(rows, MatingRow.new),
              ),
            ),
            view(
              'pedigree',
              'network',
              Listing(FamilyApi.claims, query: _most, icon: 'network', empty: t('requests.none_pedigree'), builder: (_, rows) => lines(rows, _Claim.new)),
            ),
          ],
        ),
      ],
    );
  }
}

class _Transfer extends StatelessWidget {
  const _Transfer(this.row);

  final Transfer row;

  static const _looks = {'accept': ('circle-check', Tone.mint), 'decline': ('circle-x', Tone.red), 'cancel': ('ban', Tone.red)};

  void _answer(BuildContext context, String to) {
    final t = context.t;
    final (icon, tone) = _looks[to]!;
    context.kernel.act(
      Verb.post,
      PetsApi.answerTransfer(row.id, to),
      ask: Question(
        t('requests.transfer_$to', {'name': row.pet.name}),
        body: to == 'accept' ? t('requests.transfer_accept_body') : null,
        yes: t('requests.${to}_yes'),
        icon: icon,
        tone: tone,
      ),
    );
  }

  @override
  Widget build(BuildContext context) => RequestLine(
    row,
    title: context.t(row.incoming ? 'requests.transfer_in' : 'requests.transfer_out', {'name': row.pet.name, 'person': (row.incoming ? row.from : row.to).name}),
    sub: row.message,
    actions: row.incoming
        ? answerButtons(context, ({required yes}) => _answer(context, yes ? 'accept' : 'decline'))
        : [UiButton(context.t('requests.cancel'), tone: ButtonTone.line, size: ButtonSize.sm, onTap: () => _answer(context, 'cancel'))],
  );
}

/// Someone says that a pet of mine is the parent of theirs.
class _Claim extends StatelessWidget {
  const _Claim(this.row);

  final PedigreeClaim row;

  String _words(BuildContext context) => context.t(row.newborns > 0 ? 'requests.litter_of' : 'requests.${row.role}_of', {
    'parent': row.parent.name,
    'name': row.pet.name,
    'n': row.newborns,
  }, row.newborns > 0 ? row.newborns : 1);

  void _answer(BuildContext context, {required bool yes}) => context.kernel.act(
    Verb.post,
    FamilyApi.answerClaim(row.id),
    body: {'approve': yes},
    ask: Question(
      context.t(yes ? 'requests.claim_yes' : 'requests.claim_no'),
      body: _words(context),
      yes: context.t(yes ? 'requests.accept_yes' : 'requests.decline_yes'),
      icon: 'network',
      tone: yes ? Tone.mint : Tone.red,
    ),
  );

  @override
  Widget build(BuildContext context) => RequestLine(
    row,
    title: _words(context),
    sub: row.person.name,
    actions: row.incoming ? answerButtons(context, ({required yes}) => _answer(context, yes: yes)) : const [],
  );
}

/// One adoption request: who asks, their words, and the answer.
class AdoptionPage extends StatelessWidget {
  const AdoptionPage(this.id, {super.key});

  final String id;

  void _answer(BuildContext context, AdoptionRequest row, {required bool yes}) {
    final t = context.t;
    context.kernel.act(
      Verb.post,
      PetsApi.answerAdoption(id, yes ? 'accept' : 'decline'),
      ask: yes
          ? Question(
              t('requests.adopt_accept', {'name': row.pet.name, 'person': row.person.name}),
              body: t('requests.adopt_accept_body'),
              yes: t('requests.accept_yes'),
              icon: 'house-heart',
            )
          : Question(t('requests.decline_ask'), yes: t('requests.decline_yes'), icon: 'circle-x', tone: Tone.red),
    );
  }

  @override
  Widget build(BuildContext context) => LoadPage(
    PetsApi.adoption(id),
    builder: (context, row) => UiSheet(
      back: '/app/requests',
      title: context.t('requests.adoption_of', {'name': row.pet.name}),
      sub: context.show.ago(row.createdAt),
      lead: UiAvatar(media: row.pet.photo, name: row.pet.name, icon: row.pet.species.icon, size: 56),
      children: [
        Align(alignment: AlignmentDirectional.centerStart, child: RequestTag(row.status)),
        PersonLine.of(
          row.person,
          sub: row.phone == null ? null : Format.ltr(row.phone!),
          action: row.phone == null ? null : UiButton(context.t('common.call'), icon: 'phone', size: ButtonSize.sm, to: Calls.phone(row.phone!)),
        ),
        Text(row.message, style: Letter.body),
        if (row.incoming && row.isPending) UiWrap(answerButtons(context, ({required yes}) => _answer(context, row, yes: yes), size: ButtonSize.lg)),
      ],
    ),
  );
}

/// Asking to adopt: a few words about the new home.
class AskAdoptionPage extends StatelessWidget {
  const AskAdoptionPage(this.slug, {super.key});

  final String slug;

  @override
  Widget build(BuildContext context) => LoadPage(
    PetsApi.card(slug),
    builder: (context, card) {
      final t = context.t;
      return UiSheet(
        back: '/pets/$slug',
        title: t('adopt.form_title', {'name': card.name}),
        sub: t('adopt.free'),
        lead: UiAvatar(media: card.photo, name: card.name, icon: card.species.icon, size: 56),
        children: [
          UiForm(
            to: (_) => PetsApi.adopt(slug),
            initial: const {'message': ''},
            required: const {'message'},
            ask: (_) => Question(t('adopt.ask_confirm', {'name': card.name}), body: t('adopt.ask_note'), yes: t('common.yes_send'), icon: 'house-heart'),
            send: t('common.send'),
            sendIcon: 'send',
            onSaved: (_, _) => context.leave('/app/requests?tab=adoption'),
            builder: (_, _) => [UiText(name: 'message', rows: 5, length: 1000, label: t('adopt.message'), placeholder: t('adopt.message_hint'))],
          ),
        ],
      );
    },
  );
}
