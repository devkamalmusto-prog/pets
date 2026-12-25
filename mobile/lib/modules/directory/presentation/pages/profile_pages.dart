import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/person_line.dart';
import '../../../community/presentation/widgets/post_item.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../../pets/presentation/widgets/pet_tile.dart';
import '../../application/directory_api.dart';
import '../../domain/directory.dart';
import '../widgets/branches.dart';
import '../widgets/profile_head.dart';

/// The public page of a clinic, a shelter or any other place.
class OrganizationPage extends StatelessWidget {
  const OrganizationPage(this.slug, {super.key, this.tab});

  final String slug;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(
    DirectoryApi.organization(slug),
    builder: (context, row) {
      final (t, show) = (context.t, context.show);
      return UiPage(
        children: [
          UiHead(t('directory.title'), back: '/directory'),
          ProfileHead(
            name: row.name,
            icon: row.icon,
            media: row.logo,
            cover: row.cover,
            sub: show.dots([t('directory.kind.${row.kind}'), show.area(row.main?.address)]),
            tags: [
              if (row.verified) UiTag(t('directory.verified'), icon: 'badge-check', tone: TagTone.mint),
              if (row.isEmergency) UiTag(t('directory.emergency'), icon: 'ambulance', tone: TagTone.red),
              if (row.followers > 0) UiTag(t('profile.followers', const {}, row.followers), icon: 'heart'),
            ],
            actions: [
              UiButton(t('common.call'), icon: 'phone', to: Calls.phone(row.phone)),
              FollowButton(type: 'organization', id: row.id, name: row.name),
              ShareButton('/directory/${row.slug}'),
            ],
          ),
          UiTabbed(
            open: tab,
            tabs: [
              (key: 'about', label: t('profile.about'), icon: 'id-card', count: 0, children: (_) => [_About(row)]),
              (key: 'branches', label: t('profile.branches'), icon: 'map-pin', count: 0, children: (_) => [Branches(branches: row.branches, name: row.name)]),
              (key: 'team', label: t('profile.team'), icon: 'users', count: 0, children: (_) => [for (final member in row.team) PersonLine.of(member.person, sub: t('profile.role.${member.role}'))]),
              (key: 'pets', label: t('profile.pets'), icon: 'paw-print', count: 0, children: (_) => [PublicPets(query: {'organization': row.slug})]),
              (key: 'posts', label: t('profile.posts'), icon: 'message-circle-heart', count: 0, children: (_) => [PostList(query: {'organization': row.slug})]),
            ],
          ),
        ],
      );
    },
  );
}

class _About extends StatelessWidget {
  const _About(this.row);

  final Organization row;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        if (row.about != null) Text(row.about!, style: Letter.body),
        FutureBuilder(
          future: context.kernel.options('services'),
          builder: (context, all) => Column(
            spacing: 8,
            children: [
              for (final service in all.data ?? const <Option>[])
                if (row.services.contains(service.value))
                  Row(
                    spacing: 10,
                    children: [
                      UiIcon(service.icon ?? 'paw-print', size: 32, color: Shade.brand),
                      Expanded(child: Text(service.label, style: Letter.strong)),
                    ],
                  ),
            ],
          ),
        ),
        UiWrap([
          if (row.whatsapp != null) UiButton(t('profile.whatsapp'), icon: 'message-circle', tone: ButtonTone.soft, to: Calls.chat(row.whatsapp!)),
          if (row.email != null) UiButton(Format.ltr(row.email!), icon: 'mail', tone: ButtonTone.soft, to: Calls.mail(row.email!)),
          if (row.website != null) UiButton(t('profile.website'), icon: 'globe', tone: ButtonTone.soft, to: row.website),
        ]),
      ],
    );
  }
}

/// The public page of a vet.
class VetPage extends StatelessWidget {
  const VetPage(this.slug, {super.key, this.tab});

  final String slug;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(
    DirectoryApi.vet(slug),
    builder: (context, row) {
      final (t, show) = (context.t, context.show);
      final title = t('directory.doctor', {'name': row.person.name});
      final years = row.experience ?? 0;
      return UiPage(
        children: [
          UiHead(t('directory.vets_title'), back: '/vets'),
          ProfileHead(
            name: title,
            icon: 'stethoscope',
            media: row.person.avatar,
            sub: show.dots([row.specialty?.name ?? t('directory.vet'), show.area(row.address)]),
            tags: [
              UiTag(t('profile.licensed'), icon: 'badge-check', tone: TagTone.mint),
              if (row.followers > 0) UiTag(t('profile.followers', const {}, row.followers), icon: 'heart'),
            ],
            actions: [
              if (row.phone != null) UiButton(t('common.call'), icon: 'phone', to: Calls.phone(row.phone!)),
              FollowButton(type: 'vet', id: row.id, name: title),
              ShareButton('/vets/${row.slug}'),
            ],
          ),
          UiTabbed(
            open: tab,
            tabs: [
              (key: 'about', label: t('profile.about'), icon: 'id-card', count: 0, children: (_) => [
                if (row.about != null) Text(row.about!, style: Letter.body),
                UiFacts([
                  (label: t('filters.specialty'), value: row.specialty?.name, icon: 'stethoscope'),
                  (label: t('profile.experience'), value: years > 0 ? t('time.years', const {}, years) : null, icon: 'star'),
                  (label: t('profile.area'), value: show.area(row.address), icon: 'map-pin'),
                ]),
                UiWrap([for (final place in row.worksAt) UiButton(place.name, icon: 'hospital', tone: ButtonTone.soft, to: '/directory/${place.slug}')]),
                if (row.address.location case final at?) UiMap(pins: [(at: at, label: title, tone: Tone.brand, to: null)]),
              ]),
              (key: 'posts', label: t('profile.posts'), icon: 'message-circle-heart', count: 0, children: (_) => [PostList(query: {'author': row.person.slug})]),
            ],
          ),
        ],
      );
    },
  );
}
