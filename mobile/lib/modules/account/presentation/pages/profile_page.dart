import '../../../../core/presentation/ui.dart';
import '../widgets/alerts_tab.dart';
import '../widgets/details_tab.dart';
import '../widgets/my_posts_tab.dart';
import '../widgets/security_tab.dart';
import '../widgets/vet_tab.dart';

/// The person's own account, one tab for each part of it.
class ProfilePage extends StatelessWidget {
  const ProfilePage({super.key, this.tab});

  final String? tab;

  static const _tabs = <String, (String icon, Widget view)>{
    'details': ('user', DetailsTab()),
    'security': ('key-round', SecurityTab()),
    'alerts': ('bell', AlertsTab()),
    'vet': ('stethoscope', VetTab()),
    'posts': ('message-circle-heart', MyPostsTab()),
  };

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final session = context.kernel.session;
    return ListenableBuilder(
      listenable: session,
      builder: (context, _) {
        final me = session.me;
        if (me == null) return const UiSkeleton();
        return UiPage(
          children: [
            UiHead(
              me.name,
              sub: me.role.name,
              icon: 'user',
              actions: [
                if (!me.verified) UiButton(t('account.verify'), icon: 'shield-check', tone: ButtonTone.mint, to: '/verify'),
                UiButton(t('account.public'), icon: 'eye', tone: ButtonTone.soft, to: '/people/${me.slug}'),
              ],
            ),
            UiTabbed(
              open: tab,
              tabs: [
                for (final MapEntry(:key, value: (icon, view)) in _tabs.entries) (key: key, label: t('account.$key'), icon: icon, count: 0, children: (_) => [view]),
              ],
            ),
          ],
        );
      },
    );
  }
}
