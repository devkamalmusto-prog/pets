import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';

/// Books a visit or moves it. The owner and the vet fill the same form.
class VisitForm extends StatelessWidget {
  const VisitForm(this.care, {super.key, this.visit, this.doctors = const [], required this.onSaved});

  final CareApi care;
  final Appointment? visit;

  /// Doctors the owner may name. The vet's own name comes with the account.
  final List<Doctor> doctors;
  final VoidCallback onSaved;

  static const _kinds = ['visit', 'vaccine', 'lab', 'surgery', 'deworming'];
  static const _hour = 'T10:00';

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = visit;
    final owner = care.door == Door.owner;
    return UiForm(
      to: (_) => one == null ? care.book : care.appointment(one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: {
        'kind': one?.kind ?? _kinds.first,
        'title': one?.title ?? '',
        'starts_at': one == null ? '${Calendar.day(1)}$_hour' : Calendar.minute(one.startsAt),
        if (owner) 'doctor_id': one?.doctor?.id ?? doctors.where((doctor) => doctor.isPrimary).firstOrNull?.id,
        'notes': one?.notes ?? '',
      },
      required: const {'kind', 'title', 'starts_at'},
      shape: (values) => {...values, 'starts_at': Calendar.moment(values.maybe('starts_at'))},
      ask: (_) => Question(t(one == null ? 'visit.book_ask' : 'visit.move_ask'), yes: t(one == null ? 'common.yes_add' : 'common.yes_save'), icon: 'calendar-plus'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) => onSaved(),
      builder: (context, _) => [
        UiChoice(name: 'kind', label: t('visit.kind'), choices: choicesOf({for (final kind in _kinds) kind: Looks.records[kind]!}, (kind) => t('record.kinds.$kind'))),
        UiText(name: 'title', icon: 'pencil', length: 120, label: t('visit.title'), placeholder: t('visit.title_hint')),
        UiDate(name: 'starts_at', kind: DateKind.minute, icon: 'calendar-clock', min: Calendar.minute(), label: t('visit.when')),
        if (owner && doctors.isNotEmpty) UiSelect(name: 'doctor_id', icon: 'stethoscope', options: doctorOptions(doctors), label: t('pet.vet')),
        UiText(name: 'notes', icon: 'notebook-pen', length: 500, label: t('record.notes')),
      ],
    );
  }
}

List<Option> doctorOptions(List<Doctor> doctors) => [for (final doctor in doctors) Option.of(doctor.id, doctor.name, icon: 'stethoscope')];
