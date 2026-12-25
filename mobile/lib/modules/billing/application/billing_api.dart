import '../../../core/application/endpoint.dart';
import '../domain/billing.dart';

abstract final class BillingApi {
  static final plans = Endpoint.many('public/plans', Plan.new);
  static final mine = Endpoint.one('owner/subscription', MySubscription.new);
  static final subscribe = Endpoint.one('owner/subscriptions', Payment.new);
  static final payments = Endpoint.many('owner/payments', Payment.new);
  static Endpoint<Payment> cancel(String id) => Endpoint.one('owner/payments/$id/cancel', Payment.new);
}
