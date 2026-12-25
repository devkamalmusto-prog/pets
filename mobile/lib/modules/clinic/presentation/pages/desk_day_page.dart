import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../widgets/booking_row.dart';
import '../widgets/desk_page.dart';

/// Everyone who comes on one day, and what to do with each.
class DeskDayPage extends StatefulWidget {
  const DeskDayPage(this.id, {super.key});

  final String id;

  @override
  State<DeskDayPage> createState() => _DeskDayPageState();
}

class _DeskDayPageState extends State<DeskDayPage> {
  /// Days from today.
  int _from = 0;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final on = Calendar.day(_from);
    final (id, api) = (widget.id, DeskApi(widget.id));
    return DeskPage(
      id,
      isHome: true,
      title: t('desk.day'),
      icon: 'calendar-check',
      children: (context, desk) => [
        if (!desk.isOpen)
          UiEmpty(
            icon: 'calendar-plus',
            title: t('desk.start'),
            body: t('desk.start_body'),
            actions: [if (desk.may('settings')) UiButton(t('desk.start_yes'), icon: 'settings', to: '/desk/$id/settings')],
          ),
        if (desk.may('desk'))
          Load(
            api.day,
            query: {'date': on},
            live: const ['notice'],
            waiting: const UiSkeleton(rows: 4),
            builder: (context, day, _) {
              int count(String status) => day.bookings.where((row) => row.status == status).length;
              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: 14,
                children: [
                  UiTotals([
                    (icon: 'clock', label: t('desk.to_answer'), value: show.number(day.waiting), to: '/desk/$id/bookings?status=requested', alert: day.waiting > 0),
                    (icon: 'calendar-check', label: t('desk.expected'), value: show.number(count('confirmed')), to: null, alert: false),
                    (icon: 'map-pinned', label: t('booking.status.arrived'), value: show.number(count('arrived')), to: null, alert: false),
                    (icon: 'circle-check', label: t('booking.status.done'), value: show.number(count('done')), to: null, alert: false),
                  ]),
                  UiPanel(
                    children: [
                      UiTurn(show.day(on), before: t('desk.day_before'), after: t('desk.day_after'), onTurn: (by) => setState(() => _from += by)),
                      UiWrap([
                        UiButton(t('desk.write'), icon: 'calendar-plus', to: '/desk/$id/bookings/new?date=$on'),
                        if (_from != 0) UiButton(t('time.today'), icon: 'undo-2', tone: ButtonTone.line, onTap: () => setState(() => _from = 0)),
                      ]),
                      UiHint(day.opens == null ? t('desk.day_off') : t('desk.hours', {'open': day.opens, 'close': day.closes}), icon: day.opens == null ? 'moon' : 'clock'),
                      if (day.bookings.isEmpty)
                        UiEmpty(icon: 'calendar-days', title: t('desk.free_day'))
                      else
                        lines(day.bookings, (row) => DeskBookingRow(row, desk: id, hour: true)),
                    ],
                  ),
                ],
              );
            },
          ),
      ],
    );
  }
}
