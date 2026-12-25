import '../../../core/application/endpoint.dart';
import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../directory/domain/directory.dart';
import '../domain/notice.dart';

abstract final class AuthApi {
  static final login = Endpoint.one('auth/login', (row) => row);
  static final register = Endpoint.one('auth/register', (row) => row);
  static final verify = Endpoint.one('auth/verify', Account.new);
  static final resend = Endpoint.none('auth/verify/resend');
  static final forgot = Endpoint.none('auth/forgot');
  static final reset = Endpoint.none('auth/reset');
}

/// The person's own account, whatever their role.
abstract final class AccountApi {
  static final me = Endpoint.one<Account>('me', Account.new);
  static final password = Endpoint.none('me/password');
  static final everywhere = Endpoint.none('auth/logout-everywhere');
  static final contact = Endpoint.none('me/contact');
  static final confirmContact = Endpoint.one('me/contact/confirm', Account.new);
  static Endpoint<Account> removeContact(String kind) => Endpoint.one('me/contact/$kind', Account.new);
  static final notices = Endpoint.many('me/notifications', Notice.new);
  static final read = Endpoint.one<Json>('me/notifications/read', (row) => row);
  static final blocks = Endpoint.many('me/blocks', Person.new);
  static Endpoint<void> block(String person) => Endpoint.none('me/blocks/$person');
  static final vet = Endpoint.maybe('me/vet-profile', Vet.new);
}
