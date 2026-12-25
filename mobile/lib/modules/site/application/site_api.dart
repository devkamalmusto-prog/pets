import '../../../core/application/endpoint.dart';
import '../domain/site.dart';

abstract final class SiteApi {
  static final site = Endpoint.one('public/site', Site.new);
  static Endpoint<ContentPage> page(String slug) => Endpoint.one('public/pages/${segment(slug)}', ContentPage.new);
}
