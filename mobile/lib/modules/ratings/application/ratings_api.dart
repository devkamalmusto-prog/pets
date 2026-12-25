import '../../../core/application/endpoint.dart';
import '../domain/rating.dart';

abstract final class RatingsApi {
  /// [kind] is vet, organization or host.
  static Endpoint<List<Rating>> of(String kind, String id) => Endpoint.many('public/ratings/$kind/$id', Rating.new);
  static Endpoint<Rating> reply(String id) => Endpoint.one('ratings/$id/reply', Rating.new);
}
