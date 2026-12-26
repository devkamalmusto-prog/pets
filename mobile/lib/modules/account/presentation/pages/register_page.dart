import '../../../../core/presentation/ui.dart';
import '../../../billing/presentation/widgets/prices.dart';
import '../../application/account_api.dart';
import '../../application/last_receipt.dart';
import '../widgets/auth_frame.dart';

class RegisterPage extends StatelessWidget {
  const RegisterPage({super.key, this.next});

  final String? next;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final kernel = context.kernel;
    return AuthFrame(
      picture: 'cat',
      title: t('auth.register_title'),
      sub: t('auth.register_sub'),
      children: [
        UiPanel(
          children: [
            UiForm(
              to: (_) => AuthApi.register,
              initial: const {'name': '', 'login': '', 'password': ''},
              required: const {'name', 'login', 'password'},
              ask: (_) => Question(t('auth.register_ask'), body: t('auth.register_body'), yes: t('auth.register_yes'), icon: 'user-plus'),
              send: t('nav.register'),
              sendIcon: 'user-plus',
              onSaved: (envelope, _) async {
                await kernel.session.enter(envelope);
                LastReceipt.keep(envelope.need('meta', (row) => row));
                kernel.navigation.go('${Uri(path: '/verify', queryParameters: next == null ? null : {'next': next})}');
              },
              builder: (context, _) => [
                UiText(name: 'name', icon: 'user', length: 80, label: t('auth.name'), autofill: const [AutofillHints.name]),
                UiText(name: 'login', kind: TextKind.email, icon: 'mail', label: t('auth.login'), hint: t('auth.login_hint'), autofill: const [AutofillHints.newUsername]),
                UiText(
                  name: 'password',
                  last: true,
                  kind: TextKind.password,
                  icon: 'key-round',
                  label: t('auth.password'),
                  hint: t('auth.password_hint'),
                  autofill: const [AutofillHints.newPassword],
                ),
              ],
            ),
          ],
        ),
        UiButton(t('auth.have_account'), tone: ButtonTone.ghost, wide: true, to: '/login'),
        const BestOffer(),
      ],
    );
  }
}
