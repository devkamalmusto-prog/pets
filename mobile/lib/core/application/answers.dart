import 'dart:convert';

import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import '../domain/setup.dart';
import 'endpoint.dart';
import 'gateway.dart';
import 'ports.dart';

/// Answers seen before. A screen opens with the last one at once, then a fresh one takes its place.
class Answers {
  Answers(this._gateway, this._shelf, this._locale, this._rule);

  final Gateway _gateway;
  final Shelf _shelf;
  final String Function() _locale;

  /// Whether the team lets answers stay on phones, and for how long.
  final KeptRule Function() _rule;

  static const _most = 150;
  static const _longest = 40;

  final _seen = <String, Json>{};
  final _running = <String, Future<Json>>{};

  /// Grows with every change the person makes, so open screens know their data is old.
  final version = ValueNotifier(0);

  static Json clean(Json query) => {
    for (final MapEntry(:key, :value) in query.entries)
      if (value != null && value != '' && value != false) key: value == true ? 1 : value,
  };

  String keyOf(Endpoint<Object?> to, [Json query = const {}]) => '${_locale()}|${to.path}|${query.isEmpty ? '' : jsonEncode(clean(query))}';

  static Answer<T> open<T>(Endpoint<T> to, Json envelope) => Answer(
    to.read(envelope['data']),
    message: envelope.maybe('message'),
    meta: envelope.one('meta', (meta) => meta) ?? const {},
  );

  Answer<T>? peek<T>(Endpoint<T> to, [Json query = const {}]) => switch (_seen[keyOf(to, query)]) { null => null, final Json seen => open(to, seen) };

  /// What an earlier visit left on the phone. Administration never leaves anything there.
  Future<Answer<T>?> recall<T>(Endpoint<T> to, [Json query = const {}]) async {
    final rule = _rule();
    if (!rule.on || to.path.startsWith('admin')) return null;
    final kept = await _shelf.read(keyOf(to, query));
    if (kept == null || kept.text('stamp') != rule.stamp) return null;
    final age = DateTime.now().difference(DateTime.fromMillisecondsSinceEpoch(kept.whole('at')));
    return age > rule.longest ? null : open(to, kept['answer'] as Json);
  }

  /// Asks the API. Two askers of the same thing share one request.
  Future<Answer<T>> fetch<T>(Endpoint<T> to, [Json query = const {}]) async {
    final key = keyOf(to, query);
    final request = _running[key] ??= _ask(key, to.path, clean(query));
    return open(to, await request);
  }

  Future<Json> _ask(String key, String path, Json query) async {
    try {
      final envelope = await _gateway.read(path, query);
      _seen.remove(key);
      _seen[key] = envelope;
      if (_seen.length > _most) _seen.remove(_seen.keys.first);
      if (!path.startsWith('admin') && envelope['data'] != null) _keep(key, envelope);
      return envelope;
    } finally {
      _running.remove(key)?.ignore();
    }
  }

  void _keep(String key, Json envelope) {
    final data = envelope['data'];
    final rule = _rule();
    // A long list is quicker to ask for than to read back.
    if (!rule.on || data is List && data.length >= _longest) return;
    _shelf.write(key, {'at': DateTime.now().millisecondsSinceEpoch, 'stamp': rule.stamp, 'answer': envelope}).ignore();
  }

  /// Starts a request before its screen opens, when a finger is already on the link.
  void warm(Endpoint<Object?> to, [Json query = const {}]) {
    if (peek(to, query) == null) fetch(to, query).ignore();
  }

  /// Everything shown may have changed.
  void age() => version.value++;

  Future<void> forget() async {
    _seen.clear();
    _running.clear();
    await _shelf.clear();
    age();
  }
}
