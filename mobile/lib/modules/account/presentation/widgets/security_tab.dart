import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';

/// How the person signs in, whom they block, and the way out of every device.
class SecurityTab extends StatefulWidget {
  const SecurityTab({super.key});

  @override
  State<SecurityTab> createState() => _SecurityTabState();
}

class _SecurityTabState extends State<SecurityTab> {
  /// A changed password leaves an empty form behind.
  int _form = 0;

  Future<void> _remove(String kind) async {
    final (t, kernel) = (context.t, context.kernel);
    final answer = await kernel.act(
      Verb.delete,
      AccountApi.removeContact(kind),
      ask: Question(t('account.remove_$kind'), body: t('account.remove_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
    );
    if (answer != null) kernel.session.update(answer.data);
  }

  Future<void> _everywhere() async {
    final (t, kernel) = (context.t, context.kernel);
    final done = await kernel.act(
      Verb.post,
      AccountApi.everywhere,
      ask: Question(t('account.everywhere_ask'), body: t('account.everywhere_body'), yes: t('nav.logout_yes'), icon: 'log-out', tone: Tone.red),
    );
    if (done == null) return;
    await kernel.session.expire();
    kernel.navigation.go('/login');
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final me = context.kernel.session.me!;
    final logins = [(kind: 'email', icon: 'at-sign', value: me.email), (kind: 'phone', icon: 'phone', value: me.phone)];
    final both = logins.every((login) => login.value != null);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 18,
      children: [
        lines(
          logins,
          (login) => UiRow(
            icon: login.icon,
            title: login.value == null ? t('account.not_added') : Format.ltr(login.value!),
            sub: t('account.${login.kind}'),
            actions: [
              UiButton(
                t(login.value == null ? 'common.add' : 'common.edit'),
                icon: login.value == null ? 'plus' : 'pencil',
                tone: ButtonTone.soft,
                size: ButtonSize.sm,
                to: '/app/profile/contact?kind=${login.kind}',
              ),
              if (both) UiButton.icon('trash-2', label: t('common.delete'), size: ButtonSize.sm, onTap: () => _remove(login.kind)),
            ],
          ),
        ),
        const _Blocks(),
        UiForm(
          key: ValueKey(_form),
          to: (_) => AccountApi.password,
          verb: Verb.patch,
          initial: const {'current_password': '', 'password': ''},
          required: const {'current_password', 'password'},
          ask: (_) => Question(t('account.password_ask'), body: t('account.password_body'), yes: t('common.yes_save'), icon: 'key-round'),
          send: t('common.save'),
          sendIcon: 'check',
          onSaved: (_, _) => setState(() => _form++),
          builder: (context, _) => [
            UiText(name: 'current_password', kind: TextKind.password, icon: 'lock', autofill: const [AutofillHints.password], label: t('account.current_password')),
            UiText(
              name: 'password',
              last: true,
              kind: TextKind.password,
              icon: 'key-round',
              autofill: const [AutofillHints.newPassword],
              label: t('account.new_password'),
              hint: t('account.password_hint'),
            ),
          ],
        ),
        UiNotice(
          icon: 'log-out',
          title: t('account.everywhere'),
          body: t('account.everywhere_body'),
          tone: Tone.red,
          child: UiButton(t('account.everywhere'), icon: 'log-out', tone: ButtonTone.line, onTap: _everywhere),
        ),
      ],
    );
  }
}

/// People this person does not want to hear from.
class _Blocks extends StatelessWidget {
  const _Blocks();

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Load(
      AccountApi.blocks,
      extra: true,
      builder: (context, people, _) => people.isEmpty
          ? const SizedBox.shrink()
          : Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: [
                UiHeading(t('account.blocks'), icon: 'ban'),
                lines(
                  people,
                  (one) => UiRow(
                    title: one.name,
                    lead: UiAvatar(media: one.avatar, name: one.name, size: 50),
                    actions: [
                      UiButton(
                        t('account.unblock'),
                        icon: 'user-check',
                        tone: ButtonTone.soft,
                        size: ButtonSize.sm,
                        onTap: () => context.kernel.act(
                          Verb.delete,
                          AccountApi.block(one.id),
                          ask: Question(t('account.unblock_ask', {'name': one.name}), yes: t('account.unblock'), icon: 'user-check'),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
    );
  }
}
