import 'dart:convert';

import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import '../../domain/designed_admin.dart';

/// Connects one way of sending: mail server, SMS company or Firebase. Saved settings work at once.
class Channel extends StatelessWidget {
  const Channel(this.name, this.messaging, {super.key});

  final String name;
  final Messaging messaging;

  static const _kinds = {'number': TextKind.whole, 'password': TextKind.password, 'email': TextKind.email, 'url': TextKind.link};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final saved = messaging.channel(name);
    final (icon, fields) = channels[name]!;
    void need(FormController form, Object? on) {
      for (final field in fields) {
        if (field.needed != null) form.require(field.name, on: on == true || field.needed == 'always');
      }
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        _Test(name, messaging),
        UiForm(
          // Saved settings open a fresh form, so a secret just typed does not stay on screen.
          key: ValueKey('$name${jsonEncode(saved)}'),
          to: (_) => AdminApi.channel(name),
          verb: Verb.put,
          initial: {'enabled': saved.flag('enabled'), for (final field in fields) field.name: saved[field.name] ?? '', if (name == 'push') 'service_account': null},
          required: {
            for (final field in fields)
              if (field.needed == 'always' || field.needed != null && saved.flag('enabled')) field.name,
          },
          ask: (_) => Question(t('messaging.save_$name'), body: t('messaging.save_body'), yes: t('common.yes_save'), icon: icon),
          send: t('common.save'),
          sendIcon: 'check',
          onSaved: (_, _) {},
          builder: (context, form) => [
            UiToggle(name: 'enabled', icon: icon, label: t('messaging.enable_$name'), hint: t('messaging.enable_${name}_hint'), onChanged: (on) => need(form, on)),
            if (name == 'push') _FirebaseFile(saved),
            for (final field in fields)
              if (field.choices.isNotEmpty)
                UiSelect(
                  name: field.name,
                  icon: field.icon,
                  label: t('messaging.field.${field.name}'),
                  options: [for (final choice in field.choices) Option.of(choice, t('messaging.choice.$choice'))],
                )
              else
                UiText(
                  name: field.name,
                  icon: field.icon,
                  kind: _kinds[field.type] ?? (field.name == 'from_name' ? TextKind.text : TextKind.link),
                  label: t('messaging.field.${field.name}'),
                  hint: field.secret && saved.flag('has_${field.name}') ? t('messaging.secret_saved') : t('messaging.hint.${field.name}'),
                ),
          ],
        ),
      ],
    );
  }
}

/// Whether a channel works now, how to connect it, and a real message to try it.
class _Test extends StatelessWidget {
  const _Test(this.name, this.messaging);

  final String name;
  final Messaging messaging;

  static const _steps = 3;
  static const _devices = {'android': 'smartphone', 'ios': 'smartphone', 'web': 'globe'};

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final on = messaging.channel(name).flag('enabled');
    final byName = name != 'push';
    return UiPanel(
      color: Shade.page,
      children: [
        UiNotice(icon: on ? 'circle-check' : 'circle-alert', tone: on ? Tone.mint : Tone.amber, title: t('messaging.${name}_${on ? 'on' : 'off'}', {'code': messaging.trialCode})),
        for (var n = 1; n <= _steps; n++)
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            spacing: 10,
            children: [
              Text('$n.', style: Letter.label.on(Shade.brand)),
              Expanded(child: Text(t('messaging.guide.${name}_$n'), style: Letter.body)),
            ],
          ),
        if (!byName)
          UiFacts(color: Shade.card, [
            for (final MapEntry(:key, value: icon) in _devices.entries) (label: t('messaging.device.$key'), value: show.number(messaging.devices.whole(key)), icon: icon),
          ]),
        if (on)
          UiForm(
            to: (_) => AdminApi.testChannel(name),
            initial: const {'to': ''},
            required: {if (byName) 'to'},
            ask: (_) => Question(t('messaging.test_${name}_ask'), yes: t('messaging.test_yes'), icon: 'send'),
            send: t('messaging.test'),
            sendIcon: 'send',
            tone: ButtonTone.soft,
            onSaved: (_, _) {},
            builder: (_, _) => [
              if (byName) UiText(name: 'to', kind: name == 'mail' ? TextKind.email : TextKind.phone, icon: name == 'mail' ? 'at-sign' : 'phone', label: t('messaging.test_$name')),
            ],
          ),
      ],
    );
  }
}

/// Takes the files Firebase gives. The server's key goes to the API encrypted and never comes back.
class _FirebaseFile extends StatefulWidget {
  const _FirebaseFile(this.saved);

  final Json saved;

  @override
  State<_FirebaseFile> createState() => _FirebaseFileState();
}

class _FirebaseFileState extends State<_FirebaseFile> {
  bool _wrong = false;

  Future<void> _read(FormController form) async {
    final file = await context.kernel.device.document(const ['json']);
    if (file == null || !mounted) return;
    final found = readFirebaseFile(utf8.decode(file.bytes, allowMalformed: true));
    setState(() => _wrong = found == null);
    found?.forEach(form.change);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final project = widget.saved.maybe('project_id');
    return FieldBinding(
      name: 'service_account',
      builder: (context, link) {
        final fresh = link.value != null;
        final bad = _wrong
            ? t('messaging.file_wrong')
            : link.status.state == FieldState.bad
            ? link.status.message
            : null;
        final ink = fresh ? Shade.mintInk : Shade.brand;
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 10,
          children: [
            UiTap(
              color: fresh ? Shade.mintWell : Shade.page,
              border: true,
              radius: 18,
              onTap: () => _read(FormScope.maybeOf(context)!.form),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  spacing: 14,
                  children: [
                    UiIcon(fresh ? 'circle-check' : 'file-key', size: 40, color: ink),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            t(
                              fresh
                                  ? 'messaging.file_ready'
                                  : project == null
                                  ? 'messaging.file_add'
                                  : 'messaging.file_replace',
                            ),
                            style: Letter.strong.on(ink),
                          ),
                          Text(t('messaging.file_hint'), style: Letter.tiny),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
            if (bad != null) Text(bad, style: Letter.label.on(Shade.red)),
            if (project != null)
              UiFacts([
                (label: t('messaging.project'), value: Format.ltr(project), icon: 'package'),
                (label: t('messaging.account'), value: Format.ltr(widget.saved.text('client_email')), icon: 'at-sign'),
              ]),
          ],
        );
      },
    );
  }
}
