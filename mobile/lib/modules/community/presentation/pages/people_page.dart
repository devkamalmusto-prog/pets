import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../application/community_api.dart';
import '../widgets/person_line.dart';
import '../widgets/social_buttons.dart';

/// People to follow or to write to: suggested, found by name, followed, and followers.
class PeoplePage extends StatefulWidget {
  const PeoplePage({super.key, this.tab});

  final String? tab;

  @override
  State<PeoplePage> createState() => _PeoplePageState();
}

class _PeoplePageState extends State<PeoplePage> {
  static const _tabs = {'suggested': 'users', 'find': 'search', 'following': 'heart', 'followers': 'user-check'};

  late String _tab = _tabs.containsKey(widget.tab) ? widget.tab! : _tabs.keys.first;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(t('people.title'), sub: t('people.sub'), icon: 'users'),
        UiPanel(
          padding: 14,
          children: [
            UiTabs(
              tabs: [for (final MapEntry(:key, value: icon) in _tabs.entries) (key: key, label: t('people.$key'), icon: icon, count: 0)],
              open: _tab,
              onOpen: (key) => setState(() => _tab = key),
            ),
            Filtered(
              const ['q'],
              placeholder: t('people.search'),
              builder: (context, query) {
                final words = query.text('q');
                // Whoever starts typing is looking for someone in particular.
                final list = _tab == 'suggested' && words.isNotEmpty ? 'find' : _tab;
                if (list == 'find' && words.length < 2) return UiEmpty(icon: 'search', title: t('people.start'), body: t('people.start_body'));
                return Listing(
                  CommunityApi.people,
                  query: {...query, 'list': list, 'per_page': 18},
                  icon: 'users',
                  empty: t('people.none_$list'),
                  waiting: const UiSkeleton(rows: 6),
                  builder: (context, rows) => lines(
                    rows,
                    (row) => Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      spacing: 10,
                      children: [
                        PersonLine.of(row, sub: show.dots([row.governorate, row.followers > 0 ? t('profile.followers', const {}, row.followers) : null])),
                        UiWrap([
                          FollowButton(type: 'user', id: row.id, name: row.name),
                          if (row.takesMessages) MessageButton(person: row.id, name: row.name, tone: ButtonTone.line),
                        ]),
                      ],
                    ),
                  ),
                );
              },
            ),
          ],
        ),
      ],
    );
  }
}
