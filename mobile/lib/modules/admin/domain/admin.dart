import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';

extension type const Overview(Json raw) {
  Json get totals => raw.need('totals', (row) => row);
  Json get waiting => raw.need('waiting', (row) => row);
  List<Growth> get growth => raw.many('growth', Growth.new);
  List<AreaTotal> get areas => raw.many('by_governorate', AreaTotal.new);
}

extension type const Growth(Json raw) {
  String get day => raw.text('day');
  double get users => raw.number('users') ?? 0;
  double get pets => raw.number('pets') ?? 0;
}

extension type const AreaTotal(Json raw) {
  String get name => raw.text('name');
  int get total => raw.whole('total');
}

extension type const Report(Json raw) {
  String get id => raw.text('id');
  String get type => raw.text('type');
  String get reason => raw.text('reason');
  String? get note => raw.maybe('note');
  String get status => raw.text('status');
  String? get text => raw.maybe('text');
  Person get reporter => raw.need('reporter', Person.new);
  String get createdAt => raw.text('created_at');
}

extension type const AuditEntry(Json raw) {
  String get id => raw.text('id');
  String get action => raw.text('action');
  String get subject => raw.text('subject_type');
  Json get changes => raw.one('changes', (row) => row) ?? const {};
  String? get ip => raw.maybe('ip');
  String get createdAt => raw.text('created_at');
  String? get actor => raw.maybe('actor');
}

/// The API describes each managed list, so one screen edits them all.
extension type const ReferenceField(Json raw) {
  String get name => raw.text('name');
  String get type => raw.text('type');
  bool get isRequired => raw.flag('required');
  String? get options => raw.maybe('options');
  List<String> get choices => raw.words('choices');
}

extension type const ReferenceList(Json raw) {
  String get key => raw.text('key');
  String get label => raw.text('label');
  String? get parent => raw.maybe('parent');
  List<ReferenceField> get fields => raw.many('fields', ReferenceField.new);
}

extension type const ReferenceRow(Json raw) {
  String get id => raw.text('id');
  String get label => raw.text('label');
  String? get deletedAt => raw.maybe('deleted_at');
}

extension type const Messaging(Json raw) {
  String? get trialCode => raw.maybe('trial_code');
  Json channel(String key) => raw.need(key, (row) => row);
  Json get devices => raw.one('devices', (row) => row) ?? const {};
}

extension type const NotificationKind(Json raw) {
  String get key => raw.text('key');
  String get module => raw.text('module');
  String get text => raw.text('text');
  bool get push => raw.flag('push');
  bool get mail => raw.flag('mail');
}

extension type const Broadcast(Json raw) {
  String get id => raw.text('id');
  Json get text => raw.need('text', (row) => row);
  String get link => raw.text('link');
  bool get push => raw.flag('push');
  bool get mail => raw.flag('mail');
  String? get role => raw.maybe('role');
  String? get governorate => raw.maybe('governorate');
  String get author => raw.text('author');
  int get people => raw.whole('people_count');
  int get pushed => raw.whole('pushed_count');
  bool get finished => raw.flag('finished');
  String get createdAt => raw.text('created_at');
}

extension type const Audience(Json raw) {
  int get people => raw.whole('people');
  List<Option> get roles => raw.many('roles', Option.new);
}
