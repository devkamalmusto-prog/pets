import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';

class BookingTag extends StatelessWidget {
  const BookingTag(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) => UiTag.look(context.t('booking.status.$status'), Looks.booking[status]!);
}

/// A booking in a list. The client sees where to go.
class BookingRow extends StatelessWidget {
  const BookingRow(this.booking, {super.key, required this.to});

  final Booking booking;
  final String to;

  @override
  Widget build(BuildContext context) {
    final picture = booking.practice?.picture;
    return UiRow(
      title: booking.practice?.name ?? booking.title,
      sub: context.show.dots([booking.title, booking.visitor]),
      when: context.show.time(booking.startsAt),
      to: to,
      icon: booking.icon,
      lead: picture == null ? null : UiAvatar(media: picture, size: 56),
      state: BookingTag(booking.status),
    );
  }
}

/// A booking as the desk sees it: who comes, and what to do next with one tap.
class DeskBookingRow extends StatelessWidget {
  const DeskBookingRow(this.booking, {super.key, required this.desk, this.hour = false, this.steps = true});

  final Booking booking;
  final String desk;

  /// The day is known already, so only the hour shows.
  final bool hour;
  final bool steps;

  @override
  Widget build(BuildContext context) {
    final show = context.show;
    final (pet, doctor) = (booking.pet, booking.doctor);
    return UiRow(
      title: booking.visitor,
      sub: show.dots([
        booking.title,
        booking.clientName,
        if (doctor != null) context.t('directory.doctor', {'name': doctor.person.name}),
      ]),
      when: hour ? show.clock(booking.startsAt) : show.time(booking.startsAt),
      to: '/desk/$desk/bookings/${booking.id}',
      icon: booking.icon,
      lead: pet == null ? null : UiAvatar(media: pet.photo, icon: pet.species.icon, size: 56),
      state: BookingTag(booking.status),
      actions: steps ? stepsOf(context, booking, desk: desk, small: true) : const [],
    );
  }
}

const _bad = {'declined', 'cancelled', 'missed'};

/// What the desk may do next with a booking. In a list only the good steps show.
List<Widget> stepsOf(BuildContext context, Booking booking, {required String desk, bool small = false}) {
  final t = context.t;
  return [
    for (final status in booking.next)
      if (!small || !_bad.contains(status))
        UiButton(
          t('booking.do.$status'),
          icon: Looks.booking[status]!.icon,
          size: small ? ButtonSize.sm : ButtonSize.md,
          tone: _bad.contains(status) ? ButtonTone.line : ButtonTone.mint,
          onTap: () => context.kernel.act(
            Verb.post,
            DeskApi(desk).step(booking.id),
            body: {'status': status},
            ask: Question(
              t('booking.do_ask.$status'),
              body: context.show.dots([booking.pet?.name ?? booking.guest?.name, booking.title]),
              yes: t('booking.do.$status'),
              icon: Looks.booking[status]!.icon,
              tone: _bad.contains(status) ? Tone.red : Tone.mint,
            ),
          ),
        ),
  ];
}

/// The day and the hours of a booking in words.
String whenOf(BuildContext context, String startsAt, [String? endsAt]) {
  final show = context.show;
  return '${show.day(startsAt)} · ${show.clock(startsAt)}${endsAt == null ? '' : ' – ${show.clock(endsAt)}'}';
}
