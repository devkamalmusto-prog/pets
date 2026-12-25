import '../../../core/application/endpoint.dart';
import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../billing/domain/billing.dart';
import '../../lost/domain/lost.dart';
import '../../ratings/domain/rating.dart';
import '../../tags/domain/tag.dart';
import '../domain/admin.dart';

/// What the platform's team does. Each part asks the API for its own permission.
abstract final class AdminApi {
  static final overview = Endpoint.one('admin/overview', Overview.new);
  static Endpoint<List<Json>> waiting(String kind) => Endpoint.many('admin/reviews/$kind', (row) => row);
  static Endpoint<Json> waitingRow(String kind, String id) => Endpoint.one('admin/reviews/$kind/$id', (row) => row);
  static final payments = Endpoint.many('admin/payments', Payment.new);
  static Endpoint<Payment> payment(String id) => Endpoint.one('admin/payments/$id', Payment.new);
  static final rates = Endpoint.many('admin/rates', ExchangeRate.new);
  static final orders = Endpoint.many('admin/print-orders', PrintOrder.new);
  static Endpoint<PrintOrder> order(String id) => Endpoint.one('admin/print-orders/$id', PrintOrder.new);
  static final reports = Endpoint.many('admin/reports', Report.new);
  static Endpoint<void> report(String id) => Endpoint.none('admin/reports/$id');
  static final alerts = Endpoint.many('admin/alerts', LostAlert.new);
  static final audit = Endpoint.many('admin/audit', AuditEntry.new);
  static final users = Endpoint.many('admin/users', Account.new);
  static Endpoint<Account> user(String id) => Endpoint.one('admin/users/$id', Account.new);
  static Endpoint<Account> restoreUser(String id) => Endpoint.one('admin/users/$id/restore', Account.new);

  static final pets = Endpoint.many('admin/pets', ManagedPet.new);
  static Endpoint<void> pet(String id) => Endpoint.none('admin/pets/$id');
  static Endpoint<void> restorePet(String id) => Endpoint.none('admin/pets/$id/restore');
  static final ratings = Endpoint.many('admin/ratings', Rating.new);
  static Endpoint<void> rating(String id) => Endpoint.none('admin/ratings/$id');
  static Endpoint<void> restoreRating(String id) => Endpoint.none('admin/ratings/$id/restore');

  static final messaging = Endpoint.one('admin/messaging', Messaging.new);
  static Endpoint<Json> channel(String key) => Endpoint.one('admin/messaging/$key', (row) => row);
  static Endpoint<void> testChannel(String key) => Endpoint.none('admin/messaging/$key/test');
  static final kinds = Endpoint.many('admin/notification-kinds', NotificationKind.new);
  static final kind = Endpoint.none('admin/notification-kinds');
  static final broadcasts = Endpoint.many('admin/broadcasts', Broadcast.new);
  static final audience = Endpoint.one('admin/broadcasts/audience', Audience.new);

  static final lists = Endpoint.many('admin/reference', ReferenceList.new);
  static Endpoint<List<ReferenceRow>> rows(String list) => Endpoint.many('admin/reference/$list', ReferenceRow.new);
  static Endpoint<ReferenceRow> row(String list, [String? id]) => Endpoint.one('admin/reference/$list${id == null ? '' : '/$id'}', ReferenceRow.new);
  static Endpoint<ReferenceRow> restoreRow(String list, String id) => Endpoint.one('admin/reference/$list/$id/restore', ReferenceRow.new);
  static Endpoint<void> purgeRow(String list, String id) => Endpoint.none('admin/reference/$list/$id/purge');
}
