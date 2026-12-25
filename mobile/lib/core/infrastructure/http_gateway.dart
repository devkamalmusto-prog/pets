import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';

import '../application/endpoint.dart';
import '../application/gateway.dart';
import '../domain/json.dart';

/// Talks to the platform's REST API over one kept connection.
class HttpGateway implements Gateway {
  HttpGateway({required this.base, required this.locale, required this.token, required this.app, required this.onRefused, http.Client? client}) : _client = client ?? http.Client();

  final String base;
  final String Function() locale;
  final String? Function() token;
  /// The version of this app, such as android/1.0.0.
  final String app;

  /// Hears about every refusal: a token that is no longer good, a version that was stopped, a platform that is closed.
  final void Function(Failure) onRefused;
  final http.Client _client;

  static const _patience = Duration(seconds: 20);
  static const _uploadPatience = Duration(seconds: 90);

  /// Larger answers are read on another thread, so scrolling never waits for them.
  static const _heavy = 80000;

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Accept-Language': locale(),
    'X-App': app,
    if (token() case final String token) 'Authorization': 'Bearer $token',
  };

  Uri _address(String path, [Json query = const {}]) =>
      Uri.parse('$base/$path').replace(queryParameters: query.isEmpty ? null : {for (final MapEntry(:key, :value) in query.entries) key: '$value'});

  @override
  Future<Json> read(String path, Json query) => _answer(() => _client.get(_address(path, query), headers: _headers));

  @override
  Future<Json> send(Verb verb, String path, [Object? body]) => _answer(() => _write(verb, path, body));

  @override
  Future<void> check(Verb verb, String path, Object? body, String field) =>
      _answer(() => _write(verb, path, body, {'Precognition': 'true', 'Precognition-Validate-Only': field}));

  Future<http.Response> _write(Verb verb, String path, Object? body, [Map<String, String> more = const {}]) async {
    final request = http.Request(verb.name.toUpperCase(), _address(path))..headers.addAll({..._headers, ...more});
    if (body != null) {
      request.headers['Content-Type'] = 'application/json';
      request.bodyBytes = utf8.encode(jsonEncode(body));
    }
    return http.Response.fromStream(await _client.send(request));
  }

  @override
  Future<Json> upload(String path, String collection, FileToSend file) => _answer(() async {
    final request = http.MultipartRequest('POST', _address(path))
      ..headers.addAll(_headers)
      ..fields['collection'] = collection
      ..files.add(http.MultipartFile.fromBytes('file', file.bytes, filename: file.name, contentType: MediaType.parse(file.mime)));
    return http.Response.fromStream(await _client.send(request));
  }, _uploadPatience);

  Future<Json> _answer(Future<http.Response> Function() ask, [Duration patience = _patience]) async {
    final http.Response response;
    try {
      response = await ask().timeout(patience);
    } catch (_) {
      throw Failure.offline;
    }
    final envelope = await _read(response.bodyBytes);
    if (response.statusCode < 400) return envelope;
    final failure = Failure(
      response.statusCode,
      message: envelope.text('message'),
      meta: envelope.one('meta', (meta) => meta) ?? const {},
      errors: envelope.one('errors', (errors) => errors) ?? const {},
    );
    onRefused(failure);
    throw failure;
  }

  static Future<Json> _read(Uint8List bytes) async {
    if (bytes.isEmpty) return const {};
    try {
      final data = bytes.length < _heavy ? _decode(bytes) : await compute(_decode, bytes);
      return data is Json ? data : const {};
    } on FormatException {
      return const {};
    }
  }

  static final _json = utf8.decoder.fuse(json.decoder);

  static Object? _decode(Uint8List bytes) => _json.convert(bytes);
}
