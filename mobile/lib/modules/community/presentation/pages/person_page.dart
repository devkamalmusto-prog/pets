import '../../../../core/presentation/ui.dart';
import '../../../directory/presentation/widgets/profile_head.dart';
import '../../../pets/presentation/widgets/pet_tile.dart';
import '../../application/community_api.dart';
import '../widgets/post_item.dart';
import '../widgets/social_buttons.dart';

/// Someone's public page: their pets and what they write.
class PersonPage extends StatelessWidget {
  const PersonPage(this.slug, {super.key, this.tab});

  final String slug;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(
    CommunityApi.person(slug),
    builder: (context, person) {
      final t = context.t;
      return UiPage(
        children: [
          UiHead(t('feed.title'), back: '/community'),
          ProfileHead(
            name: person.name,
            icon: 'user',
            media: person.avatar,
            sub: person.bio,
            tags: [
              if (person.governorate != null) UiTag(person.governorate!, icon: 'map-pin'),
              UiTag(t('profile.joined', {'date': context.show.date(person.joinedAt)}), icon: 'calendar-days'),
              if (person.followers > 0) UiTag(t('profile.followers', const {}, person.followers), icon: 'heart'),
            ],
            actions: [FollowButton(type: 'user', id: person.id, name: person.name), ShareButton('/people/${person.slug}')],
          ),
          UiTabbed(
            open: tab,
            tabs: [
              (key: 'pets', label: t('profile.pets'), icon: 'paw-print', count: 0, children: (_) => [PublicPets(query: {'owner': person.slug})]),
              (key: 'posts', label: t('profile.posts'), icon: 'message-circle-heart', count: 0, children: (_) => [PostList(query: {'author': person.slug})]),
            ],
          ),
        ],
      );
    },
  );
}
