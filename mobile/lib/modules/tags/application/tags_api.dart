import '../../../core/application/endpoint.dart';
import '../domain/tag.dart';

abstract final class TagsApi {
  static String _at(String pet) => 'owner/pets/$pet/designs';

  static Endpoint<List<QrDesign>> designs(String pet) => Endpoint.many(_at(pet), QrDesign.new);
  static Endpoint<QrDesign> add(String pet) => Endpoint.one(_at(pet), QrDesign.new);
  static Endpoint<QrDesign> design(String pet, String id) => Endpoint.one('${_at(pet)}/$id', QrDesign.new);
  static Endpoint<QrDesign> main(String pet, String id) => Endpoint.one('${_at(pet)}/$id/main', QrDesign.new);
  static final products = Endpoint.many('public/print-products', PrintProduct.new);
  static final orders = Endpoint.many('owner/print-orders', PrintOrder.new);
  static final order = Endpoint.one('owner/print-orders', PrintOrder.new);
}
