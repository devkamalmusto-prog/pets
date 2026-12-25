import '../../../../core/presentation/ui.dart';
import '../../application/community_api.dart';
import '../widgets/post_item.dart';

/// What everyone writes: chosen for the reader, newest, most loved, of those they follow, or what they kept.
class FeedPage extends StatefulWidget {
  const FeedPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  State<FeedPage> createState() => _FeedPageState();
}

class _FeedPageState extends State<FeedPage> {
  static const _tabs = {'for_you': 'paw-print', 'latest': 'clock', 'top': 'trending-up', 'following': 'heart', 'saved': 'bookmark'};

  /// The last two are the reader's own. The first three are orders of the same feed.
  static const _own = {'following', 'saved'};

  late String _tab = _tabs.containsKey(widget.start('tab')) ? widget.start('tab')! : _tabs.keys.first;
  late String? _tag = widget.start('tag');

  Widget _list(BuildContext context, Json query) {
    final t = context.t;
    final own = _own.contains(_tab);
    if (own && !context.kernel.session.signedIn) {
      return UiEmpty(
        icon: 'heart',
        title: t('feed.sign_in'),
        actions: [
          UiButton(
            t('nav.login'),
            icon: 'log-in',
            to: '${Uri(path: '/login', queryParameters: {'next': '/community?tab=$_tab'})}',
          ),
        ],
      );
    }
    return PostList(
      key: ValueKey(_tab),
      query: {
        ...query,
        'tag': ?_tag,
        if (own) ...{_tab: true, 'sort': 'latest'} else 'sort': _tab,
        if (_tab == 'top' && query['period'] == null) 'period': 'month',
      },
      title: own
          ? t('feed.no_$_tab')
          : query.isNotEmpty || _tag != null
          ? t('search.none')
          : null,
      body: own ? t('feed.no_${_tab}_body') : null,
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('feed.title'),
          icon: 'users',
          actions: [
            UiButton(t('social.new_post'), icon: 'plus', to: '/app/posts/new'),
            UiButton(t('feed.groups'), icon: 'users-round', tone: ButtonTone.soft, to: '/community/groups'),
            UiButton(t('feed.people'), icon: 'user-plus', tone: ButtonTone.soft, to: '/app/people'),
          ],
        ),
        UiTabs(
          tabs: [for (final MapEntry(:key, value: icon) in _tabs.entries) (key: key, label: t('feed.$key'), icon: icon, count: 0)],
          open: _tab,
          onOpen: (key) => setState(() => _tab = key),
        ),
        Filtered(
          const ['q', 'species_id', 'governorate_id', 'photos', 'period'],
          start: widget.start,
          placeholder: t('feed.search'),
          builder: (context, query) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 14,
            children: [
              _Tags(chosen: _tag, onChoose: (tag) => setState(() => _tag = tag)),
              _list(context, query),
            ],
          ),
        ),
      ],
    );
  }
}

/// The words people use most these days, one swipe wide.
class _Tags extends StatelessWidget {
  const _Tags({required this.chosen, required this.onChoose});

  final String? chosen;
  final ValueChanged<String?> onChoose;

  @override
  Widget build(BuildContext context) => Load(
    CommunityApi.tags,
    waiting: const SizedBox(height: 44),
    builder: (context, tags, _) => tags.isEmpty
        ? const SizedBox.shrink()
        : SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              spacing: 8,
              children: [
                for (final row in tags)
                  UiButton(
                    '#${row.tag.replaceAll('_', ' ')}  ${row.posts}',
                    size: ButtonSize.sm,
                    tone: row.tag == chosen ? ButtonTone.brand : ButtonTone.line,
                    onTap: () => onChoose(row.tag == chosen ? null : row.tag),
                  ),
              ],
            ),
          ),
  );
}
