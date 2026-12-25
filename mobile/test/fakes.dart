import 'dart:async';
import 'dart:convert';

import 'package:pety/core/application/endpoint.dart';
import 'package:pety/core/application/gateway.dart';
import 'package:pety/core/application/ports.dart';
import 'package:pety/core/domain/json.dart';

/// The API as a test wants it. Everything it was asked is written down.
class FakeGateway implements Gateway {
  final reads = <String>[];
  final sent = <(Verb, String, Object?)>[];
  final checked = <(String, Json)>[];

  Json Function(String path, Json query) answer = (_, _) => {'data': null};
  Json Function(String path, Object? body) reply = (_, _) => {'data': null};
  Failure? Function(String field, Json body) judge = (_, _) => null;

  /// While this is set, answers wait for it.
  Completer<void>? gate;

  @override
  Future<Json> read(String path, Json query) async {
    reads.add(path);
    await gate?.future;
    return answer(path, query);
  }

  @override
  Future<Json> send(Verb verb, String path, [Object? body]) async {
    sent.add((verb, path, body));
    return reply(path, body);
  }

  @override
  Future<void> check(Verb verb, String path, Object? body, String field) async {
    checked.add((field, body as Json));
    if (judge(field, body) case final failure?) throw failure;
  }

  @override
  Future<Json> upload(String path, String collection, FileToSend file) async => reply(path, null);
}

class FakeShelf implements Shelf {
  final kept = <String, Json>{};

  @override
  Future<Json?> read(String key) async => kept[key];

  @override
  Future<void> write(String key, Json value) async => kept[key] = jsonDecode(jsonEncode(value)) as Json;

  @override
  Future<void> clear() async => kept.clear();
}

class FakeVault implements Vault {
  final kept = <String, String>{};

  @override
  Future<String?> read(String key) async => kept[key];

  @override
  Future<void> write(String key, String? value) async => value == null ? kept.remove(key) : kept[key] = value;
}

class FakeWire implements Wire {
  final _line = StreamController<String>();
  final said = <Json>[];
  bool closed = false;

  @override
  Stream<String> get heard => _line.stream;

  @override
  void say(String text) => said.add(jsonDecode(text) as Json);

  /// The server speaks.
  void hear(String event, [Json data = const {}]) => _line.add(jsonEncode({'event': event, 'data': jsonEncode(data)}));

  void drop() => _line.close();

  @override
  Future<void> close() async => closed = true;
}
