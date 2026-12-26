import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';
import '../../application/last_receipt.dart';
import '../../domain/notice.dart';
import '../widgets/auth_frame.dart';
import '../widgets/code_note.dart';

/// Proves that the email or the phone number belongs to this person.
class VerifyPage extends StatefulWidget {
  const VerifyPage({super.key, this.next});

  final String? next;

  @override
  State<VerifyPage> createState() => _VerifyPageState();
}

class _VerifyPageState extends State<VerifyPage> {
  CodeReceipt? _receipt = LastReceipt.take();

  Future<void> _again() async {
    final answer = await context.kernel.act(Verb.post, AuthApi.resend);
    if (answer != null && mounted) setState(() => _receipt = CodeReceipt.of(answer.meta));
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final kernel = context.kernel;
    final me = kernel.session.me;
    final login = me?.email ?? me?.phone ?? '';
    return AuthFrame(
      title: t('auth.verify_title'),
      sub: t('auth.verify_sub', {'login': Format.ltr(login)}),
      children: [
        UiPanel(
          children: [
            CodeNote(_receipt, to: login),
            UiForm(
              to: (_) => AuthApi.verify,
              initial: const {'code': ''},
              required: const {'code'},
              send: t('auth.confirm'),
              sendIcon: 'check',
              onSaved: (envelope, _) {
                kernel.session.update(AuthApi.verify.read(envelope['data']));
                welcome(kernel, next: widget.next);
              },
              builder: (context, _) => [
                UiText(name: 'code', last: true, kind: TextKind.code, icon: 'shield-check', length: 6, label: t('auth.code'), autofill: const [AutofillHints.oneTimeCode]),
              ],
            ),
          ],
        ),
        UiButton(t('auth.resend'), icon: 'send', tone: ButtonTone.soft, size: ButtonSize.lg, wide: true, onTap: _again),
        UiButton(t('auth.later'), tone: ButtonTone.ghost, wide: true, onTap: () => kernel.navigation.go('/app')),
      ],
    );
  }
}
