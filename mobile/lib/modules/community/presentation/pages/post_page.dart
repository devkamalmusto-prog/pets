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
  /// The comment that is being answered.
  String? _answering;

  void _answer(String id) {
    if (signedInHere(context.kernel)) setState(() => _answering = id);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPanel(
      title: t('social.comments'),
      icon: 'message-circle',
      children: [
        if (context.kernel.session.signedIn)
          _Write(widget.post)
        else
          UiButton(t('feed.sign_in_comment'), icon: 'log-in', tone: ButtonTone.soft, onTap: () => signedInHere(context.kernel)),
        Listing(
          CommunityApi.comments(widget.post),
          query: const {'per_page': 10},
          icon: 'message-circle',
          empty: t('feed.no_comments'),
          builder: (context, comments) => cards(
            comments,
            (comment) => DecoratedBox(
              decoration: BoxDecoration(color: Shade.page, borderRadius: Shade.round(20)),
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  spacing: 10,
                  children: [
                    _Comment(comment, post: widget.post),
                    if (comment.replies.isNotEmpty)
                      Container(
                        decoration: BoxDecoration(
                          border: BorderDirectional(start: BorderSide(color: Shade.wellDark, width: 2)),
                        ),
                        padding: const EdgeInsetsDirectional.only(start: 12),
                        child: cards(comment.replies, (reply) => _Comment(reply, post: widget.post)),
                      ),
                    if (_answering == comment.id)
                      _Write(widget.post, parent: comment.id, onSent: () => setState(() => _answering = null))
                    else
                      Align(
                        alignment: AlignmentDirectional.centerStart,
                        child: UiButton(t('feed.reply'), icon: 'reply', size: ButtonSize.sm, tone: ButtonTone.ghost, onTap: () => _answer(comment.id)),
                      ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

/// Writes a comment, or a reply under one.
class _Write extends StatefulWidget {
  const _Write(this.post, {this.parent, this.onSent});

  final String post;
  final String? parent;
  final VoidCallback? onSent;

  @override
  State<_Write> createState() => _WriteState();
}

class _WriteState extends State<_Write> {
  /// What was sent opens a new empty form.
  int _written = 0;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final (ask, label) = widget.parent == null ? ('feed.comment_ask', 'feed.your_comment') : ('feed.reply_ask', 'feed.your_reply');
    return UiForm(
      key: ValueKey(_written),
      to: (_) => CommunityApi.say(widget.post),
      initial: {'body': '', 'parent_id': widget.parent},
      required: const {'body'},
      ask: (_) => Question(t(ask), yes: t('social.publish_yes'), icon: 'message-circle'),
      send: t('common.send'),
      sendIcon: 'send',
      onSaved: (_, _) {
        setState(() => _written++);
        widget.onSent?.call();
      },
      builder: (context, _) => [UiText(name: 'body', rows: 2, length: 600, label: t(label))],
    );
  }
}

/// One comment, or one reply under it.
class _Comment extends StatelessWidget {
  const _Comment(this.comment, {required this.post});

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
        Padding(
          padding: const EdgeInsetsDirectional.only(start: 62),
          child: Text(comment.body, style: Letter.body),
        ),
      ],
    );
  }
}
