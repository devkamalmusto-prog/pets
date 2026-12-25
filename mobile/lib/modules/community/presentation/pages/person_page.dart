import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../../directory/presentation/widgets/business_card.dart';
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
            actions: [
              if (person.takesMessages) MessageButton(person: person.id, name: person.name),
              FollowButton(type: 'user', id: person.id, name: person.name),
              ShareButton('/people/${person.slug}'),
            ],
          ),
          UiTabbed(
            open: tab,
            tabs: [
              (
                key: 'pets',
                label: t('profile.pets'),
                icon: 'paw-print',
                count: 0,
                children: (_) => [
                  PublicPets(query: {'owner': person.slug}),
                ],
              ),
              (
                key: 'posts',
                label: t('profile.posts'),
                icon: 'message-circle-heart',
                count: 0,
                children: (_) => [
                  PostList(query: {'author': person.slug}),
                ],
              ),
              (
                key: 'card',
                label: t('profile.card'),
                icon: 'contact',
                count: 0,
                children: (_) => [
                  BusinessCard(
                    name: person.name,
                    title: person.bio == null ? t('card_of.friend') : person.bio!.substring(0, person.bio!.length.clamp(0, 40)),
                    path: '/people/${person.slug}',
                    icon: 'user',
                    media: person.avatar,
                    area: person.governorate,
                  ),
                ],
              ),
            ],
          ),
        ],
      );
    },
  );
}
