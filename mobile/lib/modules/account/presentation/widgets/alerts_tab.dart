import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';

/// How notifications reach this person outside the app.
class AlertsTab extends StatefulWidget {
  const AlertsTab({super.key});

  @override
  State<AlertsTab> createState() => _AlertsTabState();
}

class _AlertsTabState extends State<AlertsTab> {
  @override
  void initState() {
    super.initState();
    context.kernel.push.look();
  }

  Future<void> _push({required bool on}) async {
    final (t, kernel) = (context.t, context.kernel);
    final question = on
        ? Question(t('push.on_ask'), body: t('push.on_body'), yes: t('push.on_yes'), icon: 'bell-ring')
        : Question(t('push.off_ask'), yes: t('push.off_yes'), icon: 'bell');
    await kernel.voice.ask(question, () async {
      try {
        kernel.voice.say(await (on ? kernel.push.turnOn(kernel.device.platform) : kernel.push.turnOff()));
      } catch (error) {
        kernel.explain(error);
      }
    });
  }

  Future<void> _prefer(String name, {required bool on, required String ask, required String icon}) async {
    final kernel = context.kernel;
    final answer = await kernel.act(
      Verb.patch,
      AccountApi.me,
      body: {
        'preferences': {name: on},
      },
      ask: Question(context.t(ask), yes: context.t('common.yes_save'), icon: icon),
    );
    if (answer != null) kernel.session.update(answer.data);
  }

  @override
  Widget build(BuildContext context) {
    final (t, kernel) = (context.t, context.kernel);
    final me = kernel.session.me!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        ListenableBuilder(
          listenable: kernel.push,
          builder: (context, _) {
            final state = kernel.push.state;
            return UiToggle(
              icon: 'bell-ring',
              label: t('push.device'),
              hint: t('push.${state.name}'),
              value: state == PushState.on,
              enabled: state == PushState.on || state == PushState.ready,
              onChanged: (on) => _push(on: on),
            );
          },
        ),
        UiToggle(
          icon: 'mail',
          label: t('push.mail'),
          hint: t(me.email == null ? 'push.mail_none' : 'push.mail_hint'),
          value: me.wantsMail,
          enabled: me.email != null,
          onChanged: (on) => _prefer('mail', on: on, ask: on ? 'push.mail_on_ask' : 'push.mail_off_ask', icon: 'mail'),
        ),
        UiToggle(
          icon: 'message-circle',
          label: t('account.messages'),
          hint: t('account.messages_hint'),
          value: me.takesMessages,
          onChanged: (on) => _prefer('messages', on: on, ask: on ? 'account.messages_on_ask' : 'account.messages_off_ask', icon: 'message-circle'),
        ),
      ],
    );
  }
}
