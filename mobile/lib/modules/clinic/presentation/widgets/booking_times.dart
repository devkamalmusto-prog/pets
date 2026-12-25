import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';

/// Free times of one place, a week at a glance and one tap to choose.
class BookingTimes extends StatefulWidget {
  const BookingTimes({super.key, required this.practice, required this.daysAhead, required this.value, required this.onChanged, this.offer, this.doctor});

  final String practice;
  final String? offer;
  final String? doctor;
  final int daysAhead;
  final String? value;
  final ValueChanged<String?> onChanged;

  @override
  State<BookingTimes> createState() => _BookingTimesState();
}

class _BookingTimesState extends State<BookingTimes> {
  static const _long = 7;

  int _week = 0;
  String? _day;

  @override
  void didUpdateWidget(BookingTimes old) {
    super.didUpdateWidget(old);
    // Another service or doctor has other free times.
    if ((old.offer != widget.offer || old.doctor != widget.doctor) && widget.value != null) WidgetsBinding.instance.addPostFrameCallback((_) => widget.onChanged(null));
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final days = [for (var n = 0; n < _long; n++) Calendar.day(_week * _long + n)];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiTurn(
          '${show.date(days.first, short: true)} – ${show.date(days.last, short: true)}',
          before: t('booking.week_before'),
          after: t('booking.week_after'),
          canBefore: _week > 0,
          canAfter: _week < widget.daysAhead ~/ _long,
          onTurn: (by) => setState(() => _week += by),
        ),
        Load(
          BookingApi.times(widget.practice),
          query: {'from': days.first, 'days': _long, 'offer_id': ?widget.offer, 'vet_profile_id': ?widget.doctor},
          waiting: const UiSkeleton(rows: 2),
          builder: (context, times, _) {
            final open = days.where((day) => day == _day && times.words(day).isNotEmpty).firstOrNull ?? days.where((day) => times.words(day).isNotEmpty).firstOrNull;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                Row(
                  spacing: 4,
                  children: [
                    for (final day in days)
                      Expanded(
                        child: _Day(day, isOpen: day == open, onTap: times.words(day).isEmpty ? null : () => setState(() => _day = day)),
                      ),
                  ],
                ),
                if (open == null)
                  UiEmpty(icon: 'calendar-days', title: t('booking.no_times'), body: t('booking.no_times_body'))
                else
                  UiGrid(
                    columns: 3,
                    spacing: 8,
                    children: [
                      for (final time in times.words(open))
                        UiButton(show.clock(time), size: ButtonSize.sm, tone: time == widget.value ? ButtonTone.brand : ButtonTone.line, onTap: () => widget.onChanged(time)),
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

class _Day extends StatelessWidget {
  const _Day(this.day, {required this.isOpen, required this.onTap});

  final String day;
  final bool isOpen;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final when = Calendar.parse(day);
    final ink = isOpen
        ? Shade.white
        : onTap == null
        ? Shade.hint
        : Shade.ink;
    return UiTap(
      onTap: onTap,
      selected: isOpen,
      color: isOpen
          ? Shade.brand
          : onTap == null
          ? Shade.page
          : Shade.well,
      radius: 16,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 9),
        child: Column(
          children: [
            FittedBox(
              fit: BoxFit.scaleDown,
              child: Text(context.show.weekday(when), style: Letter.tiny.on(ink)),
            ),
            Text('${when.day}', style: Letter.heading.on(ink)),
          ],
        ),
      ),
    );
  }
}
