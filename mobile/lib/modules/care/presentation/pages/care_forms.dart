import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/care_api.dart';
import '../widgets/medicine_form.dart';
import '../widgets/visit_form.dart';

/// The word in an address that opens an empty form.
const fresh = 'new';

/// Books a visit for the pet, or moves one.
class VisitPage extends StatelessWidget {
  const VisitPage(this.id, this.visit, {super.key});

  final String id;
  final String visit;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.owner, id);
    void leave() => context.leave(PetSheet.home(id));
    return PetSheet(
      id,
      title: context.t(visit == fresh ? 'visit.new' : 'visit.edit'),
      beside: [care.doctors, if (visit != fresh) care.appointment(visit)],
      children: (context, _) => [
        Load(
          care.doctors,
          builder: (context, doctors, _) => visit == fresh
              ? VisitForm(care, doctors: doctors, onSaved: leave)
              : Load(
                  care.appointment(visit),
                  fresh: true,
                  builder: (context, one, _) => VisitForm(care, visit: one, doctors: doctors, onSaved: leave),
                ),
        ),
      ],
    );
  }
}

class MedicinePage extends StatelessWidget {
  const MedicinePage(this.id, this.medicine, {super.key});

  final String id;
  final String medicine;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.owner, id);
    void leave() => context.leave(PetSheet.home(id, 'medicines'));
    return PetSheet(
      id,
      tab: 'medicines',
      title: context.t(medicine == fresh ? 'medicine.new' : 'medicine.edit'),
      beside: [if (medicine != fresh) care.medicine(medicine)],
      children: (context, _) => [
        medicine == fresh
            ? MedicineForm(care, onSaved: leave)
            : Load(
                care.medicine(medicine),
                fresh: true,
                builder: (context, one, _) => MedicineForm(care, medicine: one, onSaved: leave),
              ),
      ],
    );
  }
}

class DoctorPage extends StatelessWidget {
  const DoctorPage(this.id, this.doctor, {super.key});

  final String id;
  final String doctor;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final care = CareApi(Door.owner, id);
    final isNew = doctor == fresh;
    return PetSheet(
      id,
      tab: 'doctors',
      title: t(isNew ? 'doctors.add' : 'doctors.edit'),
      beside: [care.doctors],
      children: (context, _) => [
        Load(
          care.doctors,
          fresh: !isNew,
          builder: (context, doctors, _) {
            final one = doctors.where((one) => one.id == doctor).firstOrNull;
            return UiForm(
              to: (_) => one == null ? care.addDoctor : care.doctor(one.id),
              verb: one == null ? Verb.post : Verb.put,
              initial: {'name': one?.name ?? '', 'clinic_name': one?.clinic ?? '', 'phone': one?.phone ?? '', 'is_primary': one?.isPrimary ?? false, 'notes': one?.notes ?? ''},
              required: const {'name'},
              ask: (_) => Question(t('doctors.save_ask'), yes: t('common.yes_save'), icon: 'stethoscope'),
              send: t('common.save'),
              sendIcon: 'check',
              onSaved: (_, _) => context.leave(PetSheet.home(id, 'doctors')),
              builder: (context, _) => [
                UiText(name: 'name', icon: 'stethoscope', length: 80, label: t('doctors.name')),
                UiText(name: 'clinic_name', icon: 'hospital', length: 120, label: t('doctors.clinic')),
                UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', label: t('doctors.phone')),
                UiText(name: 'notes', icon: 'notebook-pen', length: 500, label: t('record.notes')),
                UiToggle(name: 'is_primary', icon: 'star', label: t('doctors.primary')),
              ],
            );
          },
        ),
      ],
    );
  }
}

/// Handing the pet to someone for some days. They get a guide link that closes on its own.
class StayPage extends StatelessWidget {
  const StayPage(this.id, {super.key});

  final String id;

  static const _week = 7;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return PetSheet(
      id,
      tab: 'care',
      title: t('stay.start'),
      children: (context, pet) => [
        UiForm(
          to: (_) => CareApi(Door.owner, id).startStay,
          initial: {'caretaker_name': '', 'caretaker_phone': '', 'starts_on': Calendar.day(), 'ends_on': Calendar.day(_week), 'notes': ''},
          required: const {'caretaker_name', 'starts_on', 'ends_on'},
          watch: const {'starts_on'},
          ask: (_) => Question(t('stay.start_ask', {'name': pet.name}), body: t('stay.start_body'), yes: t('common.yes_add'), icon: 'hand-heart'),
          send: t('common.save'),
          sendIcon: 'check',
          onSaved: (_, _) => context.leave(PetSheet.home(id, 'care')),
          builder: (context, form) => [
            UiText(name: 'caretaker_name', icon: 'user', length: 80, label: t('stay.name')),
            UiText(name: 'caretaker_phone', kind: TextKind.phone, icon: 'phone', label: t('stay.phone')),
            UiDate(name: 'starts_on', min: Calendar.day(), label: t('stay.from')),
            UiDate(name: 'ends_on', min: form.text('starts_on'), label: t('stay.to')),
            UiText(name: 'notes', rows: 2, length: 1000, label: t('stay.notes')),
          ],
        ),
      ],
    );
  }
}
