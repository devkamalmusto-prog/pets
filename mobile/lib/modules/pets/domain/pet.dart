import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../care/domain/care.dart';
import '../../family/domain/family.dart';
import '../../tags/domain/tag.dart';

extension type const Species(Json raw) implements Named {
  String get icon => raw.maybe('icon') ?? 'paw-print';
}

/// A pet as lists show it.
extension type const PetSummary(Json raw) implements Named {
  String get slug => raw.text('slug');
  Species get species => raw.need('species', Species.new);
  String? get breed => raw.maybe('breed');
  String? get gender => raw.maybe('gender');
  String? get birthDate => raw.maybe('birth_date');
  bool get isAgeVerified => raw.flag('is_age_verified');
  bool get isBirthEstimated => raw.flag('is_birth_estimated');
  Media? get photo => raw.one('photo', Media.new);
  String get status => raw.maybe('status') ?? 'active';
  Address? get address => raw.one('address', Address.new);
  String get kind => breed ?? species.name;
  bool get isLost => status == 'lost';

  // Only among the deleted ones.
  String? get deletedAt => raw.maybe('deleted_at');
  Json get linked => raw.one('linked', (row) => row) ?? const {};
}

/// Everything the owner wrote, the same words for the card, the vet and the form.
extension type const PetTraits(Json raw) implements PetSummary {
  String? get color => raw.maybe('color');
  String? get coat => raw.maybe('coat_type');
  bool? get isNeutered => raw['is_neutered'] as bool?;
  String? get marks => raw.maybe('distinctive_marks');
  String? get temperament => raw.maybe('temperament');
  String? get allergies => raw.maybe('allergies');
  String? get chronic => raw.maybe('chronic_conditions');
  String? get diet => raw.maybe('dietary_notes');
  String? get emergency => raw.maybe('emergency_instructions');
  bool get isPublic => raw.flag('is_public');
  bool get seeksMate => raw.flag('seeks_mate');
  double? get weight => raw.number('weight_kg');
  String? get blood => raw.maybe('blood_type');
  String? get microchip => raw.maybe('microchip_number');
}

/// A pet as its owner sees it.
extension type const Pet(Json raw) implements PetTraits {
  String? get breedId => raw.maybe('breed_id');
  String? get organizationId => raw.maybe('organization_id');
  String? get passport => raw.maybe('passport_number');
  Json get _qr => raw.need('qr', (row) => row);
  String get code => _qr.text('code');
  String get link => _qr.text('url');
  Json get privacy => _qr.one('privacy', (row) => row) ?? const {};
}

extension type const CardOwner(Json raw) {
  bool get isOrganization => raw.text('type') == 'organization';
  String get id => raw.text('id');
  String get name => raw.text('name');
  String get slug => raw.text('slug');
  Media? get avatar => raw.one('avatar', Media.new);
}

/// Someone to reach about a lost pet: the owner, the organization or whoever stands in for them.
extension type const CardContact(Json raw) {
  String get role => raw.text('role');
  String? get name => raw.maybe('name');
  String get phone => raw.text('phone');
}

extension type const CardVaccine(Json raw) {
  String get title => raw.text('title');
  String get on => raw.text('recorded_on');
  bool get sealed => raw.flag('sealed');
}

extension type const CardDoctor(Json raw) {
  String get name => raw.text('name');
  String? get clinic => raw.maybe('clinic_name');
  String? get phone => raw.maybe('phone');
}

extension type const CardAlert(Json raw) {
  String get id => raw.text('id');
  String get lastSeenAt => raw.text('last_seen_at');
  String? get notes => raw.maybe('notes');
  String? get reward => raw.maybe('reward');
  String get area => raw.text('area');
  GeoPoint? get location => raw.one('location', GeoPoint.new);
}

/// The public card: what the owner agreed to show.
extension type const PetCard(Json raw) implements PetTraits {
  String get code => raw.text('code');
  String get link => raw.text('url');
  int get followers => raw.whole('followers_count');
  CardOwner? get owner => raw.one('owner', CardOwner.new);
  String? get phone => raw.maybe('phone');
  List<CardContact> get contacts => raw.many('contacts', CardContact.new);
  bool get showsHealth => raw['health'] is Json;
  List<CardVaccine> get vaccines => raw.need('health', (row) => row).many('vaccines', CardVaccine.new);
  CardDoctor? get doctor => raw.need('health', (row) => row).one('doctor', CardDoctor.new);
  CardAlert? get alert => raw.one('alert', CardAlert.new);
  QrLook? get look => raw.one('look', QrLook.new);
  FamilyChart? get family => raw.one('family', FamilyChart.new);

  /// Only on the page a caretaker opens.
  CareStay? get stay => raw.one('stay', CareStay.new);
}
