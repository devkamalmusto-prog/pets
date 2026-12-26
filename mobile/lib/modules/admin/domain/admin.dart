import 'dart:convert';

import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';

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

  /// The smallest and the largest number.
  (num, num)? get between => raw['between'] is List ? ((raw['between'] as List)[0] as num, (raw['between'] as List)[1] as num) : null;

  /// A text in both languages.
  bool get isSpoken => type.startsWith('translated');

  /// What it holds before anybody fills it.
  Object? get blank => switch (type) {
    'translated' || 'translated_long' => const <String, dynamic>{},
    'toggle' => false,
    'choices' || 'order' => const <String>[],
    'text' || 'link' || 'place' || 'icon' || 'color' => '',
    _ => null,
  };
}

/// Fields the API describes, read as one form.
extension DescribedForm on List<ReferenceField> {
  /// The saved values, or what a new one starts with.
  Json filled(Json? saved) => {for (final field in this) field.name: saved?[field.name] ?? (saved == null ? field.raw['default'] : null) ?? field.blank};

  /// Texts in two languages and switches have checks of their own.
  Set<String> get plainRequired => {
    for (final field in this)
      if (field.isRequired && field.type != 'toggle' && !field.isSpoken) field.name,
  };

  /// Whether every text that must be there is written in both languages.
  bool spokenInFull(Json values, int languages) =>
      where((field) => field.isRequired && field.isSpoken)
          .every((field) => values.need(field.name, (text) => text).values.nonNulls.where((text) => '$text'.trim().isNotEmpty).length == languages);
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
  String? get key => raw.maybe('key');
  String? get slug => raw.maybe('slug');
  String? get icon => raw.maybe('icon');

  /// What it belongs to, such as the species of a vaccine.
  String? get above => raw.maybe('above');

  /// Its name in the other language, beside the label.
  String? get english => raw.one('name', (name) => name)?.maybe('en');
  Json get pictures => raw.one('pictures', (all) => all) ?? const {};
  Media? get picture => pictures.isEmpty ? null : Media(pictures.values.first as Json);
}

/// Any pet of the platform, with who keeps it.
extension type const ManagedPet(Json raw) implements PetSummary {
  Person get owner => raw.need('owner', Person.new);
  bool get isPublic => raw.flag('is_public');
  String get createdAt => raw.text('created_at');
}

/// One input of a way of sending.
typedef ChannelField = ({String name, String icon, String type, List<String> choices, bool secret, String? needed});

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

/// Reads what Firebase gives to download: the server's key, or the settings of the Android app.
Json? readFirebaseFile(String text) {
  try {
    final file = jsonDecode(text) as Json;
    if (file.maybe('private_key') != null && file.maybe('client_email') != null) return {'service_account': text};
    final app = file.many('client', (row) => row).firstOrNull;
    if (app == null) return null;
    return {
      'sender_id': file.need('project_info', (row) => row).text('project_number'),
      'android_app_id': app.need('client_info', (row) => row).text('mobilesdk_app_id'),
      'android_api_key': app.many('api_key', (row) => row).first.text('current_key'),
    };
  } on Object {
    return null;
  }
}
