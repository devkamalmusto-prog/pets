import 'dart:typed_data';

import '../domain/json.dart';
import 'endpoint.dart';

/// The one shape every answer of the API has.
class Answer<T> {
  const Answer(this.data, {this.message, this.meta = const {}});

  final T data;
  final String? message;
  final Json meta;
}

/// Every request that failed ends here, whatever went wrong.
class Failure implements Exception {
  const Failure(this.status, {this.message = '', this.meta = const {}, this.errors = const {}});

  final int status;
  final String message;
  final Json meta;
  final Json errors;

  static const offline = Failure(0);

  String get code => meta.maybe('code') ?? (status == 0 ? 'offline' : 'http_$status');

  bool get isRefused => status == 422;

  /// The first message for a field, or for anything inside it.
  String? of(String field) {
    for (final MapEntry(:key, :value) in errors.entries) {
      if ((key == field || key.startsWith('$field.')) && value is List && value.isNotEmpty) return '${value.first}';
    }
    return null;
  }

  String? get first => errors.isEmpty ? null : of(errors.keys.first);

  @override
  String toString() => 'Failure($status, $code)';
}

/// A file on its way to the API.
class FileToSend {
  const FileToSend({required this.name, required this.bytes, required this.mime});

  final String name;
  final Uint8List bytes;
  final String mime;
}

/// The door to the API. The rest of the app does not know what is behind it.
abstract interface class Gateway {
  /// The raw envelope, so an answer can be kept and read again later.
  Future<Json> read(String path, Json query);

  Future<Json> send(Verb verb, String path, [Object? body]);

  /// Asks about one field only. Nothing is saved.
  Future<void> check(Verb verb, String path, Object? body, String field);

  Future<Json> upload(String path, String collection, FileToSend file);
}
