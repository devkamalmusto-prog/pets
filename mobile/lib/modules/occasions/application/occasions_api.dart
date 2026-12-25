import '../../../core/application/endpoint.dart';
import '../domain/occasion.dart';

abstract final class OccasionsApi {
  static final open = Endpoint.many('public/occasions', Occasion.new);
  static Endpoint<Occasion> bySlug(String slug) => Endpoint.one('public/occasions/${segment(slug)}', Occasion.new);
  static final mine = Endpoint.many('owner/occasions', Occasion.new);
  static final plan = Endpoint.one('owner/occasions', Occasion.new);
  static Endpoint<Occasion> one(String id) => Endpoint.one('owner/occasions/$id', Occasion.new);
  static Endpoint<Occasion> cancel(String id) => Endpoint.one('owner/occasions/$id/cancel', Occasion.new);
  static Endpoint<void> invite(String id) => Endpoint.none('owner/occasions/$id/guests');
  static Endpoint<void> join(String id) => Endpoint.none('owner/occasions/$id/join');
  static Endpoint<void> answerGuest(String id) => Endpoint.none('owner/occasion-guests/$id/respond');
  static Endpoint<void> leave(String id) => Endpoint.none('owner/occasion-guests/$id');
}
