import '../../../../core/presentation/ui.dart';
import '../../../community/application/community_api.dart';
import '../../../community/domain/community.dart';
import '../../../community/presentation/widgets/post_item.dart';

/// What the person wrote, with what they deleted beside it.
class MyPostsTab extends StatelessWidget {
  const MyPostsTab({super.key});

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiFlip(
      label: t('common.deleted'),
      icon: 'trash-2',
      actions: [UiButton(t('social.new_post'), icon: 'plus', to: '/app/posts/new')],
      builder: (context, trashed) => Listing(
        CommunityApi.mine,
        query: {'per_page': 9, if (trashed) 'trashed': 1},
        icon: 'message-circle-heart',
        empty: t(trashed ? 'account.no_deleted_posts' : 'social.no_posts'),
        builder: (context, posts) => trashed ? lines(posts, (post) => _deleted(context, post)) : cards(posts, (post) => PostItem(post, key: ValueKey(post.id))),
      ),
    );
  }

  Widget _deleted(BuildContext context, Post post) {
    final (t, kernel) = (context.t, context.kernel);
    return UiRow(
      icon: 'message-circle',
      title: post.body,
      sub: context.show.ago(post.createdAt),
      actions: [
        UiButton(
          t('common.restore'),
          icon: 'undo-2',
          tone: ButtonTone.soft,
          size: ButtonSize.sm,
          onTap: () => kernel.act(
            Verb.post,
            CommunityApi.restore(post.id),
            ask: Question(t('account.post_restore'), yes: t('common.yes_restore'), icon: 'undo-2'),
          ),
        ),
        UiButton.icon(
          'trash-2',
          label: t('common.purge'),
          size: ButtonSize.sm,
          onTap: () => kernel.act(
            Verb.delete,
            CommunityApi.purge(post.id),
            ask: Question(t('account.post_purge'), body: t('account.post_purge_body'), yes: t('common.purge'), icon: 'triangle-alert', tone: Tone.red),
          ),
        ),
      ],
    );
  }
}
