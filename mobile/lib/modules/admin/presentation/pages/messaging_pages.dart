import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import '../widgets/channel.dart';
import '../widgets/described_fields.dart';
import '../widgets/notice_kinds.dart';

/// Messages and notifications: what was sent, what goes out by itself, and the services behind them.
class MessagingPage extends StatelessWidget {
  const MessagingPage({super.key, this.tab});

  final String? tab;

  static const _channels = {'push': 'bell-ring', 'mail': 'mail', 'sms': 'message-square-more'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('nav.messaging'),
          icon: 'bell',
          actions: [UiButton(t('messaging.new'), icon: 'megaphone', to: '/admin/messaging/new')],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            (key: 'sent', label: t('messaging.tab.sent'), icon: 'megaphone', count: 0, children: (_) => const [_Broadcasts()]),
            (key: 'kinds', label: t('messaging.tab.kinds'), icon: 'bell', count: 0, children: (_) => const [NoticeKinds()]),
            for (final MapEntry(:key, value: icon) in _channels.entries)
              (key: key, label: t('messaging.tab.$key'), icon: icon, count: 0, children: (_) => [Load(AdminApi.messaging, builder: (_, now, _) => Channel(key, now))]),
          ],
        ),
      ],
    );
  }
}

/// Messages the team wrote to many people.
class _Broadcasts extends StatelessWidget {
  const _Broadcasts();

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Listing(
      AdminApi.broadcasts,
      query: const {'per_page': 12},
      icon: 'megaphone',
      empty: t('messaging.no_broadcasts'),
      body: t('messaging.no_broadcasts_body'),
      builder: (context, rows) => lines(
        rows,
        (row) => UiRow(
          icon: 'megaphone',
          title: row.text.maybe(t.locale) ?? row.text.text('ar'),
          sub: show.dots([row.role ?? t('messaging.everyone'), row.governorate, row.author]),
          when: show.ago(row.createdAt),
          to: row.link,
          state: UiWrap([
            UiTag(
              t(row.finished ? 'messaging.reached' : 'messaging.reaching', {'n': show.number(row.people)}),
              icon: row.finished ? 'check' : 'clock',
              tone: row.finished ? TagTone.mint : TagTone.amber,
            ),
            if (row.push) UiTag(show.number(row.pushed), icon: 'bell-ring'),
            if (row.mail) UiTag(t('messaging.way.mail'), icon: 'mail'),
          ]),
        ),
      ),
    );
  }
}

/// One message to everyone, or to the people of a role or a governorate.
class BroadcastPage extends StatefulWidget {
  const BroadcastPage({super.key});

  @override
  State<BroadcastPage> createState() => _BroadcastPageState();
}

class _BroadcastPageState extends State<BroadcastPage> {
  /// How many the message will reach, once the API has counted them.
  int _people = 0;

  Widget _audience(BuildContext context, Audience now) {
    final t = context.t;
    _people = now.people;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiSelect(name: 'role_id', icon: 'users', label: t('messaging.role'), placeholder: t('messaging.everyone'), options: now.roles),
        UiSelect(name: 'governorate_id', icon: 'map-pin', label: t('messaging.place'), placeholder: t('messaging.everywhere'), list: 'governorates'),
        UiNotice(icon: 'users', title: t('messaging.will_reach', {'n': context.show.number(now.people)}, now.people)),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiSheet(
      title: t('messaging.new'),
      sub: t('messaging.new_sub'),
      icon: 'megaphone',
      back: '/admin/messaging',
      children: [
        UiForm(
          to: (_) => AdminApi.broadcasts,
          initial: const {'text': <String, dynamic>{}, 'link': '', 'role_id': null, 'governorate_id': null, 'push': true, 'mail': false},
          required: const {'text'},
          watch: const {'role_id', 'governorate_id'},
          accepts: (form) => _people > 0 && (form['text']! as Json).maybe('ar') != null,
          ask: (form) =>
              Question(t('messaging.send_ask', {'n': context.show.number(_people)}), body: (form['text']! as Json).maybe('ar'), yes: t('messaging.send_yes'), icon: 'megaphone'),
          send: t('messaging.send'),
          sendIcon: 'send',
          onSaved: (_, _) => context.leave('/admin/messaging'),
          builder: (context, form) => [
            FieldBinding(
              name: 'text',
              builder: (context, link) => SpokenInputs(
                link.value! as Json,
                label: t('messaging.text'),
                length: 300,
                hint: link.status.state == FieldState.bad ? link.status.message : null,
                onChanged: link.change,
              ),
            ),
            Load(
              AdminApi.audience,
              query: {'role_id': ?form.text('role_id'), 'governorate_id': ?form.text('governorate_id')},
              builder: (context, now, _) => _audience(context, now),
            ),
            UiText(name: 'link', icon: 'link', kind: TextKind.link, label: t('messaging.link'), hint: t('messaging.link_hint')),
            UiToggle(name: 'push', icon: 'bell-ring', label: t('messaging.also_push')),
            UiToggle(name: 'mail', icon: 'mail', label: t('messaging.also_mail')),
          ],
        ),
      ],
    );
  }
}
