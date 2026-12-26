import '../../../../core/presentation/ui.dart';
import '../../../billing/presentation/widgets/prices.dart';
import '../../application/account_api.dart';
import '../widgets/auth_frame.dart';

class LoginPage extends StatelessWidget {
  const LoginPage({super.key, this.next});

  /// The page that asked for an account.
  final String? next;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final kernel = context.kernel;
    return AuthFrame(
      title: t('auth.login_title'),
      sub: t('auth.login_sub'),
      children: [
        UiPanel(
          children: [
            UiForm(
              to: (_) => AuthApi.login,
              initial: const {'login': '', 'password': ''},
              required: const {'login', 'password'},
              quiet: true,
              send: t('nav.login'),
              sendIcon: 'log-in',
              onSaved: (envelope, _) async {
                await kernel.session.enter(envelope);
                welcome(kernel, next: next);
              },
              builder: (context, _) => [
                UiText(name: 'login', kind: TextKind.email, icon: 'user', label: t('auth.login'), autofill: const [AutofillHints.username]),
                UiText(name: 'password', last: true, kind: TextKind.password, icon: 'key-round', label: t('auth.password'), autofill: const [AutofillHints.password]),
              ],
            ),
          ],
        ),
        UiButton(
          t('nav.register'),
          icon: 'user-plus',
          tone: ButtonTone.soft,
          size: ButtonSize.lg,
          wide: true,
          to: '${Uri(path: '/register', queryParameters: next == null ? null : {'next': next})}',
        ),
        UiButton(t('auth.forgot'), tone: ButtonTone.ghost, wide: true, to: '/forgot'),
        const BestOffer(),
      ],
    );
  }
}
