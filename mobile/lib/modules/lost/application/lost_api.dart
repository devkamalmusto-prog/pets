import '../../../core/application/endpoint.dart';
import '../domain/lost.dart';

abstract final class LostApi {
  static final all = Endpoint.many('public/lost-pets', LostAlert.new);
  static Endpoint<LostAlert> one(String id) => Endpoint.one('public/lost-pets/${segment(id)}', LostAlert.new);
  static Endpoint<void> sighting(String id) => Endpoint.none('public/lost-pets/${segment(id)}/sightings');
  static Endpoint<LostAlert?> mine(String pet) => Endpoint.maybe('owner/pets/$pet/lost-alert', LostAlert.new);
  static Endpoint<LostAlert> report(String pet) => Endpoint.one('owner/pets/$pet/lost-alert', LostAlert.new);
  static Endpoint<void> resolve(String id) => Endpoint.none('owner/lost-alerts/$id/resolve');
}
