import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';

/// The average of all ratings. Missing until the first one arrives.
extension type const Stars(Json raw) {
  double get stars => raw.number('stars') ?? 0;
  int get count => raw.whole('count');
}

/// What a person said about a doctor, a place or a host they dealt with.
extension type const Rating(Json raw) {
  String get id => raw.text('id');
  int get stars => raw.whole('stars');
  String? get words => raw.maybe('words');
  String? get reply => raw.maybe('reply');
  Person get author => raw.need('author', Person.new);
  String get kind => raw.need('subject', (one) => one).text('type');
  String get createdAt => raw.text('created_at');
  String? get deletedAt => raw.maybe('deleted_at');
}
