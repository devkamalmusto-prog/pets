import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';

/// A medicine with its times and days. The owner and the vet fill the same form.
class MedicineForm extends StatelessWidget {
  const MedicineForm(this.care, {super.key, this.medicine, required this.onSaved});

  final CareApi care;
  final Medicine? medicine;
  final VoidCallback onSaved;

  static const _most = 4;
  static const _week = 6;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = medicine;
    return UiForm(
      to: (_) => one == null ? care.prescribe : care.medicine(one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: {
        'name': one?.name ?? '',
        'dose': one?.dose ?? '',
        'times_per_day': '${one?.timesPerDay ?? 1}',
        'starts_on': one?.startsOn ?? Calendar.day(),
        'ends_on': one == null ? Calendar.day(_week) : one.endsOn ?? '',
        'instructions': one?.instructions ?? '',
      },
      required: const {'name', 'times_per_day', 'starts_on'},
      shape: (values) => {...values, 'times_per_day': values.whole('times_per_day')},
      watch: const {'starts_on'},
      ask: (form) => Question(t('medicine.save_ask', {'name': form.text('name')}), yes: t('common.yes_save'), icon: 'pill'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) => onSaved(),
      builder: (context, form) => [
        UiText(name: 'name', icon: 'pill', length: 120, label: t('medicine.name')),
        UiText(name: 'dose', icon: 'droplet', length: 120, label: t('medicine.dose'), placeholder: t('medicine.dose_hint')),
        UiChoice(
          name: 'times_per_day',
          small: true,
          columns: 2,
          label: t('medicine.times_label'),
          choices: [for (var n = 1; n <= _most; n++) (value: '$n', label: t('medicine.times', const {}, n), icon: 'alarm-clock-check', media: null)],
        ),
        UiDate(name: 'starts_on', label: t('medicine.from')),
        UiDate(name: 'ends_on', icon: 'calendar-check', min: form.text('starts_on'), label: t('medicine.to'), hint: t('medicine.to_hint')),
        UiText(name: 'instructions', rows: 2, length: 500, label: t('medicine.instructions')),
      ],
    );
  }
}
