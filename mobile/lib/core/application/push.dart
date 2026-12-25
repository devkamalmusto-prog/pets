import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import 'answers.dart';
import 'endpoint.dart';
import 'gateway.dart';
import 'ports.dart';

/// Notifications of this phone through Firebase. The platform's own settings say which project to use.
class Push extends ChangeNotifier {
  Push(this._service, this._gateway, this._answers, this._vault, {required this.onOpened, required this.onArrived});

  final PushService _service;
  final Gateway _gateway;
  final Answers _answers;
  final Vault _vault;

  /// The person tapped a notification that leads to this page.
  final void Function(String link) onOpened;

  /// One came while the app is open.
  final void Function() onArrived;

  static final _client = Endpoint.maybe('public/push', (row) => row);

  /// Remembers that the person said yes on this phone, so the next sign-in connects by itself.
  static const _wish = 'push';

  PushState state = PushState.wait;

  Future<void> look() async {
    final found = await _service.look();
    if (found != PushState.ready) return _now(found);
    if (await _vault.read(_wish) != null) return _now(PushState.on);
    final client = await _answers.fetch(_client).then<Json?>((answer) => answer.data, onError: (_) => null);
    _now(client == null ? PushState.off : PushState.ready);
  }

  /// Returns the API's words once this phone is known there.
  Future<String?> turnOn(String platform, {bool ask = true}) async {
    final client = (await _answers.fetch(_client)).data;
    if (client == null) return _now(PushState.off);
    final (now, token) = await _service.connect(client, ask: ask);
    if (token == null) return _now(now);
    final answer = await _register(token, platform);
    await _vault.write(_wish, '1');
    _listen(platform);
    _now(PushState.on);
    return answer.maybe('message');
  }

  Future<Json> _register(String token, String platform) => _gateway.send(Verb.put, 'me/device', {'token': token, 'platform': platform});

  Future<String?> turnOff() async {
    final answer = await _gateway.send(Verb.delete, 'me/device');
    await _vault.write(_wish, null);
    _now(PushState.ready);
    return answer.maybe('message');
  }

  /// Each sign-in is its own device for the API, so a phone that agreed before connects again.
  Future<void> keep(String platform) async {
    if (await _vault.read(_wish) == null) return;
    await turnOn(platform, ask: false);
  }

  bool _listening = false;

  void _listen(String platform) {
    if (_listening) return;
    _listening = true;
    _service.tokens.listen((token) => _register(token, platform).ignore());
    _service.opened.listen(onOpened);
    _service.arrived.listen((_) => onArrived());
  }

  Null _now(PushState now) {
    state = now;
    notifyListeners();
    return null;
  }
}
