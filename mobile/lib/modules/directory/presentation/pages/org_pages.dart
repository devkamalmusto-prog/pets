import '../../../../core/presentation/ui.dart';
import '../../../clinic/domain/duties.dart';
import '../../../community/presentation/widgets/post_item.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/presentation/widgets/pet_tile.dart';
import '../../application/directory_api.dart';
import '../../domain/directory.dart';
import '../widgets/hours_field.dart';
import '../widgets/member_fields.dart';
import '../widgets/org_form.dart';
import '../widgets/review_state.dart';

/// The places a person works at, and the invitations that wait for them.
class WorkPage extends StatelessWidget {
  const WorkPage({super.key});

  static final _atDesk = {for (final (_, _, _, ability) in deskLinks) ability};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(
          t('nav.work'),
          icon: 'building-2',
          actions: [UiButton(t('org.new'), icon: 'plus', to: '/org/new')],
        ),
        Load(
          OrgApi.mine,
          live: const ['notice'],
          waiting: const UiSkeleton(tall: true),
          builder: (context, rows, _) => rows.isEmpty
              ? UiEmpty(
                  icon: 'building-2',
                  title: t('org.none'),
                  body: t('org.none_body'),
                  actions: [UiButton(t('org.new'), icon: 'plus', to: '/org/new')],
                )
              : cards(rows, (row) => _card(context, row)),
        ),
      ],
    );
  }

  Widget _card(BuildContext context, Membership row) {
    final t = context.t;
    final place = row.organization;
    final manages = row.role == 'manager';
    final works = place.hasDesk && place.review.status == 'approved' && row.abilities.any(_atDesk.contains);
    return UiPanel(
      children: [
        UiRow(
          title: place.name,
          sub: t('directory.kind.${place.kind}'),
          lead: place.logo == null ? UiWell(place.icon, size: 64) : UiAvatar(media: place.logo, size: 64, name: place.name),
          state: UiWrap([UiTag(t('profile.role.${row.role}'), icon: Looks.roles[row.role]), ReviewTag(place.review.status)]),
        ),
        UiWrap(
          row.accepted
              ? [
                  if (works) UiButton(t('nav.desk'), icon: 'calendar-check', tone: ButtonTone.mint, to: '/desk'),
                  if (manages)
                    UiButton(t('org.manage'), icon: 'settings', tone: ButtonTone.soft, to: '/org/${place.id}')
                  else ...[
                    UiButton(t('directory.open'), icon: 'eye', tone: ButtonTone.soft, to: '/directory/${place.slug}'),
                    UiButton.icon('log-out', label: t('org.leave'), onTap: () => _leave(context, row)),
                  ],
                ]
              : [
                  UiButton(t('org.accept'), icon: 'check', tone: ButtonTone.mint, onTap: () => _accept(context, row)),
                  UiButton(t('org.refuse'), icon: 'x', tone: ButtonTone.line, onTap: () => _leave(context, row)),
                ],
        ),
      ],
    );
  }

  void _accept(BuildContext context, Membership row) => context.kernel.act(
    Verb.post,
    OrgApi.accept(row.id),
    ask: Question(context.t('org.accept_ask', {'name': row.organization.name}), yes: context.t('org.accept_yes'), icon: 'building-2'),
  );

  void _leave(BuildContext context, Membership row) {
    final way = row.accepted ? 'leave' : 'refuse';
    context.kernel.act(
      Verb.delete,
      OrgApi.member(row.id),
      ask: Question(context.t('org.${way}_ask', {'name': row.organization.name}), yes: context.t('org.${way}_yes'), icon: 'log-out', tone: Tone.red),
    );
  }
}

class NewOrgPage extends StatelessWidget {
  const NewOrgPage({super.key});

  @override
  Widget build(BuildContext context) => UiSheet(
    title: context.t('org.new'),
    sub: context.t('org.new_sub'),
    icon: 'building-2',
    back: '/app/work',
    children: [OrgForm(onSaved: (row) => context.leave('/org/${row.id}'))],
  );
}

/// One organization as its manager runs it.
class OrgPage extends StatelessWidget {
  const OrgPage(this.id, {super.key, this.tab});

  final String id;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(OrgApi.one(id), beside: [OrgApi.members(id)], builder: _page);

  Future<void> _remove(BuildContext context, Organization row) async {
    final (t, kernel) = (context.t, context.kernel);
    final done = await kernel.act(
      Verb.delete,
      OrgApi.one(id),
      ask: Question(t('org.delete_ask', {'name': row.name}), body: t('org.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
    );
    if (done != null) kernel.navigation.leave('/app/work');
  }

  Widget _page(BuildContext context, Organization row) {
    final t = context.t;
    final approved = row.review.status == 'approved';
    return UiPage(
      children: [
        UiHead(
          row.name,
          sub: t('directory.kind.${row.kind}'),
          icon: row.icon,
          back: '/app/work',
          actions: [
            if (approved && row.hasDesk) UiButton(t('nav.desk'), icon: 'calendar-check', tone: ButtonTone.mint, to: '/desk'),
            if (approved) UiButton(t('org.public'), icon: 'eye', tone: ButtonTone.soft, to: '/directory/${row.slug}'),
            UiButton.icon('trash-2', label: t('common.delete'), onTap: () => _remove(context, row)),
          ],
        ),
        if (!approved) ReviewState(row.review),
        UiTabbed(
          open: tab,
          tabs: [
            (key: 'profile', label: t('profile.about'), icon: 'id-card', count: 0, children: (_) => [OrgForm(key: ValueKey(row.id), organization: row, onSaved: (_) {})]),
            (key: 'branches', label: t('profile.branches'), icon: 'map-pin', count: row.branches.length, children: (_) => [_Branches(row)]),
            (key: 'team', label: t('profile.team'), icon: 'users', count: 0, children: (_) => [_Team(id)]),
            (key: 'pets', label: t('profile.pets'), icon: 'paw-print', count: 0, children: (_) => [_Pets(id)]),
            (
              key: 'posts',
              label: t('profile.posts'),
              icon: 'message-circle-heart',
              count: 0,
              children: (_) => approved ? _posts(context, row) : [UiEmpty(icon: 'clock', title: t('org.posts_later'))],
            ),
          ],
        ),
      ],
    );
  }

  List<Widget> _posts(BuildContext context, Organization row) => [
    UiWrap([UiButton(context.t('social.new_post'), icon: 'plus', to: '/app/posts/new?organization=${row.id}')]),
    PostList(query: {'organization': row.slug}),
  ];
}

class _Branches extends StatelessWidget {
  const _Branches(this.organization);

  final Organization organization;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final base = '/org/${organization.id}/branches';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([UiButton(t('org.branch_add'), icon: 'plus', to: '$base/new')]),
        lines(organization.branches, (branch) {
          final area = show.area(branch.address);
          return UiRow(
            icon: 'map-pin',
            title: branch.name.isEmpty ? area : branch.name,
            sub: show.dots([area, branch.address.street]),
            when: branch.phone == null ? null : Format.ltr(branch.phone!),
            state: UiWrap([
              if (branch.isMain) UiTag(t('org.branch_main'), icon: 'star', tone: TagTone.mint),
              if (branch.address.location == null) UiTag(t('org.branch_no_pin'), icon: 'map-pin', tone: TagTone.amber),
            ]),
            actions: [
              UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.soft, size: ButtonSize.sm, to: '$base/${branch.id}'),
              if (!branch.isMain)
                UiButton.icon(
                  'trash-2',
                  label: t('common.delete'),
                  size: ButtonSize.sm,
                  onTap: () => context.kernel.act(
                    Verb.delete,
                    OrgApi.branch(organization.id, branch.id),
                    ask: Question(t('org.branch_delete'), body: branch.name.isEmpty ? area : branch.name, yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
                  ),
                ),
            ],
          );
        }),
      ],
    );
  }
}

class _Team extends StatelessWidget {
  const _Team(this.id);

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final me = context.kernel.session.me?.id;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([UiButton(t('org.invite'), icon: 'user-plus', to: '/org/$id/team/invite')]),
        Load(
          OrgApi.members(id),
          builder: (context, team, _) => lines(
            team,
            (member) => UiRow(
              title: member.person.name,
              sub: t('profile.role.${member.role}'),
              to: '/people/${member.person.slug}',
              lead: UiAvatar(media: member.person.avatar, name: member.person.name, size: 56),
              state: UiWrap([
                UiTag(
                  t(member.accepted ? 'org.member_in' : 'org.member_waiting'),
                  icon: member.accepted ? 'circle-check' : 'clock',
                  tone: member.accepted ? TagTone.mint : TagTone.amber,
                ),
                if (member.role != 'manager')
                  for (final one in member.abilities) UiTag(t('org.ability.$one'), icon: Looks.abilities[one]),
              ]),
              actions: [
                if (member.person.id != me) ...[
                  UiButton(t('org.abilities'), icon: 'shield-check', tone: ButtonTone.soft, size: ButtonSize.sm, to: '/org/$id/team/${member.id}'),
                  UiButton.icon(
                    'user-minus',
                    label: t('common.delete'),
                    size: ButtonSize.sm,
                    onTap: () => context.kernel.act(
                      Verb.delete,
                      OrgApi.member(member.id),
                      ask: Question(t('org.member_delete', {'name': member.person.name}), yes: t('common.yes_delete'), icon: 'user-minus', tone: Tone.red),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ],
    );
  }
}

/// Animals in the organization's care, each with its own file.
class _Pets extends StatelessWidget {
  const _Pets(this.id);

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([UiButton(t('org.pet_add'), icon: 'plus', to: '/app/pets/new?organization=$id')]),
        Listing(
          PetsApi.mine,
          query: {'organization_id': id, 'per_page': 12},
          empty: t('org.no_pets'),
          body: t('org.no_pets_body'),
          waiting: const UiSkeleton(tall: true),
          builder: (context, pets) => cards(pets, (pet) => PetTile(pet, to: '/app/pets/${pet.id}', warm: PetsApi.one(pet.id))),
        ),
      ],
    );
  }
}

/// One task about one organization, on a page of its own.
class _OrgSheet extends StatelessWidget {
  const _OrgSheet(this.id, {required this.title, required this.icon, required this.tab, required this.children});

  final String id;
  final String title;
  final String icon;
  final String tab;
  final List<Widget> Function(BuildContext context, Organization organization) children;

  @override
  Widget build(BuildContext context) => LoadPage(
    OrgApi.one(id),
    builder: (context, row) => UiSheet(title: title, sub: row.name, icon: icon, back: '/org/$id?tab=$tab', children: children(context, row)),
  );
}

class BranchPage extends StatelessWidget {
  const BranchPage(this.id, this.branch, {super.key});

  final String id;

  /// Null writes a new one.
  final String? branch;

  @override
  Widget build(BuildContext context) => _OrgSheet(
    id,
    tab: 'branches',
    icon: 'map-pin',
    title: context.t(branch == null ? 'org.branch_add' : 'org.branch_edit'),
    children: (context, row) => [_form(context, row.branches.where((one) => one.id == branch).firstOrNull)],
  );

  Widget _form(BuildContext context, Branch? one) {
    final t = context.t;
    return UiForm(
      to: (_) => one == null ? OrgApi.branches(id) : OrgApi.branch(id, one.id),
      verb: one == null ? Verb.post : Verb.put,
      initial: {
        'name': one?.name ?? '',
        'phone': one?.phone ?? '',
        'is_main': one?.isMain ?? false,
        'working_hours': one?.hours ?? const <String, dynamic>{},
        ...Address.fields(one?.address),
      },
      required: const {'governorate_id'},
      ask: (_) => Question(t('org.branch_save'), yes: t('common.yes_save'), icon: 'map-pin'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave('/org/$id?tab=branches'),
      steps: [
        FormStep(
          label: t('org.branch_place'),
          icon: 'map-pin',
          names: const {'name', 'phone', 'governorate_id', 'city_id'},
          fields: (_) => [
            UiText(name: 'name', icon: 'building-2', length: 80, label: t('org.branch_name')),
            UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', label: t('org.phone')),
            const UiPlace(pin: true),
          ],
        ),
        FormStep(
          label: t('directory.hours'),
          icon: 'clock',
          names: const {},
          fields: (_) => [
            const HoursField(name: 'working_hours'),
            if (!(one?.isMain ?? false)) UiToggle(name: 'is_main', icon: 'star', label: t('org.branch_main')),
          ],
        ),
      ],
    );
  }
}

class InviteMemberPage extends StatelessWidget {
  const InviteMemberPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return _OrgSheet(
      id,
      tab: 'team',
      icon: 'user-plus',
      title: t('org.invite'),
      children: (context, _) => [
        UiForm(
          to: (_) => OrgApi.invite(id),
          initial: const {
            'login': '',
            'role': 'staff',
            'abilities': ['desk', 'chat'],
          },
          required: const {'login', 'role'},
          watch: const {'role'},
          ask: (_) => Question(t('org.invite_ask'), body: t('org.invite_body'), yes: t('common.yes_send'), icon: 'user-plus'),
          send: t('common.send'),
          sendIcon: 'send',
          onSaved: (_, _) => context.leave('/org/$id?tab=team'),
          builder: (context, form) => [
            UiText(name: 'login', kind: TextKind.email, icon: 'user', label: t('org.invite_login'), hint: t('org.invite_hint')),
            ...memberFields(context, form),
          ],
        ),
      ],
    );
  }
}

/// The role of a member and what they may do.
class MemberPage extends StatelessWidget {
  const MemberPage(this.id, this.member, {super.key});

  final String id;
  final String member;

  @override
  Widget build(BuildContext context) => Load(
    OrgApi.members(id),
    fresh: true,
    builder: (context, team, _) {
      final t = context.t;
      final row = team.where((one) => one.id == member).firstOrNull;
      return _OrgSheet(
        id,
        tab: 'team',
        icon: 'shield-check',
        title: row?.person.name ?? t('org.abilities'),
        children: (context, _) => [
          if (row == null)
            UiEmpty(icon: 'users', title: t('errors.missing_title'))
          else
            UiForm(
              to: (_) => OrgApi.change(id, member),
              verb: Verb.put,
              initial: {'role': row.role, 'abilities': row.abilities},
              required: const {'role'},
              watch: const {'role'},
              ask: (_) => Question(t('org.member_save', {'name': row.person.name}), yes: t('common.yes_save'), icon: 'shield-check'),
              send: t('common.save'),
              sendIcon: 'check',
              onSaved: (_, _) => context.leave('/org/$id?tab=team'),
              builder: memberFields,
            ),
        ],
      );
    },
  );
}
