import '../../../../core/presentation/ui.dart';
import '../widgets/audit.dart';
import '../widgets/watch_lists.dart';

/// What the community reported, what was rated, who is missing and what the team did.
class ModerationPage extends StatelessWidget {
  const ModerationPage({super.key, this.tab});

  final String? tab;

  static const _all = <(String, String, Permission, Widget)>[
    ('reports', 'flag', Permission.moderate, Reports()),
    ('ratings', 'star', Permission.moderate, Ratings()),
    ('alerts', 'siren', Permission.emergency, Alerts()),
    ('audit', 'history', Permission.audit, Audit()),
  ];

  @override
  Widget build(BuildContext context) {
    final (t, session) = (context.t, context.kernel.session);
    return UiPage(
      children: [
        UiHead(t('nav.moderation'), icon: 'flag'),
        UiTabbed(
          open: tab,
          tabs: [
            for (final (key, icon, permission, view) in _all)
              if (session.can(permission)) (key: key, label: t('admin.$key'), icon: icon, count: 0, children: (_) => [view]),
          ],
        ),
      ],
    );
  }
}
