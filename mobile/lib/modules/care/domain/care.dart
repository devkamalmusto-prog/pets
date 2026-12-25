import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';

extension type const Doctor(Json raw) implements Named {
  String? get clinic => raw.maybe('clinic_name');
  String? get phone => raw.maybe('phone');
  bool get isPrimary => raw.flag('is_primary');
  int get visits => raw.whole('visits_count');
  String? get lastVisitOn => raw.maybe('last_visit_on');
  String? get notes => raw.maybe('notes');
  String? get vetSlug => raw.maybe('vet_slug');
}

extension type const Prescription(Json raw) {
  String get name => raw.text('name');
  String? get dose => raw.maybe('dose');
  int? get timesPerDay => raw.number('times_per_day')?.toInt();
  int? get days => raw.number('days')?.toInt();
}

extension type const MedicalRecord(Json raw) {
  String get id => raw.text('id');
  String get kind => raw.text('kind');
  String get icon => raw.text('icon');
  String get title => raw.text('title');
  Named? get protocol => raw.one('protocol', Named.new);
  String get recordedOn => raw.text('recorded_on');
  String? get nextDueOn => raw.maybe('next_due_on');
  String? get reason => raw.maybe('visit_reason');
  String? get symptoms => raw.maybe('symptoms');
  String? get diagnosis => raw.maybe('diagnosis');
  String? get notes => raw.maybe('notes');
  List<Prescription> get prescriptions => raw.many('prescriptions', Prescription.new);
  double? get weight => raw.number('weight_kg');
  double? get temperature => raw.number('temperature');
  Doctor? get doctor => raw.one('doctor', Doctor.new);
  List<Media> get attachments => raw.many('attachments', Media.new);
  String? get amendsId => raw.maybe('amends_id');
  bool get sealed => raw.flag('sealed');
  String? get deletedAt => raw.maybe('deleted_at');
}

extension type const Reminder(Json raw) {
  String get id => raw.text('id');
  String get kind => raw.text('kind');
  String get icon => raw.text('icon');
  String get title => raw.text('title');
  String? get protocolId => raw.maybe('protocol_id');
  String get dueOn => raw.text('due_on');
  int get daysLeft => raw.whole('days_left');
  bool get isMandatory => raw.flag('is_mandatory');
  PetSummary? get pet => raw.one('pet', PetSummary.new);
}

extension type const Appointment(Json raw) {
  String get id => raw.text('id');
  String get petId => raw.text('pet_id');
  String get kind => raw.text('kind');
  String get icon => raw.text('icon');
  String get title => raw.text('title');
  String get startsAt => raw.text('starts_at');
  int get daysLeft => raw.whole('days_left');
  String get status => raw.text('status');
  bool get isBooked => status == 'scheduled';
  String? get notes => raw.maybe('notes');

  /// Name of the vet who booked it. Null when the owner did.
  String? get byVet => raw.maybe('by_vet');
  Doctor? get doctor => raw.one('doctor', Doctor.new);
  String? get recordId => raw.maybe('record_id');
  PetSummary? get pet => raw.one('pet', PetSummary.new);
}

extension type const Medicine(Json raw) {
  String get id => raw.text('id');
  String get petId => raw.text('pet_id');
  String get name => raw.text('name');
  String? get dose => raw.maybe('dose');
  int get timesPerDay => raw.whole('times_per_day');
  int get dosesToday => raw.whole('doses_today');
  String get startsOn => raw.text('starts_on');
  String? get endsOn => raw.maybe('ends_on');
  String? get instructions => raw.maybe('instructions');
  bool get isCurrent => raw.flag('is_current');
  String? get byVet => raw.maybe('by_vet');
  PetSummary? get pet => raw.one('pet', PetSummary.new);
}

extension type const Agenda(Json raw) {
  List<Appointment> get appointments => raw.many('appointments', Appointment.new);
  List<Medicine> get medicines => raw.many('medicines', Medicine.new);
}

extension type const WeightPoint(Json raw) {
  String get on => raw.text('on');
  double get kg => raw.number('kg') ?? 0;
}

extension type const VisitPin(Json raw) {
  String get pin => raw.text('pin');
  String get expiresAt => raw.text('expires_at');
}

extension type const CareStay(Json raw) {
  String get id => raw.text('id');
  String get caretaker => raw.text('caretaker_name');
  String? get phone => raw.maybe('caretaker_phone');
  String? get notes => raw.maybe('notes');
  String get startsOn => raw.text('starts_on');
  String get endsOn => raw.text('ends_on');
  bool get isOpen => raw.flag('is_open');
  String get link => raw.text('url');
}

extension type const VetDashboard(Json raw) {
  int get sealedTotal => raw.whole('sealed_total');
  int get sealedThisMonth => raw.whole('sealed_this_month');
  int get patients => raw.whole('patients_total');
  List<OpenFile> get open => raw.many('open', OpenFile.new);
  List<Reminder> get upcoming => raw.many('upcoming', Reminder.new);
  List<Appointment> get appointments => raw.many('appointments', Appointment.new);
}

/// A pet whose file the vet may read for now.
extension type const OpenFile(Json raw) {
  PetSummary get pet => raw.need('pet', PetSummary.new);
  String get petId => raw.text('pet_id');
  String get expiresAt => raw.text('expires_at');
}
