import 'dart:async';
import 'dart:convert';
import 'dart:math';

import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import 'endpoint.dart';
import 'gateway.dart';
import 'platform.dart';
import 'ports.dart';
import 'session.dart';

typedef _News = ({String what, Json data});

/// What happens to this person right now, wherever in the app they are. While the line is down, pages that show changing
/// things ask again by themselves.
class Live {
  Live(this._session, this._platform, this._gateway, this._dial, this._api) {
    _session.addListener(follow);
    _platform.addListener(follow);
  }

  final Session _session;
  final Platform _platform;
  final Gateway _gateway;
  final Future<Wire> Function(Uri address) _dial;

  /// The API's own address. The line is there too, unless the platform names another place.
  final Uri _api;

  static const _longestWait = 30;

  /// A line this quiet may be dead, so it is asked.
  static const _quiet = Duration(seconds: 40);
  static const _patience = Duration(seconds: 10);

  final isOpen = ValueNotifier(false);
  final _news = StreamController<_News>.broadcast();

  String? _person;
  Uri? _address;
  Wire? _wire;
  Timer? _again;
  Timer? _beat;
  int _tries = 0;

  /// Grows with every new line, so words of an old one are not heard.
  int _turn = 0;

  Stream<Json> on(String what) => _news.stream.where((news) => news.what == what).map((news) => news.data);

  Uri? get _wanted {
    final place = _platform.setup.live;
    if (_session.me == null || place == null) return null;
    final secure = place.secure ?? _api.isScheme('https');
    return Uri(
      scheme: secure ? 'wss' : 'ws',
      host: place.host ?? _api.host,
      port: place.port ?? (place.host == null && _api.hasPort ? _api.port : null),
      path: '/app/${place.key}',
      queryParameters: const {'protocol': '7', 'client': 'pety', 'version': '1'},
    );
  }

  /// Opens the line for whoever is signed in, and closes it when they leave.
  void follow() {
    final (person, address) = (_session.me?.id, _wanted);
    if (person == _person && address == _address) return;
    _person = person;
    _address = address;
    // The open line belongs to whoever was here before.
    rest();
    wake();
  }

  /// The app is on screen again.
  void wake() {
    if (isOpen.value) return;
    _tries = 0;
    rest();
    if (_address != null) _open();
  }

  /// The app went away. Notifications reach the phone in another way then.
  void rest() {
    _turn++;
    _again?.cancel();
    _beat?.cancel();
    _wire?.close().ignore();
    _wire = null;
    isOpen.value = false;
  }

  Future<void> _open() async {
    final turn = ++_turn;
    try {
      final wire = await _dial(_address!);
      if (turn != _turn) {
        await wire.close();
        return;
      }
      _wire = wire;
      _listen(turn);
      wire.heard.listen((text) => turn == _turn ? _hear(text, turn) : null, onError: (_) => _lost(turn), onDone: () => _lost(turn), cancelOnError: true);
    } catch (_) {
      _lost(turn);
    }
  }

  void _lost(int turn) {
    if (turn != _turn) return;
    rest();
    _again = Timer(Duration(seconds: min(_longestWait, 1 << min(_tries++, 5))), _open);
  }

  void _listen(int turn) {
    _beat?.cancel();
    _beat = Timer(_quiet, () {
      _say('pusher:ping');
      _beat = Timer(_patience, () => _lost(turn));
    });
  }

  void _say(String what, [Json data = const {}]) => _wire?.say(jsonEncode({'event': what, 'data': data}));

  Future<void> _hear(String text, int turn) async {
    _listen(turn);
    final frame = jsonDecode(text) as Json;
    final inside = switch (frame['data']) {
      final String words => jsonDecode(words),
      final other => other,
    };
    final data = inside is Json ? inside : const <String, dynamic>{};
    switch (frame.text('event')) {
      case 'pusher:connection_established':
        await _join(data.text('socket_id'), turn);
      case 'pusher_internal:subscription_succeeded':
        _tries = 0;
        isOpen.value = true;
      case 'pusher:ping':
        _say('pusher:pong');
      case final what when !what.startsWith('pusher'):
        _news.add((what: what, data: data));
    }
  }

  /// The API says whether this person may hear their own news.
  Future<void> _join(String socket, int turn) async {
    final channel = 'private-person.$_person';
    try {
      final proof = await _gateway.send(Verb.post, 'live/auth', {'socket_id': socket, 'channel_name': channel});
      if (turn == _turn) _say('pusher:subscribe', {'auth': proof.text('auth'), 'channel': channel});
    } on Failure {
      _lost(turn);
    }
  }
}
