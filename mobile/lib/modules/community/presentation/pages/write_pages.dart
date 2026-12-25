import '../../../../core/presentation/ui.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../application/community_api.dart';
import '../../domain/community.dart';

/// Writing a post, alone or for a group or an organization.
class NewPostPage extends StatelessWidget {
  const NewPostPage({super.key, this.group, this.organization});

  final String? group;
  final String? organization;

  @override
  Widget build(BuildContext context) => UiSheet(
    icon: 'message-circle-heart',
    back: '/community',
    title: context.t('social.new_post'),
    sub: context.t('social.new_post_sub'),
    children: [
      _PostForm(fixed: {'group_id': group, 'organization_id': organization}),
    ],
  );
}

class EditPostPage extends StatelessWidget {
  const EditPostPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => UiSheet(
    icon: 'pencil',
    back: '/community/$id',
    title: context.t('social.edit_post'),
    children: [Load(CommunityApi.post(id), fresh: true, builder: (_, post, _) => _PostForm(post: post))],
  );
}

class _PostForm extends StatelessWidget {
  const _PostForm({this.post, this.fixed = const {}});

  final Post? post;

  /// The group or the organization a new post belongs to.
  final Json fixed;

  static const _audiences = {'everyone': 'globe', 'followers': 'users'};

  @override
  Widget build(BuildContext context) => context.kernel.session.can(Permission.pets)
      ? Load(PetsApi.mine, query: const {'per_page': 50}, builder: (context, pets, _) => _form(context, pets))
      : _form(context, const []);

  Widget _form(BuildContext context, List<PetSummary> pets) {
    final (t, kernel) = (context.t, context.kernel);
    final post = this.post;
    return UiForm(
      to: (_) => post == null ? CommunityApi.write : CommunityApi.edit(post.id),
      verb: post == null ? Verb.post : Verb.put,
      initial: {
        'body': post?.body ?? '',
        'visibility': post?.visibility ?? _audiences.keys.first,
        'pet_ids': [...?post?.pets.map((pet) => pet.id)],
        'attachments': [...?post?.photos.map((photo) => photo.id)],
      },
      required: const {'body'},
      shape: (values) => {...values, ...fixed},
      ask: (_) =>
          Question(t(post == null ? 'social.publish_ask' : 'social.edit_ask'), yes: t(post == null ? 'social.publish_yes' : 'common.yes_save'), icon: 'message-circle-heart'),
      send: t(post == null ? 'social.publish' : 'common.save'),
      sendIcon: 'send',
      onSaved: (envelope, _) => context.leave('/community/${envelope.need('data', Post.new).id}'),
      builder: (context, _) => [
        UiText(name: 'body', rows: 4, length: 2000, label: t('social.body'), placeholder: t('social.body_hint')),
        UiFiles(
          name: 'attachments',
          collection: 'post',
          most: kernel.platform.group('community').whole('photos_per_post'),
          current: post?.photos ?? const [],
          label: t('social.photos'),
        ),
        if (pets.isNotEmpty)
          UiSelect(
            name: 'pet_ids',
            icon: 'paw-print',
            many: true,
            options: [for (final pet in pets) Option.of(pet.id, pet.name, icon: pet.species.icon)],
            label: t('social.pets'),
          ),
        UiChoice(name: 'visibility', small: true, columns: 2, choices: choicesOf(_audiences, (key) => t('social.$key')), label: t('social.audience')),
      ],
    );
  }
}

class NewGroupPage extends StatelessWidget {
  const NewGroupPage({super.key});

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiSheet(
      icon: 'users-round',
      back: '/community/groups',
      title: t('groups.create'),
      sub: t('groups.create_sub'),
      children: [
        UiForm(
          to: (_) => CommunityApi.addGroup,
          initial: const {'name': '', 'about': '', 'species_id': null, 'governorate_id': null, 'cover_id': null},
          required: const {'name'},
          ask: (_) => Question(t('groups.create_ask'), yes: t('common.yes_add'), icon: 'users-round'),
          send: t('groups.create'),
          sendIcon: 'plus',
          onSaved: (envelope, _) => context.leave('/community/groups/${envelope.need('data', Group.new).slug}'),
          builder: (context, _) => [
            UiText(name: 'name', icon: 'users-round', length: 80, label: t('groups.name')),
            UiSelect(name: 'species_id', list: 'species', icon: 'paw-print', label: t('filters.species')),
            UiSelect(name: 'governorate_id', list: 'governorates', icon: 'map', label: t('place.governorate')),
            UiText(name: 'about', rows: 2, length: 500, label: t('groups.about')),
            UiPhoto(name: 'cover_id', collection: 'post', icon: 'image', label: t('groups.cover')),
          ],
        ),
      ],
    );
  }
}

/// Telling the team about a post, a comment, a message or a person.
class ReportContentPage extends StatelessWidget {
  const ReportContentPage(this.type, this.id, {super.key, this.post});

  final String type;
  final String id;

  /// The post a reported comment stands under.
  final String? post;

  static const _reasons = {'spam': 'megaphone', 'abuse': 'shield-alert', 'cruelty': 'paw-print', 'sale': 'tag', 'other': 'circle-help'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final back = switch (type) {
      'post' => '/community/$id',
      'comment' => '/community/${post ?? ''}',
      _ => '/chat',
    };
    return UiSheet(
      icon: 'flag',
      back: back,
      title: t('social.report_title'),
      sub: t('social.report_sub'),
      children: [
        UiForm(
          to: (_) => CommunityApi.report,
          initial: const {'reason': '', 'note': ''},
          required: const {'reason'},
          shape: (values) => {...values, 'type': type, 'id': id},
          ask: (_) => Question(t('social.report_ask'), yes: t('common.yes_send'), icon: 'flag', tone: Tone.red),
          send: t('common.send'),
          sendIcon: 'flag',
          tone: ButtonTone.red,
          onSaved: (_, _) => context.leave(back),
          builder: (context, _) => [
            UiChoice(name: 'reason', columns: 2, label: t('social.reason'), choices: choicesOf(_reasons, (reason) => t('social.reasons.$reason'))),
            UiText(name: 'note', rows: 2, length: 300, label: t('social.note')),
          ],
        ),
      ],
    );
  }
}
