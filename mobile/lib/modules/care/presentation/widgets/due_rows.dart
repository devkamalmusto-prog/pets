import '../../../../core/presentation/ui.dart';
import '../../domain/care.dart';

/// Vaccines and routines by date. A finished one opens the record form with its details in.
class DueRows extends StatelessWidget {
  const DueRows(this.reminders, {super.key, this.petId});

  final List<Reminder> reminders;

  /// The pet they belong to, when the rows do not name one.
  final String? petId;

  /// Days ahead that count as soon.
  static const soon = 7;

  static int near(List<Reminder> rows) => rows.where((row) => row.daysLeft <= soon).length;

  String _finish(Reminder row) =>
      '${Uri(path: '/app/pets/${row.pet?.id ?? petId}/records/new', queryParameters: {'kind': row.kind, 'title': row.title, 'protocol': ?row.protocolId})}';

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    if (reminders.isEmpty) return UiEmpty(icon: 'calendar-check', title: t('owner.next.none'), body: t('owner.next.none_body'));
    return lines(
      reminders,
      (row) => UiRow(
        icon: row.icon,
        title: row.title,
        sub: show.dots([row.pet?.name, t(row.isMandatory ? 'owner.next.mandatory' : 'owner.next.advised')]),
        when: show.date(row.dueOn),
        tone: row.daysLeft < 0 ? Tone.red : Tone.brand,
        state: UiTag(
          show.due(row.daysLeft),
          icon: 'clock',
          tone: row.daysLeft < 0
              ? TagTone.red
              : row.daysLeft <= soon
              ? TagTone.amber
              : TagTone.soft,
        ),
        trailing: UiButton(t('common.done'), icon: 'check', tone: ButtonTone.mint, size: ButtonSize.sm, to: _finish(row)),
      ),
    );
  }
}
