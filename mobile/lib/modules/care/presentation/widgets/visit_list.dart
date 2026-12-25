import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import 'due_rows.dart';

/// How near a booked visit is, or how it ended.
class VisitTag extends StatelessWidget {
  const VisitTag(this.visit, {super.key});

  final Appointment visit;

  static const _looks = <String, Look>{'done': (icon: 'circle-check', tone: TagTone.mint), 'cancelled': (icon: 'ban', tone: TagTone.soft)};

  @override
  Widget build(BuildContext context) => switch (_looks[visit.status]) {
    null => UiTag(context.show.due(visit.daysLeft), icon: 'clock', tone: visit.daysLeft <= DueRows.soon ? TagTone.amber : TagTone.soft),
    final look => UiTag.look(context.t('visit.${visit.status}'), look),
  };
}

/// What kind of visit it is, and with whom.
String visitLine(BuildContext context, Appointment visit) => context.show.dots([
  context.t('record.kinds.${visit.kind}'),
  visit.byVet == null ? visit.doctor?.name : context.t('visit.by_vet', {'name': visit.byVet}),
]);

/// The visits of one pet: what is booked, and what has been.
class VisitList extends StatelessWidget {
  const VisitList(this.care, {super.key, required this.base});

  final CareApi care;

  /// The pet's own page, where its forms live.
  final String base;

  /// Each side changes what it wrote itself.
  bool _isMine(Appointment row) => (care.door == Door.vet) == (row.byVet != null);

  void _cancel(BuildContext context, Appointment row) => context.kernel.act(
    Verb.post,
    care.closeAppointment(row.id),
    body: const {'status': 'cancelled'},
    ask: Question(context.t('visit.cancel_ask', {'title': row.title}), yes: context.t('visit.cancel_yes'), icon: 'circle-x', tone: Tone.red),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiFlip(
      label: t('visit.past'),
      icon: 'history',
      actions: [UiButton(t('visit.new'), icon: 'calendar-plus', to: '$base/visits/new')],
      builder: (context, past) => Listing(
        care.appointments,
        query: {'per_page': 8, if (past) 'status': 'past'},
        icon: 'calendar-check',
        empty: t(past ? 'visit.none_past' : 'visit.none'),
        body: past ? null : t('visit.none_body'),
        builder: (context, rows) => lines(
          rows,
          (row) => UiRow(
            icon: row.icon,
            title: row.title,
            sub: visitLine(context, row),
            when: context.show.time(row.startsAt),
            state: VisitTag(row),
            actions: [
              if (row.isBooked) ...[
                UiButton(t('visit.finish'), icon: 'check', tone: ButtonTone.mint, size: ButtonSize.sm, to: '$base/records/new?visit=${row.id}'),
                if (_isMine(row)) UiButton.icon('pencil', label: t('common.edit'), size: ButtonSize.sm, to: '$base/visits/${row.id}'),
                UiButton.icon('x', label: t('visit.cancel'), size: ButtonSize.sm, onTap: () => _cancel(context, row)),
              ] else if (row.recordId != null)
                UiButton(t('visit.record'), icon: 'clipboard-list', tone: ButtonTone.soft, size: ButtonSize.sm, to: '$base/records/${row.recordId}'),
            ],
          ),
        ),
      ),
    );
  }
}
