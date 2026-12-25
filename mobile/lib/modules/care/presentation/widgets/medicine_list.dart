import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import 'medicine_card.dart';

/// The medicines of one pet, with today's doses to tick off.
class MedicineList extends StatelessWidget {
  const MedicineList(this.care, {super.key, required this.base});

  final CareApi care;
  final String base;

  bool _isMine(Medicine row) => (care.door == Door.vet) == (row.byVet != null);

  void _stop(BuildContext context, Medicine row) => context.kernel.act(
    Verb.post,
    care.stopMedicine(row.id),
    ask: Question(context.t('medicine.stop_ask', {'name': row.name}), yes: context.t('medicine.stop_yes'), icon: 'octagon-x', tone: Tone.red),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiFlip(
      label: t('medicine.past'),
      icon: 'history',
      actions: [UiButton(t('medicine.new'), icon: 'plus', to: '$base/medicines/new')],
      builder: (context, past) => Listing(
        care.medicines,
        query: {'per_page': 8, if (past) 'status': 'past'},
        icon: 'pill',
        empty: t(past ? 'medicine.none_past' : 'medicine.none'),
        body: past ? null : t('medicine.none_body'),
        builder: (context, rows) => cards(
          rows,
          (row) => MedicineCard(
            row,
            door: care.door,
            actions: [
              if (_isMine(row)) UiButton.icon('pencil', label: t('common.edit'), size: ButtonSize.sm, to: '$base/medicines/${row.id}'),
              UiButton.icon('octagon-x', label: t('medicine.stop'), size: ButtonSize.sm, onTap: () => _stop(context, row)),
            ],
          ),
        ),
      ),
    );
  }
}
