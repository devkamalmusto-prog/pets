import '../domain/json.dart';

enum Verb { post, put, patch, delete }

/// One address of the API together with the way its answer is read.
class Endpoint<T> {
  const Endpoint(this.path, this.read);

  final String path;
  final T Function(Object? data) read;

  static Endpoint<T> one<T>(String path, T Function(Json) as) => Endpoint(path, (data) => as(data is Json ? data : const {}));

  static Endpoint<T?> maybe<T>(String path, T Function(Json) as) => Endpoint(path, (data) => data is! Json ? null : as(data));

  static Endpoint<List<T>> many<T>(String path, T Function(Json) as) =>
      Endpoint(path, (data) => [for (final row in data is List ? data : const []) as(row as Json)]);

  static Endpoint<void> none(String path) => Endpoint(path, (_) {});
}

/// Words people type, such as a slug, made safe for an address.
String segment(String word) => Uri.encodeComponent(word);
