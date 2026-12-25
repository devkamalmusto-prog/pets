import '../../../../core/presentation/ui.dart';
import '../../domain/care.dart';

/// Who stands behind a record: a vet who sealed it, or the owner.
class SealTag extends StatelessWidget {
  const SealTag(this.record, {super.key, this.long = false});

  final MedicalRecord record;
  final bool long;

  @override
  Widget build(BuildContext context) => record.sealed
      ? UiTag(context.t(long ? 'record.sealed_long' : 'record.sealed'), icon: 'shield-check', tone: TagTone.mint)
      : UiTag(context.t('record.by_owner'), icon: 'pencil');
}

/// One record in a list. Its page opens from the line.
class RecordLine extends StatelessWidget {
  const RecordLine(this.record, {super.key, required this.to, this.actions = const []});

  final MedicalRecord record;
  final String to;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) => UiRow(
    icon: record.icon,
    title: record.title,
    sub: context.show.dots([context.t('record.kinds.${record.kind}'), record.doctor?.name]),
    when: context.show.date(record.recordedOn),
    state: SealTag(record),
    to: to,
    actions: actions,
  );
}
