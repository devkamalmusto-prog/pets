import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../ratings/domain/rating.dart';

extension type const Branch(Json raw) implements Named {
  String? get phone => raw.maybe('phone');
  bool get isMain => raw.flag('is_main');
  Json? get hours => raw.one('working_hours', (row) => row);
  Address get address => raw.need('address', Address.new);
}

extension type const Member(Json raw) {
  String get id => raw.text('id');
  String get role => raw.text('role');

  /// What a manager let this person do.
  List<String> get abilities => raw.words('abilities');
  bool get accepted => raw.flag('accepted');
  Person get person => raw.need('person', Person.new);
}

/// What the reviewers see and answer, for organizations and vets alike.
extension type const UnderReview(Json raw) {
  String get id => raw.text('id');
  String? get licenseNumber => raw.maybe('license_number');
  Media? get license => raw.one('license', Media.new);
  String get status => raw.text('status');
  String? get reviewNote => raw.maybe('review_note');
  String get createdAt => raw.text('created_at');
}

extension type const Organization(Json raw) implements Named {
  String get kind => raw.text('kind');
  String get icon => raw.text('icon');
  String get slug => raw.text('slug');
  String? get about => raw.maybe('about');
  Media? get logo => raw.one('logo', Media.new);
  Media? get cover => raw.one('cover', Media.new);
  String get phone => raw.text('phone');
  String? get whatsapp => raw.maybe('whatsapp');
  String? get email => raw.maybe('email');
  String? get website => raw.maybe('website');

  /// Ids of the managed list of services.
  List<String> get services => raw.words('services');
  bool get isEmergency => raw.flag('is_emergency');
  bool get takesBookings => raw.flag('takes_bookings');
  Stars? get rating => raw.one('rating', Stars.new);

  /// The reader works at its reception desk.
  bool get hasDesk => raw.flag('has_desk');
  bool get verified => raw.flag('verified');
  int get followers => raw.whole('followers_count');
  List<Branch> get branches => raw.many('branches', Branch.new);
  Branch? get main => branches.where((branch) => branch.isMain).firstOrNull ?? branches.firstOrNull;
  double? get distance => raw.number('distance_km');
  List<Member> get team => raw.many('team', Member.new);
  UnderReview get review => UnderReview(raw);
}

extension type const Membership(Json raw) {
  String get id => raw.text('id');
  String get role => raw.text('role');
  List<String> get abilities => raw.words('abilities');
  bool get accepted => raw.flag('accepted');
  Organization get organization => raw.need('organization', Organization.new);
}

extension type const Vet(Json raw) {
  String get id => raw.text('id');
  String get slug => raw.text('slug');
  Person get person => raw.need('person', Person.new);
  Named? get specialty => raw.one('specialty', Named.new);
  String? get about => raw.maybe('about');
  String? get phone => raw.maybe('phone');
  bool get takesBookings => raw.flag('takes_bookings');
  Stars? get rating => raw.one('rating', Stars.new);
  int? get experience => raw.number('experience_years')?.toInt();
  bool get verified => raw.flag('verified');
  int get followers => raw.whole('followers_count');
  Address get address => raw.need('address', Address.new);
  List<Organization> get worksAt => raw.many('works_at', Organization.new);
  double? get distance => raw.number('distance_km');
  UnderReview get review => UnderReview(raw);
}

extension type const SearchHit(Json raw) {
  String get id => raw.text('id');
  String get type => raw.text('type');
  String get title => raw.text('title');
  String? get subtitle => raw.maybe('subtitle');
  String get link => raw.text('link');
  String get icon => raw.text('icon');
  Media? get image => raw.one('image', Media.new);
  bool get verified => raw.flag('verified');
  double? get rating => raw.number('rating');
  List<String> get marks => raw.words('marks');
  double? get distance => raw.number('distance_km');
}
