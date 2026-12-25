import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import 'visit_form.dart';

/// What is already known about a new record, for example the vaccine that fell due.
typedef RecordStart = ({String? kind, String? title, String? protocolId, String? visitId});

/// The one form for medical records. Owners keep their notes with it, vets seal theirs.
class RecordForm extends StatelessWidget {
  const RecordForm(this.care, {super.key, required this.speciesId, this.record, this.amends, this.start, this.doctors = const [], required this.onSaved});

  final CareApi care;
  final String speciesId;

  /// Present when an owner edits a record of their own.
  final MedicalRecord? record;

  /// The sealed record this one corrects.
  final MedicalRecord? amends;
  final RecordStart? start;
  final List<Doctor> doctors;
  final VoidCallback onSaved;

  static const _planned = {'vaccine', 'deworming'};
  static const _clinical = {'visit', 'surgery', 'lab', 'allergy', 'medication'};

  bool get _isVet => care.door == Door.vet;

  Json get _initial {
    final from = record ?? amends;
    return {
      'kind': from?.kind ?? start?.kind,
      'title': from?.title ?? start?.title ?? '',
      'protocol_id': from?.protocol?.id ?? start?.protocolId,
      'recorded_on': from?.recordedOn ?? Calendar.day(),
      'next_due_on': from?.nextDueOn ?? '',
      'visit_reason': from?.reason ?? '',
      'symptoms': from?.symptoms ?? '',
      'diagnosis': from?.diagnosis ?? '',
      'advice': from?.advice ?? '',
      'notes': from?.notes ?? '',
      'prescriptions': [
        ...?from?.prescriptions.map((row) => {...row.raw}),
      ],
      'weight_kg': from?.weight,
      'temperature': from?.temperature,
      'attachments': [...?from?.attachments.map((file) => file.id)],
      if (!_isVet) ...{'doctor_id': from?.doctor?.id, 'doctor_name': ''},
    };
  }

  Json _shape(Json values) => {
    ...values,
    'prescriptions': [
      for (final row in values['prescriptions'] as List)
        if ((row as Json).text('name').trim().isNotEmpty) row,
    ],
    'appointment_id': ?start?.visitId,
    if (_isVet) 'amends_id': ?amends?.id else if (values['doctor_id'] != null) 'doctor_name': null,
  };

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final initial = _initial;
    return UiForm(
      to: (_) => record == null ? care.addRecord : care.record(record!.id),
      verb: record == null ? Verb.post : Verb.put,
      initial: initial,
      required: {'kind', 'title', 'recorded_on', if (initial['kind'] == 'weight') 'weight_kg'},
      shape: _shape,
      watch: const {'kind', 'doctor_id'},
      ask: (_) => _isVet
          ? Question(t('record.seal_ask'), body: t('record.seal_body'), yes: t('record.seal_yes'), icon: 'shield-check')
          : Question(t('record.save_ask'), yes: t('common.yes_save'), icon: 'syringe'),
      send: t(_isVet ? 'record.seal' : 'common.save'),
      sendIcon: _isVet ? 'shield-check' : 'check',
      onSaved: (_, _) => onSaved(),
      steps: [
        FormStep(
          label: t('record.step_what'),
          icon: 'clipboard-list',
          names: const {'kind', 'title', 'recorded_on', 'next_due_on', 'protocol_id', 'weight_kg'},
          fields: (form) => _what(context, form),
        ),
        FormStep(label: t('record.step_more'), icon: 'notebook-pen', names: const {}, fields: (form) => _more(context, form)),
      ],
    );
  }

  List<Widget> _what(BuildContext context, FormController form) {
    final t = context.t;
    final kind = form.text('kind');
    final planned = _planned.contains(kind);
    return [
      UiChoice(
        name: 'kind',
        small: true,
        columns: 2,
        label: t('record.kind'),
        choices: choicesOf(Looks.records, (kind) => t('record.kinds.$kind')),
        onChanged: (now) => form.require('weight_kg', on: now == 'weight'),
      ),
      if (planned)
        UiSelect(
          name: 'protocol_id',
          icon: 'syringe',
          list: 'protocols',
          parent: speciesId,
          only: (plan) => plan.kind == kind,
          label: t('record.plan'),
          // The vaccine names the record, so nothing is typed.
          onOption: (plan) => plan == null ? null : form.change('title', plan.label),
        ),
      UiText(name: 'title', icon: 'pencil', length: 120, label: t('record.title'), placeholder: t('record.title_hint')),
      UiDate(name: 'recorded_on', max: Calendar.day(), label: t('record.on')),
      if (kind == 'weight')
        UiText(name: 'weight_kg', kind: TextKind.decimal, icon: 'weight', label: t('record.weight'))
      else
        UiDate(name: 'next_due_on', icon: 'calendar-clock', min: Calendar.day(1), label: t('record.next_on'), hint: planned ? t('record.next_hint') : null),
    ];
  }

  List<Widget> _more(BuildContext context, FormController form) {
    final t = context.t;
    final clinical = _clinical.contains(form.text('kind'));
    return [
      if (!_isVet) ...[
        UiSelect(name: 'doctor_id', icon: 'stethoscope', options: doctorOptions(doctors), label: t('pet.vet')),
        if (form.text('doctor_id') == null) UiText(name: 'doctor_name', icon: 'user-plus', length: 80, label: t('record.new_doctor')),
      ],
      if (clinical) ...[
        UiText(name: 'visit_reason', icon: 'circle-help', length: 300, label: t('record.reason')),
        UiText(name: 'diagnosis', icon: 'clipboard-check', length: 1000, label: t('record.diagnosis')),
        UiText(name: 'symptoms', icon: 'activity', length: 1000, label: t('record.symptoms')),
        if (_isVet) UiText(name: 'temperature', kind: TextKind.decimal, icon: 'thermometer', label: t('record.temperature')),
        FormRows(
          name: 'prescriptions',
          title: t('record.medicines'),
          add: t('record.add_medicine'),
          blank: const {'name': '', 'dose': ''},
          inputs: (_, row, edit) => [
            UiText(icon: 'pill', length: 120, placeholder: t('record.medicine'), value: row.text('name'), onChanged: (now) => edit({'name': now})),
            UiText(icon: 'clock', length: 120, placeholder: t('record.dose'), value: row.text('dose'), onChanged: (now) => edit({'dose': now})),
            UiText(
              kind: TextKind.whole,
              icon: 'alarm-clock-check',
              placeholder: t('medicine.times_label'),
              value: row.text('times_per_day'),
              onChanged: (now) => edit({'times_per_day': int.tryParse(now)}),
            ),
            UiText(
              kind: TextKind.whole,
              icon: 'calendar-days',
              placeholder: t('medicine.days_label'),
              value: row.text('days'),
              onChanged: (now) => edit({'days': int.tryParse(now)}),
            ),
            UiText(icon: 'circle-help', length: 200, placeholder: t('record.how_hint'), value: row.text('how'), onChanged: (now) => edit({'how': now})),
          ],
        ),
        UiText(name: 'advice', rows: 2, length: 1000, label: t('record.advice'), placeholder: t('record.advice_hint')),
      ],
      UiText(name: 'notes', rows: 2, length: 1000, label: t('record.notes')),
      UiFiles(name: 'attachments', collection: 'medical', documents: true, most: 6, current: (record ?? amends)?.attachments ?? const [], label: t('record.files')),
    ];
  }
}
