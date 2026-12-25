import '../../../../core/presentation/ui.dart';
import '../../domain/care.dart';
import 'record_line.dart';

/// Everything one record holds.
class RecordView extends StatelessWidget {
  const RecordView(this.record, {super.key});

  final MedicalRecord record;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 14,
      children: [
        SealTag(record, long: true),
        UiFacts([
          (label: t('record.on'), value: show.date(record.recordedOn), icon: 'calendar-days'),
          (label: t('record.next_on'), value: show.date(record.nextDueOn), icon: 'calendar-clock'),
          (label: t('pet.vet'), value: record.doctor?.name, icon: 'stethoscope'),
          (label: t('record.weight'), value: record.weight == null ? null : show.weight(record.weight), icon: 'weight'),
          (label: t('record.temperature'), value: record.temperature == null ? null : t('unit.celsius', {'n': show.number(record.temperature!)}), icon: 'thermometer'),
          (label: t('record.reason'), value: record.reason, icon: 'circle-help'),
          (label: t('record.symptoms'), value: record.symptoms, icon: 'activity'),
          (label: t('record.diagnosis'), value: record.diagnosis, icon: 'clipboard-check'),
          (label: t('record.notes'), value: record.notes, icon: 'notebook-pen'),
        ]),
        if (record.prescriptions.isNotEmpty) ...[
          MedicineLines(record.prescriptions),
          if (record.rx != null) UiButton(t('rx.open'), icon: 'printer', tone: ButtonTone.soft, to: record.rx),
        ],
        if (record.advice != null) Advice(record.advice!),
        if (record.attachments.isNotEmpty) UiPapers(record.attachments, label: t('record.files')),
      ],
    );
  }
}

/// What to give, how much, how often and how. The same list on a record and on a prescription.
class MedicineLines extends StatelessWidget {
  const MedicineLines(this.medicines, {super.key});

  final List<Prescription> medicines;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return lines(
      medicines,
      (medicine) => UiRow(
        icon: 'pill',
        title: medicine.name,
        sub: context.show.dots([
          medicine.dose,
          if (medicine.timesPerDay case final times?) t('medicine.times', const {}, times),
          if (medicine.days case final days?) t('medicine.for_days', const {}, days),
        ]),
        state: medicine.how == null ? null : UiWords(medicine.how!, style: Letter.label.on(Shade.brand)),
      ),
    );
  }
}

/// What the vet asks to do at home.
class Advice extends StatelessWidget {
  const Advice(this.words, {super.key});

  final String words;

  @override
  Widget build(BuildContext context) => UiNotice(icon: 'house-heart', title: context.t('record.advice'), body: words, tone: Tone.mint);
}
