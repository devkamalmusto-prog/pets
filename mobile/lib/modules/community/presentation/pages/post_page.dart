import '../../../../core/presentation/ui.dart';
import '../../application/community_api.dart';
import '../../domain/community.dart';
import '../widgets/person_line.dart';
import '../widgets/post_item.dart';
import '../widgets/social_buttons.dart';

/// One post with what people said about it.
class PostPage extends StatelessWidget {
  const PostPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    CommunityApi.post(id),
    builder: (context, post) => UiPage(
      children: [
        UiHead(context.t('feed.title'), back: '/community'),
        PostItem(post, alone: true),
        _Comments(post.id),
      ],
    ),
  );
}

class _Comments extends StatefulWidget {
  const _Comments(this.post);

  final String post;

  @override
  State<_Comments> createState() => _CommentsState();
}

class _CommentsState extends State<_Comments> {
  /// A sent comment opens a new empty form.
  int _written = 0;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final signedIn = context.kernel.session.signedIn;
    return UiPanel(
      title: t('social.comments'),
      icon: 'message-circle',
      children: [
        if (signedIn)
          UiForm(
            key: ValueKey(_written),
            to: (_) => CommunityApi.say(widget.post),
            initial: const {'body': ''},
            required: const {'body'},
            ask: (_) => Question(t('feed.comment_ask'), yes: t('social.publish_yes'), icon: 'message-circle'),
            send: t('common.send'),
            sendIcon: 'send',
            onSaved: (_, _) => setState(() => _written++),
            builder: (context, _) => [UiText(name: 'body', rows: 2, length: 600, label: t('feed.your_comment'))],
          )
        else
          UiButton(t('feed.sign_in_comment'), icon: 'log-in', tone: ButtonTone.soft, onTap: () => signedInHere(context.kernel)),
        Listing(
          CommunityApi.comments(widget.post),
          query: const {'per_page': 10},
          icon: 'message-circle',
          empty: t('feed.no_comments'),
          builder: (context, comments) => cards(comments, (comment) => _CommentLine(comment, post: widget.post)),
        ),
      ],
    );
  }
}

class _CommentLine extends StatelessWidget {
  const _CommentLine(this.comment, {required this.post});

  final PostComment comment;
  final String post;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 4,
      children: [
        PersonLine.of(
          comment.person,
          sub: context.show.ago(comment.createdAt),
          action: comment.mine
              ? UiButton.icon(
                  'trash-2',
                  label: t('common.delete'),
                  size: ButtonSize.sm,
                  ink: Shade.red,
                  onTap: () => context.kernel.act(
                    Verb.delete,
                    CommunityApi.comment(comment.id),
                    ask: Question(t('feed.comment_delete'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
                  ),
                )
              : UiButton.icon('flag', label: t('social.report'), size: ButtonSize.sm, ink: Shade.mute, to: '/app/report/comment/${comment.id}?post=$post'),
        ),
        Padding(padding: const EdgeInsetsDirectional.only(start: 62), child: Text(comment.body, style: Letter.body)),
      ],
    );
  }
}
