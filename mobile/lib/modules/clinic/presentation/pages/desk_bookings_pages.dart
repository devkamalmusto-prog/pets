import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../widgets/booking_row.dart';
import '../widgets/desk_page.dart';
import 'bookings_pages.dart' show DoctorSelect, MoveForm;

/// All bookings of a desk, by what they wait for.
class DeskBookingsPage extends StatelessWidget {
  const DeskBookingsPage(this.id, {super.key, this.status});

  final String id;
  final String? status;

  static const _tabs = {'coming': 'calendar-check', 'requested': 'clock', 'past': 'history', 'missed': 'user-minus'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return DeskPage(
      id,
      title: t('nav.bookings'),
      icon: 'calendar-days',
      actions: (_, _) => [UiButton(t('desk.write'), icon: 'calendar-plus', to: '/desk/$id/bookings/new')],
      children: (_, _) => [
        UiPanel(
          padding: 14,
          children: [
            Kinds(
              open: status,
              kinds: [for (final MapEntry(:key, value: icon) in _tabs.entries) (key: key, label: t('desk.list.$key'), icon: icon, count: 0)],
              builder: (context, tabs, kind) {
                final open = kind ?? _tabs.keys.first;
                return Filtered(
                  const ['q'],
                  above: tabs,
                  placeholder: t('desk.search_booking'),
                  builder: (context, query) => Listing(
                    DeskApi(id).bookings,
                    query: {...query, 'status': open, 'per_page': 15},
                    live: const ['notice'],
                    icon: 'calendar-days',
                    empty: t('desk.none_$open'),
                    builder: (context, rows) => lines(rows, (row) => DeskBookingRow(row, desk: id)),
                  ),
                );
              },
            ),
          ],
        ),
      ],
    );
  }
}

/// One visit at the desk: who, what, and every next step.
class DeskBookingPage extends StatelessWidget {
  const DeskBookingPage(this.id, this.booking, {super.key});

  final String id;
  final String booking;

  Future<void> _openFile(BuildContext context, Booking row) async {
    final t = context.t;
    final kernel = context.kernel;
    final answer = await kernel.act(
      Verb.post,
      DeskApi(id).file(booking),
      ask: Question(t('desk.file_ask', {'name': row.pet!.name}), body: t('desk.file_body'), yes: t('desk.file'), icon: 'folder-open'),
    );
    if (answer != null) kernel.navigation.open('/vet/pets/${answer.data.text('pet_id')}');
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final api = DeskApi(id);
    return DeskPage(
      id,
      title: t('booking.one'),
      icon: 'calendar-check',
      back: '/desk/$id/bookings',
      beside: [api.booking(booking)],
      children: (context, desk) => [
        Load(
          api.booking(booking),
          live: const ['notice'],
          builder: (context, row, _) {
            final (pet, client, phone) = (row.pet, row.client, row.clientPhone);
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                UiRow(
                  title: row.petName ?? t('desk.guest'),
                  sub: pet?.kind,
                  when: row.isAhead ? show.due(row.daysLeft) : null,
                  icon: 'user',
                  lead: pet == null ? null : UiAvatar(media: pet.photo, icon: pet.species.icon, size: 76, ring: Shade.mint),
                  state: BookingTag(row.status),
                ),
                UiFacts([
                  (label: t('booking.when'), value: whenOf(context, row.startsAt, row.endsAt), icon: 'calendar-clock'),
                  (label: t('booking.service'), value: row.title, icon: row.icon),
                  (label: t('bill.client'), value: row.clientName, icon: 'user'),
                  (label: t('desk.guest_phone'), value: phone == null ? null : Format.ltr(phone), icon: 'phone'),
                  (label: t('booking.doctor'), value: row.doctor?.person.name, icon: 'stethoscope'),
                  (label: t('booking.price'), value: row.price == null ? null : show.syp(row.price!), icon: 'banknote'),
                  (label: t('booking.notes'), value: row.notes, icon: 'notebook-pen'),
                  (label: t('booking.reply'), value: row.reply, icon: 'reply'),
                ]),
                if (row.next.isNotEmpty) UiWrap(stepsOf(context, row, desk: id)),
                UiWrap([
                  if (row.opensFile && context.kernel.session.can(Permission.sign)) UiButton(t('desk.file'), icon: 'folder-open', onTap: () => _openFile(context, row)),
                  if (pet != null) UiButton(t('desk.patient'), icon: 'paw-print', tone: ButtonTone.soft, to: '/desk/$id/patients/${pet.id}'),
                  if (row.isAhead) UiButton(t('booking.move'), icon: 'calendar-clock', tone: ButtonTone.soft, to: '/desk/$id/bookings/${row.id}/move'),
                  if (desk.may('bills'))
                    UiButton(
                      t(row.bill == null ? 'bill.new' : 'bill.one'),
                      icon: 'receipt',
                      tone: ButtonTone.soft,
                      to: row.bill == null ? '/desk/$id/bills/new?booking=${row.id}' : '/desk/$id/bills/${row.bill!.id}',
                    ),
                  if (client != null && desk.mayWrite) DeskMessage(desk, client),
                  if (phone != null) UiButton(t('common.call'), icon: 'phone', tone: ButtonTone.line, to: Calls.phone(phone)),
                ]),
              ],
            );
          },
        ),
      ],
    );
  }
}

/// Writes to a client in the name of the desk.
class DeskMessage extends StatelessWidget {
  const DeskMessage(this.desk, this.client, {super.key});

  final Desk desk;
  final Client client;

  @override
  Widget build(BuildContext context) => MessageButton(person: client.id, organization: desk.isOrganization ? desk.profileId : null, desk: desk.id, name: client.name);
}

class DeskMovePage extends StatelessWidget {
  const DeskMovePage(this.id, this.booking, {super.key});

  final String id;
  final String booking;

  @override
  Widget build(BuildContext context) {
    final api = DeskApi(id);
    final home = '/desk/$id/bookings/$booking';
    return DeskPage(
      id,
      title: context.t('booking.move'),
      icon: 'calendar-clock',
      back: home,
      beside: [api.booking(booking)],
      children: (context, desk) => [
        Load(
          api.booking(booking),
          builder: (context, row, _) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 14,
            children: [
              UiHint(whenOf(context, row.startsAt), icon: 'clock'),
              MoveForm(row, to: api.booking(booking), daysAhead: desk.daysAhead, leave: home, doctors: desk.doctors),
            ],
          ),
        ),
      ],
    );
  }
}

/// Writes down someone who called or walked in: a pet of the platform by its code, or a guest.
class DeskWritePage extends StatefulWidget {
  const DeskWritePage(this.id, {super.key, this.code, this.date});

  final String id;
  final String? code;
  final String? date;

  @override
  State<DeskWritePage> createState() => _DeskWritePageState();
}

class _DeskWritePageState extends State<DeskWritePage> {
  static const _who = {'code': 'qr-code', 'guest': 'user-plus'};
  static const _hour = 'T09:00';

  String _open = _who.keys.first;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final (id, api) = (widget.id, DeskApi(widget.id));
    final byCode = _open == 'code';
    return DeskPage(
      id,
      title: t('desk.write'),
      icon: 'calendar-plus',
      back: '/desk/$id',
      beside: [api.offers],
      children: (context, desk) => [
        UiTabs(
          tabs: [for (final MapEntry(:key, value: icon) in _who.entries) (key: key, label: t('desk.who.$key'), icon: icon, count: 0)],
          open: _open,
          onOpen: (key) => setState(() => _open = key),
        ),
        Load(
          api.offers,
          query: const {'per_page': 50},
          builder: (context, offers, _) => UiForm(
            key: ValueKey(_open),
            to: (_) => api.write,
            initial: {
              if (byCode) 'pet_code': widget.code ?? '' else ...{'guest_name': '', 'guest_phone': '', 'guest_pet': ''},
              'offer_id': null,
              'vet_profile_id': null,
              'starts_at': widget.date == null || widget.date == Calendar.day() ? Calendar.minute() : '${widget.date}$_hour',
              'notes': '',
            },
            required: {byCode ? 'pet_code' : 'guest_name', 'starts_at'},
            shape: (values) => {...values, 'starts_at': Calendar.moment(values.maybe('starts_at'))},
            ask: (_) => Question(t('desk.write_ask'), yes: t('desk.write_yes'), icon: 'calendar-plus'),
            send: t('desk.write_yes'),
            sendIcon: 'calendar-check',
            onSaved: (envelope, _) => context.leave('/desk/$id/bookings/${envelope.need('data', Booking.new).id}'),
            builder: (context, _) => [
              if (byCode)
                UiText(name: 'pet_code', icon: 'qr-code', kind: TextKind.code, length: 8, label: t('pet.code'), hint: t('desk.code_hint'))
              else ...[
                UiText(name: 'guest_name', icon: 'user', length: 80, label: t('desk.guest_name')),
                UiText(name: 'guest_phone', icon: 'phone', kind: TextKind.phone, label: t('desk.guest_phone')),
                UiText(name: 'guest_pet', icon: 'paw-print', length: 60, label: t('desk.guest_pet')),
              ],
              UiDate(name: 'starts_at', kind: DateKind.minute, icon: 'calendar-clock', label: t('booking.when')),
              UiSelect(
                name: 'offer_id',
                icon: 'list-checks',
                label: t('booking.service'),
                options: [
                  for (final offer in offers)
                    if (offer.isActive) Option.of(offer.id, offer.name, icon: offer.icon),
                ],
              ),
              if (desk.doctors.length > 1) DoctorSelect(desk.doctors),
              UiText(name: 'notes', rows: 2, length: 500, label: t('booking.notes')),
            ],
          ),
        ),
      ],
    );
  }
}
