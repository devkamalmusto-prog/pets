import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../widgets/desk_page.dart';

/// One month of a desk in numbers: money and visits.
class DeskReportPage extends StatefulWidget {
  const DeskReportPage(this.id, {super.key});

  final String id;

  @override
  State<DeskReportPage> createState() => _DeskReportPageState();
}

class _DeskReportPageState extends State<DeskReportPage> {
  /// Months from this one. Never more than zero.
  int _from = 0;

  static String _part(num n, num of) => '${of == 0 ? 0 : (n / of * 100).round()}%';

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final month = DateTime.utc(Calendar.now.year, Calendar.now.month + _from);
    return DeskPage(
      widget.id,
      title: t('nav.report'),
      icon: 'chart-column',
      children: (_, _) => [
        UiTurn('${show.month(month.month)} ${month.year}', before: t('common.previous'), after: t('common.next'), canAfter: _from < 0, onTurn: (by) => setState(() => _from += by)),
        Load(
          DeskApi(widget.id).report,
          query: {'month': month.toIso8601String().substring(0, 7)},
          waiting: const UiSkeleton(rows: 4),
          builder: (context, report, _) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 14,
            children: [
              UiTotals([
                (icon: 'hand-coins', label: t('report.received'), value: show.syp(report.received), to: null, alert: false),
                (icon: 'receipt', label: t('report.billed'), value: show.syp(report.billed), to: null, alert: false),
                (icon: 'clock', label: t('report.owed'), value: show.syp(report.owed), to: '/desk/${widget.id}/bills', alert: report.owed > 0),
                (icon: 'users', label: t('report.clients'), value: show.number(report.clients), to: null, alert: false),
              ]),
              UiTabbed(
                tabs: [
                  (
                    key: 'money',
                    label: t('report.money'),
                    icon: 'trending-up',
                    count: 0,
                    children: (_) => [
                      if (report.byDay.isEmpty)
                        UiEmpty(icon: 'hand-coins', title: t('report.no_money'))
                      else ...[
                        UiTrend(
                          points: [for (final day in report.byDay.keys) (on: day, value: report.byDay.number(day)!)],
                          label: t('report.by_day'),
                          format: show.syp,
                          fromZero: true,
                        ),
                        lines(
                          report.byMethod.keys.toList(),
                          (method) => UiRow(
                            icon: Looks.payMethods[method],
                            tone: Tone.mint,
                            title: t('bill.method.$method'),
                            sub: _part(report.byMethod.number(method)!, report.received),
                            when: show.syp(report.byMethod.number(method)!),
                          ),
                        ),
                      ],
                    ],
                  ),
                  (
                    key: 'visits',
                    label: t('report.visits'),
                    icon: 'calendar-check',
                    count: 0,
                    children: (_) => [
                      if (report.visits == 0)
                        UiEmpty(icon: 'calendar-days', title: t('report.no_visits'))
                      else ...[
                        lines(
                          report.bookings.keys.toList(),
                          (status) => UiRow(
                            icon: Looks.booking[status]!.icon,
                            title: t('booking.status.$status'),
                            sub: _part(report.bookings.whole(status), report.visits),
                            when: show.number(report.bookings.whole(status)),
                          ),
                        ),
                        UiPanel(
                          title: t('report.top'),
                          color: Shade.page,
                          spacing: 8,
                          children: [
                            for (final row in report.top)
                              Row(
                                spacing: 10,
                                children: [
                                  Expanded(child: Text(row.text('title'), style: Letter.body)),
                                  Text(show.number(row.whole('n')), style: Letter.strong),
                                ],
                              ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}
