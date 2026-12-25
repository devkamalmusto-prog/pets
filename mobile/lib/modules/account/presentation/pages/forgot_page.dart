import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';
import '../../domain/notice.dart';
import '../widgets/auth_frame.dart';
import '../widgets/code_note.dart';

/// A new password in two steps: where the code goes, then the code with the new password.
class ForgotPage extends StatefulWidget {
  const ForgotPage({super.key});

  @override
  State<ForgotPage> createState() => _ForgotPageState();
}

class _ForgotPageState extends State<ForgotPage> {
  String _way = 'sms';
  ({String login, CodeReceipt? receipt})? _sent;

  bool get _byEmail => _way == 'email';

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final sent = _sent;
    return AuthFrame(
      picture: 'cat',
      title: t('auth.forgot_title'),
      sub: t('auth.forgot_sub'),
      children: [
        UiPanel(
          children: [
            UiSteps(
              steps: [(label: t('auth.step_login'), icon: 'user'), (label: t('auth.step_code'), icon: 'key-round')],
              at: sent == null ? 0 : 1,
            ),
            ...sent == null ? _where(context) : _change(context, sent.login, sent.receipt),
          ],
        ),
      ],
    );
  }

  List<Widget> _where(BuildContext context) {
    final t = context.t;
    return [
      UiChoice(
        label: t('auth.way'),
        columns: 2,
        value: _way,
        choices: [
          (value: 'sms', label: t('auth.by_sms'), icon: 'message-square-more', media: null),
          (value: 'email', label: t('auth.by_email'), icon: 'mail', media: null),
        ],
        onChanged: (way) => setState(() => _way = '${way ?? _way}'),
      ),
      UiForm(
        key: ValueKey(_way),
        to: (_) => AuthApi.forgot,
        initial: const {'login': ''},
        required: const {'login'},
        send: t('auth.send_code'),
        sendIcon: 'send',
        onSaved: (envelope, form) => setState(() => _sent = (login: '${form['login']}', receipt: CodeReceipt.of(envelope.need('meta', (row) => row)))),
        builder: (context, _) => [
          UiText(
            name: 'login',
            kind: _byEmail ? TextKind.email : TextKind.phone,
            icon: _byEmail ? 'at-sign' : 'phone',
            label: t(_byEmail ? 'auth.email' : 'auth.phone'),
            hint: _byEmail ? null : t('auth.login_hint'),
          ),
        ],
      ),
    ];
  }

  List<Widget> _change(BuildContext context, String login, CodeReceipt? receipt) {
    final t = context.t;
    return [
      CodeNote(receipt, to: login),
      UiForm(
        to: (_) => AuthApi.reset,
        initial: const {'code': '', 'password': ''},
        required: const {'code', 'password'},
        shape: (values) => {...values, 'login': login},
        ask: (_) => Question(t('auth.reset_ask'), body: t('auth.reset_body'), yes: t('common.yes_save'), icon: 'key-round'),
        send: t('common.save'),
        sendIcon: 'check',
        onSaved: (_, _) => context.leave('/login'),
        builder: (context, _) => [
          UiText(name: 'code', kind: TextKind.code, icon: 'shield-check', length: 6, label: t('auth.code'), autofill: const [AutofillHints.oneTimeCode]),
          UiText(
            name: 'password',
            kind: TextKind.password,
            icon: 'key-round',
            label: t('auth.new_password'),
            hint: t('auth.password_hint'),
            autofill: const [AutofillHints.newPassword],
          ),
        ],
      ),
      UiButton(t('auth.resend'), icon: 'refresh-cw', tone: ButtonTone.ghost, wide: true, onTap: () => setState(() => _sent = null)),
    ];
  }
}
