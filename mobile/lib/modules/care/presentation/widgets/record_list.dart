import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import 'record_line.dart';

/// The medical file as its owner keeps it, with what was deleted beside it.
class RecordList extends StatefulWidget {
  const RecordList(this.care, {super.key, required this.base});

  final CareApi care;
  final String base;

  @override
  State<RecordList> createState() => _RecordListState();
}

class _RecordListState extends State<RecordList> {
  String? _kind;

  CareApi get _care => widget.care;

  void _restore(MedicalRecord record) => context.kernel.act(
    Verb.post,
    _care.restoreRecord(record.id),
    ask: Question(context.t('record.restore_ask', {'title': record.title}), yes: context.t('common.yes_restore'), icon: 'undo-2'),
  );

  void _remove(MedicalRecord record) {
    final (t, kernel) = (context.t, context.kernel);
    kernel.act(
      Verb.delete,
      _care.record(record.id),
      ask: Question(t('record.delete_ask', {'title': record.title}), body: t('record.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
      undo: () => kernel.act(Verb.post, _care.restoreRecord(record.id)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final base = '${widget.base}/records';
    return UiFlip(
      label: t('common.deleted'),
      icon: 'trash-2',
      actions: [UiButton(t('record.new'), icon: 'plus', to: '$base/new')],
      builder: (context, trashed) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 14,
        children: [
          UiSelect(
            icon: 'funnel',
            placeholder: t('record.kind'),
            value: _kind,
            options: [for (final MapEntry(:key, :value) in Looks.records.entries) Option.of(key, t('record.kinds.$key'), icon: value)],
            onChanged: (now) => setState(() => _kind = now as String?),
          ),
          if (_kind == 'weight')
            Load(
              _care.weights,
              waiting: const SizedBox.shrink(),
              builder: (context, points, _) => points.isEmpty
                  ? const SizedBox.shrink()
                  : UiTrend(label: t('record.weight_trend'), points: [for (final point in points) (on: point.on, value: point.kg)], format: show.weight),
            ),
          Listing(
            _care.records,
            query: {'per_page': 8, 'kind': ?_kind, if (trashed) 'trashed': 1},
            icon: 'syringe',
            empty: t(trashed ? 'record.none_deleted' : 'record.none'),
            builder: (context, rows) => lines(
              rows,
              (record) => RecordLine(
                record,
                to: '$base/${record.id}',
                actions: [
                  if (record.deletedAt != null)
                    UiButton(t('common.restore'), icon: 'undo-2', tone: ButtonTone.soft, size: ButtonSize.sm, onTap: () => _restore(record))
                  else if (!record.sealed) ...[
                    UiButton.icon('pencil', label: t('record.edit'), size: ButtonSize.sm, to: '$base/${record.id}/edit'),
                    UiButton.icon('trash-2', label: t('common.delete'), size: ButtonSize.sm, onTap: () => _remove(record)),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
