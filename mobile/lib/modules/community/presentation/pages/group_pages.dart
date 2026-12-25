import '../../../../core/presentation/ui.dart';
import '../../../directory/presentation/widgets/profile_head.dart';
import '../../application/community_api.dart';
import '../../domain/community.dart';
import '../widgets/post_item.dart';
import '../widgets/social_buttons.dart';

/// Groups of people who share a species or a place.
class GroupsPage extends StatelessWidget {
  const GroupsPage({super.key, required this.start});

  final String? Function(String name) start;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(
          t('groups.title'),
          icon: 'users-round',
          back: '/community',
          actions: [UiButton(t('groups.create'), icon: 'plus', to: '/app/groups/new')],
        ),
        Filtered(
          const ['q', 'species_id', 'governorate_id'],
          start: start,
          builder: (context, query) => Listing(
            CommunityApi.groups,
            query: query,
            icon: 'users-round',
            empty: t('groups.none'),
            waiting: const UiSkeleton(tall: true),
            builder: (context, groups) => lines(
              groups,
              (group) => UiRow(
                title: group.name,
                to: '/community/groups/${group.slug}',
                warm: CommunityApi.group(group.slug),
                lead: group.cover == null ? UiWell(group.species?.icon ?? 'users-round', size: 64) : UiAvatar(media: group.cover, size: 64, name: group.name),
                sub: group.about,
                when: show.dots([t('groups.members', const {}, group.members), group.governorate]),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

/// One group and what its members write.
class GroupPage extends StatelessWidget {
  const GroupPage(this.slug, {super.key});

  final String slug;

  void _join(BuildContext context, Group group) {
    final kernel = context.kernel;
    if (!signedInHere(kernel)) return;
    final t = context.t;
    final way = group.joined ? 'leave' : 'join';
    kernel.act(
      Verb.post,
      CommunityApi.join(group.id),
      ask: Question(t('groups.${way}_ask', {'name': group.name}), yes: t('groups.${way}_yes'), icon: 'users-round', tone: group.joined ? Tone.red : Tone.mint),
    );
  }

  @override
  Widget build(BuildContext context) => LoadPage(
    CommunityApi.group(slug),
    builder: (context, group) {
      final t = context.t;
      return UiPage(
        children: [
          UiHead(t('groups.title'), back: '/community/groups'),
          ProfileHead(
            name: group.name,
            icon: group.species?.icon ?? 'users-round',
            media: group.cover,
            sub: group.about,
            tags: [
              UiTag(t('groups.members', const {}, group.members), icon: 'users'),
              if (group.governorate != null) UiTag(group.governorate!, icon: 'map-pin'),
            ],
            actions: [
              if (group.joined) UiButton(t('social.new_post'), icon: 'plus', to: '/app/posts/new?group=${group.id}'),
              UiButton(
                t(group.joined ? 'groups.leave' : 'groups.join'),
                icon: group.joined ? 'log-out' : 'user-plus',
                tone: group.joined ? ButtonTone.line : ButtonTone.brand,
                onTap: () => _join(context, group),
              ),
              ShareButton('/community/groups/${group.slug}'),
            ],
          ),
          PostList(query: {'group': group.slug}),
        ],
      );
    },
  );
}
