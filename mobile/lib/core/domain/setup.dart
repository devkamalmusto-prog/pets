import 'json.dart';
import 'shared.dart';

/// Whether copies of answers may stay on the phone, for how long, and since when they count.
extension type const KeptRule(Json raw) {
  bool get on => raw['on'] != false;
  Duration get longest => Duration(seconds: raw.number('seconds')?.toInt() ?? 604800);
  String get stamp => raw.text('stamp');
}

/// What the team decided about the version on this phone.
extension type const ReleaseNote(Json raw) {
  bool get isStopped => raw.text('state') == 'stopped';
  bool get hasNewer => raw.text('state') == 'update';
  String get latest => raw.text('latest');
  String? get notes => raw.maybe('notes');
  String? get link => raw.maybe('link');
}

/// Where news arrives the moment it happens. An empty part means the place the app already talks to.
extension type const LivePlace(Json raw) {
  String get key => raw.text('key');
  String? get host => raw.maybe('host');
  int? get port => raw.number('port')?.toInt();
  bool? get secure => raw['secure'] is bool ? raw.flag('secure') : null;
}

/// Everything the team changed from the admin area: colours, pictures, menus, sections, texts and the rules of the app.
extension type const Setup(Json raw) {
  String get version => raw.text('version');
  Json get words => raw.need('words', (words) => words);
  KeptRule get kept => raw.need('caches', (all) => all).need('app', KeptRule.new);
  LivePlace? get live => raw.one('live', LivePlace.new);
  ReleaseNote? get release => raw.one('app', ReleaseNote.new);

  /// One group of settings. The API sends only what differs from the [designed] values.
  Json group(String name, Json designed) => {...designed.need(name, (group) => group), ...raw.need('settings', (all) => all).need(name, (group) => group)};
}

extension type const Banner(Json raw) {
  String? get text => raw.flag('on') ? raw.maybe('text') : null;
  String? get link => raw.maybe('link');
}

extension type const MapView(Json raw) {
  String get tiles => raw.text('tiles');
  GeoPoint get center => raw.need('center', GeoPoint.new);
  double get zoom => raw.number('zoom') ?? 6;
}
