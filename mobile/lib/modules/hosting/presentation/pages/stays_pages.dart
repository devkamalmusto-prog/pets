import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/person_line.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_choices.dart';
import '../../../ratings/presentation/widgets/rating_list.dart';
import '../../application/hosting_api.dart';
import '../../domain/hosting.dart';
import '../widgets/host_tile.dart';
import '../widgets/stay_row.dart';

/// Stays the reader asked for, and those they host.
class StaysPage extends StatelessWidget {
  const StaysPage({super.key, this.tab});

  final String? tab;

  static const _tabs = {'sent': 'paw-print', 'hosting': 'house-heart'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('nav.stays'),
          sub: t('stay.sub'),
          icon: 'house-heart',
          actions: [
            UiButton(t('host.find'), icon: 'search', to: '/hosts'),
            UiButton(t('host.home'), icon: 'hand-heart', tone: ButtonTone.soft, to: '/app/stays/home'),
          ],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            for (final MapEntry(:key, value: icon) in _tabs.entries)
              (
                key: key,
                label: t('stay.$key'),
                icon: icon,
                count: 0,
                children: (_) => [
                  Listing(
                    HostingApi.stays,
                    query: {'status': key, 'per_page': 12},
                    live: const ['notice'],
                    icon: 'house-heart',
                    empty: t('stay.none_$key'),
                    body: t('stay.none_${key}_body'),
                    builder: (context, rows) => lines(rows, StayRow.new),
                  ),
                ],
              ),
          ],
        ),
      ],
    );
  }
}

/// One stay, from the first request to the return of the pet.
class StayDetailsPage extends StatelessWidget {
  const StayDetailsPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(HostingApi.stay(id), live: const ['notice'], builder: _page);

  Widget _page(BuildContext context, Stay row) {
    final (t, show, kernel) = (context.t, context.show, context.kernel);
    final (pet, other) = (row.pet, row.other);
    return UiSheet(
      title: t('stay.of', {'name': pet.name}),
      sub: row.isStranger ? t('stay.call') : null,
      icon: 'house-heart',
      back: row.isStranger ? '/hosts?tab=calls' : '/app/stays',
      children: [
        UiRow(
          title: pet.name,
          sub: pet.kind,
          to: '/pets/${pet.slug}',
          lead: UiAvatar(media: pet.photo, icon: pet.species.icon, size: 76, ring: Shade.mint),
          state: StayTag(row.status),
        ),
        if (row.message != null) UiHint(row.message!, icon: 'message-circle'),
        UiFacts([
          (label: t('stay.starts_on'), value: show.day(row.startsOn), icon: 'calendar-check'),
          (label: t('stay.ends_on'), value: show.day(row.endsOn), icon: 'calendar-days'),
          (label: t('stay.length'), value: t('stay.days', const {}, row.days), icon: 'moon'),
          (label: t('host.price'), value: priceOf(context, row.price), icon: 'banknote'),
          (label: t('stay.total'), value: row.total == null ? null : show.syp(row.total!), icon: 'calculator'),
          (label: t('profile.area'), value: row.area, icon: 'map-pin'),
          (label: t('stay.phone'), value: other?.phone == null ? null : Format.ltr(other!.phone!), icon: 'phone'),
        ]),
        if (other != null)
          PersonLine.of(
            other,
            sub: t(row.isOwner ? 'host.one' : 'stay.owner'),
            action: Row(
              children: [
                if (row.conversationId != null) UiButton.icon('message-circle', label: t('social.message_to', {'name': other.name}), to: '/chat/${row.conversationId}'),
                if (other.phone != null) UiButton.icon('phone', label: t('common.call'), to: Calls.phone(other.phone!)),
              ],
            ),
          ),
        if (row.myTurn)
          UiNotice(
            icon: 'bell-ring',
            title: t(row.isHost ? 'stay.turn_host' : 'stay.turn_owner'),
            tone: Tone.mint,
            child: UiWrap(stayAnswers(context, row, page: id)),
          ),
        if (row.isOwner && (row.status == 'open' || row.status == 'settled')) ...[
          UiHeading(t('stay.offers_title')),
          if (row.answers.isEmpty)
            UiEmpty(icon: 'megaphone', title: t('stay.no_offers'), body: t('stay.no_offers_body'))
          else
            lines(
              row.answers,
              (one) => UiRow(
                title: one.host?.name ?? '',
                sub: one.message,
                when: priceOf(context, one.price),
                to: '/app/stays/${one.id}',
                lead: UiAvatar(media: one.host?.avatar, name: one.host?.name, size: 56),
                state: one.myTurn ? null : StayTag(one.status),
                actions: one.myTurn ? stayAnswers(context, one, page: id, size: ButtonSize.sm) : const [],
              ),
            ),
        ],
        if (row.isStranger && row.status == 'open') _OfferForm(row),
        if (row.isOwner && row.status == 'returned' && row.host != null)
          RatingForm(key: ValueKey(row.rating?.id), to: HostingApi.rating(id), mine: row.rating, name: row.host!.name),
        UiWrap([
          if (row.guide != null) UiButton(t('stay.guide'), icon: 'notebook-pen', to: row.guide),
          if (row.isOwner && row.status == 'accepted')
            UiButton(
              t('stay.return'),
              icon: 'house-heart',
              tone: ButtonTone.mint,
              onTap: () => kernel.act(
                Verb.post,
                HostingApi.giveBack(id),
                ask: Question(t('stay.return_ask', {'name': pet.name}), body: t('stay.return_body'), yes: t('stay.return'), icon: 'house-heart', tone: Tone.mint),
              ),
            ),
          if (row.canCancel)
            UiButton(
              t('stay.cancel'),
              icon: 'ban',
              tone: ButtonTone.line,
              onTap: () => kernel.act(
                Verb.post,
                HostingApi.cancel(id),
                ask: Question(t('stay.cancel_ask'), body: t('stay.cancel_body'), yes: t('stay.cancel'), icon: 'ban', tone: Tone.red),
              ),
            ),
        ]),
      ],
    );
  }
}

/// Someone answers an open call with their own words and price.
class _OfferForm extends StatelessWidget {
  const _OfferForm(this.stay);

  final Stay stay;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPanel(
      title: t('stay.offer'),
      icon: 'hand-heart',
      color: Shade.page,
      children: [
        UiForm(
          to: (_) => HostingApi.offer(stay.id),
          initial: {'message': '', 'price_per_day': stay.price},
          ask: (_) => Question(t('stay.offer_ask', {'name': stay.pet.name}), body: t('stay.offer_body'), yes: t('common.yes_send'), icon: 'hand-heart'),
          send: t('stay.offer'),
          sendIcon: 'hand-heart',
          tone: ButtonTone.mint,
          onSaved: (envelope, _) => context.leave('/app/stays/${envelope.need('data', Stay.new).id}'),
          builder: (context, _) => [
            UiText(name: 'message', rows: 2, length: 500, label: t('stay.message'), placeholder: t('stay.offer_hint')),
            UiText(name: 'price_per_day', icon: 'banknote', kind: TextKind.whole, label: t('stay.price'), hint: t('stay.price_hint')),
          ],
        ),
      ],
    );
  }
}

/// Asks one host for some days, or calls to everyone nearby.
class NewStayPage extends StatelessWidget {
  const NewStayPage({super.key, this.host, this.pet});

  final String? host;
  final String? pet;

  @override
  Widget build(BuildContext context) => host == null ? _page(context, null) : LoadPage(HostingApi.host(host!), beside: [PetsApi.mine], builder: _page);

  Widget _page(BuildContext context, Host? host) {
    final t = context.t;
    return UiSheet(
      title: host == null ? t('stay.call') : t('stay.ask_of', {'name': host.person.name}),
      sub: t(host == null ? 'stay.call_sub' : 'stay.ask_sub'),
      icon: 'house-heart',
      back: host == null ? '/hosts' : '/hosts/${host.person.slug}',
      children: [
        Load(
          PetsApi.mine,
          query: const {'per_page': 50},
          builder: (context, pets, _) => pets.isEmpty
              ? UiEmpty(
                  icon: 'paw-print',
                  title: t('stay.no_pets'),
                  actions: [UiButton(t('nav.add'), icon: 'plus', to: '/app/pets/new')],
                )
              : _form(context, host, pets),
        ),
      ],
    );
  }

  Widget _form(BuildContext context, Host? host, List<PetSummary> pets) {
    final (t, show) = (context.t, context.show);
    final home = context.kernel.session.me?.address;
    return UiForm(
      to: (_) => HostingApi.ask,
      initial: {
        'pet_id': pet ?? (pets.length == 1 ? pets.first.id : null),
        'host_id': host?.id,
        'starts_on': null,
        'ends_on': null,
        'message': '',
        'price_per_day': host?.price,
        if (host == null) ...{'governorate_id': home?.governorate?.id, 'city_id': home?.city?.id},
      },
      required: {'pet_id', 'starts_on', 'ends_on', if (host == null) 'governorate_id'},
      watch: const {'starts_on', 'governorate_id'},
      ask: (form) => Question(
        host == null ? t('stay.call_ask') : t('stay.ask_ask', {'name': host.person.name}),
        body: '${show.day(form.text('starts_on')!)} – ${show.day(form.text('ends_on')!)}',
        yes: t('common.yes_send'),
        icon: 'house-heart',
      ),
      send: t('common.send'),
      sendIcon: 'send',
      onSaved: (envelope, _) => context.leave('/app/stays/${envelope.need('data', Stay.new).id}'),
      builder: (context, form) => [
        UiChoice(name: 'pet_id', label: t('stay.which_pet'), choices: petChoices(pets)),
        UiDate(name: 'starts_on', icon: 'calendar-check', min: Calendar.day(), label: t('stay.starts_on')),
        UiDate(name: 'ends_on', min: form.text('starts_on') ?? Calendar.day(), label: t('stay.ends_on')),
        if (host == null) ...[
          UiSelect(name: 'governorate_id', list: 'governorates', icon: 'map', label: t('place.governorate')),
          UiSelect(name: 'city_id', list: 'cities', icon: 'building-2', parent: form.text('governorate_id'), needsParent: true, label: t('place.city')),
        ],
        UiText(
          name: 'price_per_day',
          icon: 'banknote',
          kind: TextKind.whole,
          label: t('stay.price'),
          hint: host?.price == null ? t('stay.price_hint') : t('stay.price_of_host', {'price': show.syp(host!.price!)}),
        ),
        UiText(name: 'message', rows: 3, length: 500, label: t('stay.message'), placeholder: t('stay.message_hint')),
      ],
    );
  }
}

/// The home the reader opens to other people's pets.
class MyHomePage extends StatelessWidget {
  const MyHomePage({super.key});

  static const _mostPhotos = 8;
  static const _mostPets = 30;

  @override
  Widget build(BuildContext context) => LoadPage(HostingApi.me, fresh: true, builder: _page);

  Widget _page(BuildContext context, Host? host) {
    final t = context.t;
    final address = host?.address ?? context.kernel.session.me?.address;
    return UiSheet(
      title: t('host.home'),
      sub: t('host.home_sub'),
      icon: 'house-heart',
      back: '/app/stays',
      children: [
        if (host != null && host.isOpen) UiButton(t('account.public'), icon: 'eye', tone: ButtonTone.soft, to: '/hosts/${host.person.slug}'),
        UiForm(
          to: (_) => HostingApi.me,
          verb: Verb.put,
          initial: {
            'is_open': host?.isOpen ?? true,
            'about': host?.about ?? '',
            'species': host?.species ?? const <String>[],
            'comforts': host?.comforts ?? const <String>[],
            'max_pets': host?.mostPets ?? 1,
            'price_per_day': host?.price,
            'attachments': [for (final photo in host?.photos ?? const <Media>[]) photo.id],
            ...Address.fields(address),
          },
          required: const {'governorate_id', 'max_pets'},
          ask: (form) => Question(t(form['is_open'] == true ? 'host.save_ask' : 'host.save_closed_ask'), yes: t('common.yes_save'), icon: 'house-heart'),
          send: t('common.save'),
          sendIcon: 'check',
          onSaved: (_, _) => context.leave('/app/stays'),
          steps: [
            FormStep(
              label: t('host.step.about'),
              icon: 'house-heart',
              names: const {'max_pets'},
              fields: (_) => [
                UiToggle(name: 'is_open', icon: 'house-heart', label: t('host.is_open'), hint: t('host.is_open_hint')),
                UiText(name: 'about', rows: 3, length: 1000, label: t('host.about'), placeholder: t('host.about_hint')),
                UiSelect(name: 'species', list: 'species', icon: 'paw-print', many: true, label: t('host.species'), placeholder: t('host.any_species')),
                UiSelect(
                  name: 'comforts',
                  icon: 'house',
                  many: true,
                  label: t('host.comforts'),
                  placeholder: t('host.comforts_hint'),
                  options: [for (final MapEntry(:key, value: icon) in Looks.comforts.entries) Option.of(key, t('mark.$key'), icon: icon)],
                ),
                UiText(name: 'price_per_day', icon: 'banknote', kind: TextKind.whole, label: t('host.price'), hint: t('host.price_hint')),
                UiCount(name: 'max_pets', max: _mostPets, label: t('host.max_pets')),
              ],
            ),
            FormStep(
              label: t('host.step.place'),
              icon: 'map-pin',
              names: const {'governorate_id'},
              fields: (_) => [UiPlace(pin: true, street: true, pinLabel: t('host.pin'))],
            ),
            FormStep(
              label: t('host.step.photos'),
              icon: 'camera',
              names: const {},
              fields: (_) => [UiFiles(name: 'attachments', collection: 'host', most: _mostPhotos, current: host?.photos ?? const [], label: t('host.photos'))],
            ),
          ],
        ),
      ],
    );
  }
}
