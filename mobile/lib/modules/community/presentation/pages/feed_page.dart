import '../../../../core/presentation/ui.dart';
import '../widgets/post_item.dart';

/// What everyone writes, or only those the reader follows.
class FeedPage extends StatelessWidget {
  const FeedPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('feed.title'),
          icon: 'users',
          actions: [
            UiButton(t('feed.groups'), icon: 'users-round', tone: ButtonTone.soft, to: '/community/groups'),
            UiButton(t('social.new_post'), icon: 'plus', to: '/app/posts/new'),
          ],
        ),
        Kinds(
          open: start('tab'),
          kinds: [
            (key: 'everyone', label: t('feed.everyone'), icon: 'globe', count: 0),
            (key: 'following', label: t('feed.following'), icon: 'heart', count: 0),
          ],
          builder: (context, tabs, kind) => Filtered(
            const ['species_id', 'governorate_id'],
            start: start,
            above: tabs,
            builder: (context, query) {
              if (kind == null) return PostList(query: query);
              if (!context.kernel.session.signedIn) {
                return UiEmpty(icon: 'heart', title: t('feed.sign_in'), actions: [UiButton(t('nav.login'), icon: 'log-in', to: '/login?next=%2Fcommunity%3Ftab%3Dfollowing')]);
              }
              return PostList(query: {...query, 'following': true}, title: t('feed.no_following'), body: t('feed.no_following_body'));
            },
          ),
        ),
      ],
    );
  }
}
