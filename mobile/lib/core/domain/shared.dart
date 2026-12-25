import 'json.dart';

extension type const Named(Json raw) {
  String get id => raw.text('id');
  String get name => raw.text('name');
}

extension type const Media(Json raw) {
  String get id => raw.text('id');
  String get url => raw.text('url');
  String get small => raw.maybe('thumb_url') ?? url;
  String get mime => raw.text('mime');
  String? get name => raw.maybe('name');
  bool get isPicture => mime.startsWith('image/');
}

extension type const GeoPoint(Json raw) {
  GeoPoint.at(double lat, double lng) : raw = {'lat': lat, 'lng': lng};
  double get lat => raw.number('lat') ?? 0;
  double get lng => raw.number('lng') ?? 0;
}

extension type const Address(Json raw) {
  Named? get governorate => raw.one('governorate', Named.new);
  Named? get city => raw.one('city', Named.new);
  String? get district => raw.maybe('district');
  String? get street => raw.maybe('address');
  GeoPoint? get location => raw.one('location', GeoPoint.new);

  /// The form fields that edit an address.
  static Json fields(Address? from) => {
    'governorate_id': from?.governorate?.id,
    'city_id': from?.city?.id,
    'district': from?.district ?? '',
    'address': from?.street ?? '',
    'location': from?.location,
  };
}

/// One line of a list to choose from.
extension type const Option(Json raw) {
  Option.of(String value, String label, {String? icon}) : raw = {'value': value, 'label': label, 'icon': icon};
  String get value => raw.text('value');
  String get label => raw.text('label');
  String? get icon => raw.maybe('icon');
  String? get key => raw.maybe('key');
  String? get kind => raw.maybe('kind');
  String? get instructions => raw.maybe('instructions');
  int? get repeatDays => raw.number('repeat_days')?.toInt();
  bool get needsReference => raw.flag('needs_reference');
  GeoPoint? get location => raw.one('location', GeoPoint.new);
}

extension type const Person(Json raw) implements Named {
  String get slug => raw.text('slug');
  Media? get avatar => raw.one('avatar', Media.new);
}

enum Permission {
  pets('pets.manage'),
  write('community.write'),
  sign('medical.sign'),
  admin('admin.view'),
  users('users.manage'),
  roles('roles.manage'),
  directory('directory.review'),
  reference('reference.manage'),
  content('content.manage'),
  moderate('community.moderate'),
  emergency('emergency.monitor'),
  audit('audit.view'),
  billing('billing.manage'),
  messaging('messaging.manage'),
  platform('platform.manage');

  const Permission(this.key);
  final String key;
}

/// Who is signed in, or someone the administration manages.
extension type const Account(Json raw) implements Person {
  String? get email => raw.maybe('email');
  String? get phone => raw.maybe('phone');
  String? get bio => raw.maybe('bio');
  String? get emergencyName => raw.maybe('emergency_contact_name');
  String? get emergencyPhone => raw.maybe('emergency_contact_phone');
  Address? get address => raw.one('address', Address.new);
  Named get role => raw.need('role', Named.new);
  String get roleKey => raw.need('role', (role) => role).text('key');
  bool get suspended => raw.text('status') == 'suspended';
  bool get verified => raw.flag('verified');
  bool get takesMessages => raw.need('preferences', (one) => one).flag('messages');
  bool get wantsMail => raw.need('preferences', (one) => one).flag('mail');
  String get createdAt => raw.text('created_at');
  String? get deletedAt => raw.maybe('deleted_at');
  bool can(Permission permission) => raw.words('permissions').contains(permission.key);

  /// The first page after signing in: where this person works.
  String get home => !verified
      ? '/verify'
      : can(Permission.admin)
      ? '/admin'
      : can(Permission.sign)
      ? '/vet'
      : '/app';
}
