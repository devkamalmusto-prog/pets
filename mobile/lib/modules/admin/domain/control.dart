import '../../../core/domain/json.dart';
import 'admin.dart';

/// One group of settings on the control page.
extension type const SettingGroup(Json raw) {
  String get key => raw.text('key');
  String get icon => raw.text('icon');

  /// Names of the values that differ from the original.
  List<String> get changed => raw.words('changed');
}

/// The same group with its fields, ready to be edited.
extension type const SettingForm(Json raw) implements SettingGroup {
  List<ReferenceField> get fields => raw.many('fields', ReferenceField.new);
  Json get values => raw.need('values', (row) => row);
  Json get pictures => raw.one('pictures', (row) => row) ?? const {};
}

/// Answers the platform keeps for a while.
extension type const CacheArea(Json raw) {
  String get key => raw.text('key');
  String get icon => raw.text('icon');
  bool get isOn => raw.flag('on');
  String? get clearedAt => raw.maybe('cleared_at');
}

/// A version of the phone app.
extension type const AppRelease(Json raw) {
  String get id => raw.text('id');
  String get system => raw.text('platform');
  String get version => raw.text('version');
  String? notes(String language) => raw.one('notes', (row) => row)?.maybe(language);
  bool get isRequired => raw.flag('is_required');
  bool get isStopped => raw.flag('is_stopped');
  String get createdAt => raw.text('created_at');
  String? get deletedAt => raw.maybe('deleted_at');
}

/// Messages the API writes itself, and every text the team rewrote.
extension type const Wording(Json raw) {
  Json get originals => raw.one('originals', (row) => row) ?? const {};
  Json edits(String scope) => raw.need('edits', (row) => row).one(scope, (row) => row) ?? const {};
}

/// One text of the platform: how it was written, and what the team made of it.
class Phrase {
  const Phrase({required this.scope, required this.key, required this.original, this.edit});

  /// Whether the screens say it or the API.
  final String scope;
  final String key;
  final Json original;
  final Json? edit;

  String now(String language) => edit?.maybe(language) ?? original.text(language);

  static final _place = RegExp(r'\{\w+\}|:[a-z_]+', caseSensitive: false);

  /// Names and numbers a text leaves room for: {name} on the screens, :name in messages.
  static Set<String> placesIn(Iterable<Object?> texts) => {for (final hole in _place.allMatches(texts.nonNulls.join(' '))) hole[0]!};

  /// Whether it changes with a number.
  bool get isCounted => scope == 'ui' && original.values.any((text) => '$text'.contains(' | '));

  static const _same = {'\u0622': '\u0627', '\u0623': '\u0627', '\u0625': '\u0627', '\u0649': '\u064A', '\u0629': '\u0647'};
  static final _marks = RegExp('[\u064B-\u0652]');
  static final _shapes = RegExp('[${_same.keys.join()}]');

  /// Arabic is typed with and without its marks, so a search treats the shapes of one letter as the same.
  static String plain(String text) => text.toLowerCase().replaceAll(_marks, '').replaceAllMapped(_shapes, (letter) => _same[letter[0]]!);

  bool says(String wanted) => [key, ...original.values, ...?edit?.values].any((text) => plain('${text ?? ''}').contains(wanted));
}
