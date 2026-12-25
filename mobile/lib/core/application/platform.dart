import 'dart:convert';

import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import '../domain/setup.dart';
import '../domain/shared.dart';
import 'designed.dart';
import 'endpoint.dart';
import 'gateway.dart';
import 'ports.dart';

enum Gate { open, stopped, closed }

typedef Place = ({String key, String to, String icon});

/// How the team set the platform up. The last known setup opens the app at once, a fresh one follows.
class Platform extends ChangeNotifier {
  Platform(this._gateway, this._shelf, this._locale);

  final Gateway _gateway;
  final Shelf _shelf;
  final String Function() _locale;

  static const _path = 'public/setup';
  static final _read = Endpoint.one(_path, Setup.new);

  Setup setup = const Setup({});

  bool _stopped = false;
  bool _closed = false;
  String? _reason;
  String? _link;

  /// A stopped version opens for nobody. A closed platform still opens for the team.
  Gate get gate => _stopped
      ? Gate.stopped
      : _closed
      ? Gate.closed
      : Gate.open;

  /// Why, in the team's own words when they wrote some.
  String? get reason => _closed && !_stopped ? group('service').maybe('message') ?? _reason : setup.release?.notes ?? _reason;

  /// Where a version that works is found.
  String? get link => setup.release?.link ?? _link;

  String get _key => '${_locale()}|setup';

  Future<void> start() async {
    final kept = await _shelf.read(_key);
    if (kept != null) _use(Setup(kept));
    load().ignore();
  }

  Future<void> load() async {
    final envelope = await _gateway.read(_path, const {});
    final fresh = _read.read(envelope['data']);
    _use(fresh);
    await _shelf.write(_key, fresh.raw);
  }

  void _use(Setup now) {
    if (gate == Gate.open && jsonEncode(now) == jsonEncode(setup)) return;
    setup = now;
    _stopped = now.release?.isStopped ?? false;
    _closed = group('service').flag('closed');
    notifyListeners();
  }

  /// The API refuses this version, or everyone.
  void refuse(Failure failure) {
    final (stopped, closed) = (failure.code == 'update_required', failure.code == 'closed');
    if (!stopped && !closed || stopped && _stopped || closed && _closed) return;
    _stopped = _stopped || stopped;
    _closed = _closed || closed;
    _reason = failure.message;
    _link = failure.meta.maybe('link');
    notifyListeners();
  }

  Json? _trying;

  /// Shows colours and sizes that are not saved yet, to the one who is choosing them.
  void preview(Json? look) {
    if (_trying == look) return;
    _trying = look;
    notifyListeners();
  }

  Json group(String name) => name == 'look' && _trying != null ? _trying! : setup.group(name, designed);

  Banner get banner => Banner(group('banner'));
  MapView get map => MapView(group('map'));
  String get name => group('brand').text('name');

  /// A picture the team uploaded in place of the drawn one.
  Media? picture(String name) => group('brand').one(name, Media.new);

  /// The chosen places of a menu. A name this version does not know is left out.
  static List<Place> _chosen(Map<String, (String, String)> places, List<String> keys) => [
    for (final key in keys)
      if (places[key] case (final to, final icon)) (key: key, to: to, icon: icon),
  ];

  List<Place> menu(String name) => _chosen(menuLinks[name]!, group('menus').words(name));
  List<Place> get doors => _chosen(doorLinks, group('home').words('doors'));
  List<String> get sections => group('home').words('sections');
}
