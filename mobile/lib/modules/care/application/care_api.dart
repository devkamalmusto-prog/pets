import '../../../core/application/endpoint.dart';
import '../../pets/domain/pet.dart';
import '../domain/care.dart';

/// Who is writing: the owner from their pet's page, or the vet from the file they opened.
enum Door {
  owner('records'),
  vet('medical-records');

  const Door(this.records);
  final String records;
}

/// The care of one pet. Owner and vet do the same things through their own door.
class CareApi {
  const CareApi(this.door, this.petId);

  final Door door;
  final String petId;

  /// A prescription by the code printed on it.
  static Endpoint<Rx> rx(String code) => Endpoint.one('public/prescriptions/${segment(code)}', Rx.new);

  String get _at => '${door.name}/pets/$petId';

  Endpoint<List<MedicalRecord>> get records => Endpoint.many('$_at/${door.records}', MedicalRecord.new);
  Endpoint<MedicalRecord> get addRecord => Endpoint.one('$_at/${door.records}', MedicalRecord.new);
  Endpoint<MedicalRecord> record(String id) => Endpoint.one('$_at/${door.records}/$id', MedicalRecord.new);
  Endpoint<List<Appointment>> get appointments => Endpoint.many('$_at/appointments', Appointment.new);
  Endpoint<Appointment> get book => Endpoint.one('$_at/appointments', Appointment.new);
  Endpoint<Appointment> appointment(String id) => Endpoint.one('$_at/appointments/$id', Appointment.new);
  Endpoint<Appointment> closeAppointment(String id) => Endpoint.one('$_at/appointments/$id/close', Appointment.new);
  Endpoint<List<Medicine>> get medicines => Endpoint.many('$_at/medicines', Medicine.new);
  Endpoint<Medicine> get prescribe => Endpoint.one('$_at/medicines', Medicine.new);
  Endpoint<Medicine> medicine(String id) => Endpoint.one('$_at/medicines/$id', Medicine.new);
  Endpoint<Medicine> stopMedicine(String id) => Endpoint.one('$_at/medicines/$id/stop', Medicine.new);
  Endpoint<Medicine> doses(String id) => Endpoint.one('$_at/medicines/$id/doses', Medicine.new);

  // Only the owner's door has these.
  Endpoint<MedicalRecord> restoreRecord(String id) => Endpoint.one('$_at/records/$id/restore', MedicalRecord.new);
  Endpoint<List<WeightPoint>> get weights => Endpoint.many('$_at/weights', WeightPoint.new);
  Endpoint<List<Reminder>> get due => Endpoint.many('$_at/next-due', Reminder.new);
  Endpoint<List<Doctor>> get doctors => Endpoint.many('$_at/doctors', Doctor.new);
  Endpoint<Doctor> get addDoctor => Endpoint.one('$_at/doctors', Doctor.new);
  Endpoint<Doctor> doctor(String id) => Endpoint.one('$_at/doctors/$id', Doctor.new);
  Endpoint<VisitPin> get pin => Endpoint.one('$_at/vet-pin', VisitPin.new);
  Endpoint<List<CareStay>> get stays => Endpoint.many('$_at/care', CareStay.new);
  Endpoint<CareStay> get startStay => Endpoint.one('$_at/care', CareStay.new);
  Endpoint<void> closeStay(String id) => Endpoint.none('$_at/care/$id/close');

  static final reminders = Endpoint.many('owner/reminders', Reminder.new);
  static final agenda = Endpoint.one('owner/agenda', Agenda.new);
}

/// What a verified vet does with a pet whose owner opened the file.
abstract final class VetApi {
  static final dashboard = Endpoint.one('vet/dashboard', VetDashboard.new);
  static final open = Endpoint.one('vet/access-pet', OpenFile.new);
  static Endpoint<PetCard> pet(String id) => Endpoint.one('vet/pets/$id', PetCard.new);
  static Endpoint<void> confirmAge(String id) => Endpoint.none('vet/pets/$id/verify-age');
}
