import '../../../../core/presentation/ui.dart';
import '../../application/community_api.dart';
import '../../domain/community.dart';
import 'person_line.dart';
import 'social_buttons.dart';

/// One post, in a list or [alone] on its page.
class PostItem extends StatefulWidget {
  const PostItem(this.post, {super.key, this.alone = false});

  final Post post;
  final bool alone;

  @override
  State<PostItem> createState() => _PostItemState();
}

class _PostItemState extends State<PostItem> {
  static const _lines = 5;

  late bool _reacted;
  late int _reactions;

  Post get _post => widget.post;

  @override
  void initState() {
    super.initState();
    _follow();
  }

  @override
  void didUpdateWidget(PostItem old) {
    super.didUpdateWidget(old);
    _follow();
  }

  void _follow() {
    _reacted = _post.reacted;
    _reactions = _post.reactions;
  }

  void _flip() => setState(() {
    _reacted = !_reacted;
    _reactions += _reacted ? 1 : -1;
  });

  /// The answer to a tap shows at once and is corrected if the API disagrees.
  Future<void> _react() async {
    final kernel = context.kernel;
    if (!signedInHere(kernel)) return;
    _flip();
    try {
      await kernel.gateway.send(Verb.post, CommunityApi.react(_post.id).path);
    } catch (error) {
      if (mounted) _flip();
      kernel.explain(error);
    }
  }

  void _remove() {
    final kernel = context.kernel;
    final t = context.t;
    kernel.act(
      Verb.delete,
      CommunityApi.edit(_post.id),
      ask: Question(t('social.delete_ask'), body: t('social.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
      undo: () => kernel.act(Verb.post, CommunityApi.restore(_post.id)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final place = _post.organization;
    final sub = show.dots([show.ago(_post.createdAt), _post.group?.name]);
    final tools = _post.mine
        ? Row(
            children: [
              UiButton.icon('pencil', label: t('common.edit'), size: ButtonSize.sm, to: '/app/posts/${_post.id}'),
              UiButton.icon('trash-2', label: t('common.delete'), size: ButtonSize.sm, ink: Shade.red, onTap: _remove),
            ],
          )
        : UiButton.icon('flag', label: t('social.report'), size: ButtonSize.sm, ink: Shade.mute, to: '/app/report/post/${_post.id}');
    return UiPanel(
      spacing: 12,
      children: [
        place == null
            ? PersonLine.of(_post.author, sub: sub, action: tools)
            : PersonLine(name: place.name, to: '/directory/${place.slug}', avatar: place.logo, icon: 'building-2', sub: sub, action: tools),
        Text(_post.body, maxLines: widget.alone ? null : _lines, overflow: widget.alone ? null : TextOverflow.ellipsis, style: Letter.body),
        if (_post.photos.isNotEmpty) _photos(context),
        if (_post.pets.isNotEmpty)
          UiWrap([
            for (final pet in _post.pets)
              UiTap(
                to: '/pets/${pet.slug}',
                color: Shade.well,
                radius: 22,
                child: Padding(
                  padding: const EdgeInsetsDirectional.fromSTEB(4, 4, 14, 4),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    spacing: 8,
                    children: [
                      UiAvatar(media: pet.photo, icon: pet.species.icon, size: 36),
                      Text(pet.name, style: Letter.label.on(Shade.brand)),
                    ],
                  ),
                ),
              ),
          ]),
        Row(
          spacing: 6,
          children: [
            _Count(icon: 'paw-print', count: _reactions, label: t('social.like'), on: _reacted, onTap: _react),
            _Count(icon: 'message-circle', count: _post.comments, label: t('social.comments'), onTap: widget.alone ? null : () => context.open('/community/${_post.id}')),
            const Spacer(),
            ShareButton('/community/${_post.id}', small: true),
          ],
        ),
      ],
    );
  }

  Widget _photos(BuildContext context) {
    final photos = _post.photos;
    Widget tile(Media photo, double height) => UiTap(
      radius: 16,
      label: context.t('social.photo_of', {'name': _post.organization?.name ?? _post.author.name}),
      onTap: () => context.kernel.device.open(photo.url),
      child: UiPicture(photo.url, height: height, width: double.infinity),
    );
    return photos.length == 1 ? tile(photos.first, 260) : UiGrid(columns: 2, spacing: 8, children: [for (final photo in photos) tile(photo, 150)]);
  }
}

class _Count extends StatelessWidget {
  const _Count({required this.icon, required this.count, required this.label, this.on = false, this.onTap});

  final String icon;
  final int count;
  final String label;
  final bool on;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => UiTap(
    onTap: onTap,
    label: '$label $count',
    selected: on,
    radius: 14,
    color: on ? Shade.well : Shade.clear,
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
      child: ExcludeSemantics(
        child: Row(
          spacing: 7,
          children: [
            UiIcon(icon, size: 26, color: Shade.brand, fill: on ? Shade.wellDark : null),
            Text('$count', style: Letter.label.on(Shade.brand)),
          ],
        ),
      ),
    ),
  );
}

/// Posts of anyone and anything: the feed, a group, a person, a pet, an organization.
class PostList extends StatelessWidget {
  const PostList({super.key, this.query = const {}, this.title, this.body});

  final Json query;
  final String? title;
  final String? body;

  @override
  Widget build(BuildContext context) => Listing(
    CommunityApi.feed,
    query: {'per_page': 12, ...query},
    icon: 'message-circle-heart',
    empty: title ?? context.t('social.no_posts'),
    body: body,
    waiting: const UiSkeleton(tall: true),
    builder: (context, posts) => cards(posts, (post) => PostItem(post, key: ValueKey(post.id))),
  );
}
