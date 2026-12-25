import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import '../../domain/designed_admin.dart';

/// Every automatic notification, and whether it also goes out as a push message or an email.
class NoticeKinds extends StatelessWidget {
  const NoticeKinds({super.key});

  static const _ways = {'push': 'bell-ring', 'mail': 'mail'};
  static final _place = RegExp(':[a-z_]+');

  /// The place of a name in the sentence, such as «:pet», reads as three dots.
  static String _sample(String text) => text.replaceAll(_place, '…');

  Widget _toggle(BuildContext context, NotificationKind kind, String way, String icon) {
    final t = context.t;
    final on = kind.raw.flag(way);
    return Semantics(
      toggled: on,
      child: UiButton(
        t('messaging.way.$way'),
        icon: on ? 'check' : icon,
        size: ButtonSize.sm,
        tone: on ? ButtonTone.mint : ButtonTone.line,
        onTap: () => context.kernel.act(
          Verb.put,
          AdminApi.kind,
          body: {'key': kind.key, 'push': kind.push, 'mail': kind.mail, way: !on},
          ask: Question(t(on ? 'messaging.${way}_stop' : 'messaging.${way}_start'), body: _sample(kind.text), yes: t('common.yes_save'), icon: on ? 'bell-off' : 'bell-ring'),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Load(
      AdminApi.kinds,
      builder: (context, all, _) => Kinds(
        kinds: [
          for (final MapEntry(:key, value: icon) in noticeSources.entries)
            if (all.any((kind) => kind.module == key)) (key: key, label: t('messaging.source.$key'), icon: icon, count: 0),
        ],
        builder: (context, tabs, source) {
          final open = source ?? noticeSources.keys.first;
          return Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 14,
            children: [
              tabs,
              lines(
                [
                  for (final kind in all)
                    if (kind.module == open) kind,
                ],
                (kind) => UiRow(
                  icon: noticeSources[kind.module],
                  title: _sample(kind.text),
                  actions: [for (final MapEntry(:key, :value) in _ways.entries) _toggle(context, kind, key, value)],
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
