import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../../ratings/presentation/widgets/rating_list.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../widgets/bill_paper.dart';
import '../widgets/booking_row.dart';
import '../widgets/booking_times.dart';

/// The visits a person booked, and the bills they were given.
class BookingsPage extends StatelessWidget {
  const BookingsPage({super.key, this.tab});

  final String? tab;

  static const _tabs = {'coming': 'calendar-check', 'past': 'history', 'bills': 'receipt'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    Widget bookings(String key) => Listing(
      BookingApi.all,
      query: {'per_page': 12, if (key == 'past') 'status': key},
      live: const ['notice'],
      icon: 'calendar-check',
      empty: t('booking.none_$key'),
      body: key == 'coming' ? t('booking.none_coming_body') : null,
      builder: (context, rows) => lines(rows, (row) => BookingRow(row, to: '/app/bookings/${row.id}')),
    );
    return UiPage(
      children: [
        UiHead(
          t('nav.bookings'),
          sub: t('booking.sub'),
          icon: 'calendar-check',
          actions: [UiButton(t('booking.book'), icon: 'calendar-plus', to: '/directory?bookable=1')],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            for (final MapEntry(:key, value: icon) in _tabs.entries)
              (
                key: key,
                label: t('booking.$key'),
                icon: icon,
                count: 0,
                children: (_) => [
                  if (key != 'bills')
                    bookings(key)
                  else
                    Listing(
                      BookingApi.bills,
                      query: const {'per_page': 12},
                      icon: 'receipt',
                      empty: t('booking.none_bills'),
                      builder: (context, rows) => lines(rows, (row) => BillRow(row, to: '/app/bills/${row.id}')),
                    ),
                ],
              ),
          ],
        ),
      ],
    );
  }
}

/// One booking of the reader, with all they can still do about it.
class BookingPage extends StatelessWidget {
  const BookingPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return LoadPage(
      BookingApi.one(id),
      live: const ['notice'],
      builder: (context, row) {
        final (place, doctor) = (row.practice, row.doctor);
        return UiSheet(
          title: place?.name ?? t('booking.one'),
          sub: row.isAhead ? show.due(row.daysLeft) : null,
          icon: 'calendar-check',
          back: '/app/bookings',
          bare: true,
          children: [
            UiPanel(
              children: [
                BookingTag(row.status),
                UiFacts([
                  (label: t('booking.when'), value: whenOf(context, row.startsAt), icon: 'calendar-clock'),
                  (label: t('booking.service'), value: row.title, icon: row.icon),
                  (label: t('booking.pet'), value: row.pet?.name, icon: row.pet?.species.icon ?? 'paw-print'),
                  (label: t('booking.doctor'), value: doctor?.person.name, icon: 'stethoscope'),
                  (label: t('booking.price'), value: row.price == null ? null : show.syp(row.price!), icon: 'banknote'),
                  (label: t('profile.area'), value: show.dots([show.area(place?.address), place?.address?.street]), icon: 'map-pin'),
                  (label: t('booking.notes'), value: row.notes, icon: 'notebook-pen'),
                  (label: t('booking.reply'), value: row.reply, icon: 'reply'),
                ]),
                UiWrap([
                  if (row.isAhead) UiButton(t('booking.move'), icon: 'calendar-clock', to: '/app/bookings/move/${row.id}'),
                  if (place?.phone != null) UiButton(t('common.call'), icon: 'phone', tone: ButtonTone.soft, to: Calls.phone(place!.phone!)),
                  if (place != null) ...[
                    MessageButton(name: place.name, organization: place.isOrganization ? place.profileId : null, person: place.isOrganization ? null : doctor?.person.id),
                    UiButton(t('booking.place'), icon: place.icon, tone: ButtonTone.line, to: place.link),
                  ],
                  if (row.bill != null) UiButton(t('bill.one'), icon: 'receipt', tone: ButtonTone.line, to: '/app/bills/${row.bill!.id}'),
                  if (row.isAhead)
                    UiButton(
                      t('booking.cancel'),
                      icon: 'ban',
                      tone: ButtonTone.ghost,
                      onTap: () => context.kernel.act(
                        Verb.post,
                        BookingApi.cancel(id),
                        ask: Question(t('booking.cancel_ask'), body: t('booking.cancel_body'), yes: t('booking.cancel'), icon: 'ban', tone: Tone.red),
                      ),
                    ),
                ]),
              ],
            ),
            if (row.status == 'done')
              UiPanel(
                title: t('booking.rate'),
                icon: 'star',
                children: [RatingForm(key: ValueKey(row.myRating?.id), to: BookingApi.rate(row.id), mine: row.myRating, name: place?.name ?? '')],
              ),
          ],
        );
      },
    );
  }
}

class MoveBookingPage extends StatelessWidget {
  const MoveBookingPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    BookingApi.one(id),
    builder: (context, row) => UiSheet(
      title: context.t('booking.move'),
      sub: whenOf(context, row.startsAt),
      icon: 'calendar-clock',
      back: '/app/bookings/$id',
      children: [MoveForm(row, to: BookingApi.one(id), daysAhead: row.practice?.daysAhead ?? 30, leave: '/app/bookings/$id')],
    ),
  );
}

/// Another time for a booking. The desk may give it another doctor too.
class MoveForm extends StatelessWidget {
  const MoveForm(this.booking, {super.key, required this.to, required this.daysAhead, required this.leave, this.doctors = const []});

  final Booking booking;
  final Endpoint<Booking> to;
  final int daysAhead;
  final String leave;
  final List<DoctorChoice> doctors;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiForm(
      to: (_) => to,
      verb: Verb.put,
      initial: {'starts_at': null, if (doctors.isNotEmpty) 'vet_profile_id': booking.doctor?.id},
      required: const {'starts_at'},
      watch: {'starts_at', if (doctors.isNotEmpty) 'vet_profile_id'},
      ask: (form) => Question(t('booking.move_ask'), body: whenOf(context, form.text('starts_at')!), yes: t('booking.move'), icon: 'calendar-clock'),
      send: t('booking.move'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave(leave),
      builder: (context, form) => [
        if (doctors.length > 1) DoctorSelect(doctors),
        BookingTimes(
          practice: booking.practiceId,
          offer: booking.offerId,
          doctor: doctors.isEmpty ? booking.doctor?.id : form.text('vet_profile_id'),
          daysAhead: daysAhead,
          value: form.text('starts_at'),
          onChanged: (time) => form.change('starts_at', time),
        ),
      ],
    );
  }
}

class DoctorSelect extends StatelessWidget {
  const DoctorSelect(this.doctors, {super.key});

  final List<DoctorChoice> doctors;

  @override
  Widget build(BuildContext context) => UiSelect(
    name: 'vet_profile_id',
    icon: 'stethoscope',
    label: context.t('booking.doctor'),
    options: [for (final one in doctors) Option.of(one.id, one.person.name, icon: 'stethoscope')],
  );
}

/// A bill the reader was given.
class BillPage extends StatelessWidget {
  const BillPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    BookingApi.bill(id),
    builder: (context, bill) => UiSheet(title: context.t('bill.one'), icon: 'receipt', back: '/app/bookings?tab=bills', children: [BillPaper(bill)]),
  );
}
