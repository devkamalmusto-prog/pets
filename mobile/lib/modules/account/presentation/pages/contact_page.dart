import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';
import '../../domain/notice.dart';
import '../widgets/code_note.dart';

/// A new email or phone number: the password first, then the code that reaches the new one.
class ContactPage extends StatefulWidget {
  const ContactPage({super.key, required this.phone});

  final bool phone;

  @override
  State<ContactPage> createState() => _ContactPageState();
}

class _ContactPageState extends State<ContactPage> {
  static const _back = '/app/profile?tab=security';

  /// Where the code went. Null until it is sent.
  ({String login, CodeReceipt? receipt})? _sent;

  @override
  Widget build(BuildContext context) {
    final (t, kernel) = (context.t, context.kernel);
    final me = kernel.session.me!;
    final (kind, icon) = widget.phone ? ('phone', 'phone') : ('email', 'at-sign');
    final now = widget.phone ? me.phone : me.email;
    final sent = _sent;
    return UiSheet(
      title: t(now == null ? 'account.add_$kind' : 'account.change_$kind'),
      sub: now == null ? null : t('account.contact_now', {'now': Format.ltr(now)}),
      icon: icon,
      back: _back,
      children: [
        UiSteps(steps: [(label: t('account.new_$kind'), icon: icon), (label: t('account.step_code'), icon: 'shield-check')], at: sent == null ? 0 : 1),
        if (sent == null)
          UiForm(
            key: const ValueKey('ask'),
            to: (_) => AccountApi.contact,
            initial: const {'login': '', 'password': ''},
            required: const {'login', 'password'},
            ask: (form) =>
                Question(t('account.contact_ask'), body: t('account.contact_body', {'to': Format.ltr(form.text('login')!)}), yes: t('account.contact_yes'), icon: 'send'),
            send: t('account.contact_send'),
            sendIcon: 'send',
            onSaved: (envelope, form) => setState(() => _sent = (login: form.text('login')!, receipt: CodeReceipt.of(envelope.need('meta', (row) => row)))),
            builder: (context, _) => [
              UiText(name: 'login', kind: widget.phone ? TextKind.phone : TextKind.email, icon: icon, label: t('account.new_$kind')),
              UiText(
                name: 'password',
                last: true,
                kind: TextKind.password,
                icon: 'lock',
                autofill: const [AutofillHints.password],
                label: t('account.current_password'),
                hint: t('account.contact_password_hint'),
              ),
            ],
          )
        else ...[
          CodeNote(sent.receipt, to: sent.login),
          UiForm(
            key: const ValueKey('confirm'),
            to: (_) => AccountApi.confirmContact,
            initial: const {'code': ''},
            required: const {'code'},
            send: t('account.contact_save'),
            sendIcon: 'check',
            onSaved: (envelope, _) {
              kernel.session.update(AccountApi.confirmContact.read(envelope['data']));
              kernel.navigation.leave(_back);
            },
            builder: (context, _) => [
              UiText(name: 'code', last: true, kind: TextKind.code, icon: 'shield-check', length: 6, label: t('account.code'), autofill: const [AutofillHints.oneTimeCode]),
            ],
          ),
          UiButton(t('common.back'), tone: ButtonTone.line, wide: true, onTap: () => setState(() => _sent = null)),
        ],
      ],
    );
  }
}
