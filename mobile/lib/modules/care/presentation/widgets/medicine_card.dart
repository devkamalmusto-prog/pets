import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';

/// One medicine and the doses of today. A tap gives a dose, a tap on the last one takes it back.
class MedicineCard extends StatelessWidget {
  const MedicineCard(this.medicine, {super.key, required this.door, this.lead, this.actions = const []});

  final Medicine medicine;
  final Door door;
  final Widget? lead;
  final List<Widget> actions;

  static const _dose = 48.0;

  void _tick(BuildContext context, {required bool back}) {
    final t = context.t;
    final word = back ? 'back' : 'give';
    context.kernel.act(
      back ? Verb.delete : Verb.post,
      CareApi(door, medicine.petId).doses(medicine.id),
      ask: Question(t('medicine.${word}_ask', {'name': medicine.name}), body: medicine.dose, yes: t('medicine.${word}_yes'), icon: 'pill', tone: back ? Tone.amber : Tone.mint),
    );
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final until = medicine.endsOn == null ? t('medicine.open_end') : t('medicine.until', {'date': show.date(medicine.endsOn, short: true)});
    return UiPanel(
      padding: 14,
      spacing: 12,
      color: Shade.page,
      children: [
        UiRow(
          title: medicine.name,
          lead: lead ?? UiWell('pill', tone: medicine.isCurrent ? Tone.brand : Tone.amber),
          sub: show.dots([medicine.dose, t('medicine.times', const {}, medicine.timesPerDay), until]),
          when: [
            ?medicine.instructions,
            if (medicine.byVet != null) t('visit.by_vet', {'name': medicine.byVet}),
          ].join(' '),
          state: medicine.isCurrent ? null : UiTag(t('medicine.ended'), icon: 'history'),
          actions: medicine.isCurrent ? actions : const [],
        ),
        if (medicine.isCurrent) _today(context),
      ],
    );
  }

  Widget _today(BuildContext context) {
    final t = context.t;
    final given = medicine.dosesToday;
    return Row(
      spacing: 10,
      children: [
        Text(t('medicine.today'), style: Letter.label),
        Expanded(
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (var index = 0; index < medicine.timesPerDay; index++)
                UiTap(
                  label: t('medicine.dose_n', {'n': index + 1}),
                  selected: index < given,
                  radius: 16,
                  border: index >= given,
                  color: index < given ? Shade.mint : Shade.card,
                  onTap: index == given || index == given - 1 ? () => _tick(context, back: index < given) : null,
                  child: SizedBox.square(
                    dimension: _dose,
                    child: Center(child: UiIcon(index < given ? 'check' : 'pill', size: 26, color: index < given ? Shade.deep : Shade.brand)),
                  ),
                ),
            ],
          ),
        ),
        Text(Format.ltr('$given/${medicine.timesPerDay}'), style: Letter.strong),
      ],
    );
  }
}
