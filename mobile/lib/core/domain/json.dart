/// What the API sends. Entities are thin typed views over it, so nothing is copied or converted twice.
typedef Json = Map<String, dynamic>;

extension Reading on Json {
  String text(String key) => switch (this[key]) {
    null => '',
    final String word => word,
    final other => '$other',
  };

  String? maybe(String key) => switch (this[key]) {
    null || '' => null,
    final other => '$other',
  };

  int whole(String key) => number(key)?.toInt() ?? 0;

  double? number(String key) => switch (this[key]) {
    final num value => value.toDouble(),
    final String word => double.tryParse(word),
    _ => null,
  };

  bool flag(String key) => this[key] == true;

  /// PHP writes an empty object as an empty list, so anything that is not an object counts as missing.
  T? one<T>(String key, T Function(Json) as) => switch (this[key]) {
    final Json row => as(row),
    _ => null,
  };

  T need<T>(String key, T Function(Json) as) => one(key, as) ?? as(const {});

  List<T> many<T>(String key, T Function(Json) as) => [for (final row in this[key] is List ? this[key] as List : const []) as(row as Json)];

  List<String> words(String key) => [for (final word in this[key] is List ? this[key] as List : const []) '$word'];
}
