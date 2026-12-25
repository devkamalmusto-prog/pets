import '../../../core/application/endpoint.dart';
import '../../ratings/domain/rating.dart';
import '../domain/hosting.dart';

/// Pets spending some days at someone's home.
abstract final class HostingApi {
  static final hosts = Endpoint.many('public/hosts', Host.new);
  static Endpoint<Host> host(String slug) => Endpoint.one('public/hosts/${segment(slug)}', Host.new);
  static final calls = Endpoint.many('public/stay-calls', Stay.new);

  static final me = Endpoint.maybe('hosting/me', Host.new);
  static final stays = Endpoint.many('hosting/stays', Stay.new);
  static final ask = Endpoint.one('hosting/stays', Stay.new);
  static Endpoint<Stay> stay(String id) => Endpoint.one('hosting/stays/$id', Stay.new);
  static Endpoint<Stay> offer(String id) => Endpoint.one('hosting/stays/$id/offers', Stay.new);
  static Endpoint<Stay> answer(String id) => Endpoint.one('hosting/stays/$id/answer', Stay.new);
  static Endpoint<Stay> cancel(String id) => Endpoint.one('hosting/stays/$id/cancel', Stay.new);
  static Endpoint<Stay> giveBack(String id) => Endpoint.one('hosting/stays/$id/return', Stay.new);
  static Endpoint<Rating> rating(String id) => Endpoint.one('hosting/stays/$id/rating', Rating.new);
}
