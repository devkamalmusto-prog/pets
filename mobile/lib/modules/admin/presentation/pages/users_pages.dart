import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/pet_photo.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import '../widgets/managed.dart';

const _states = {'active': 'circle-check', 'suspended': 'ban'};

/// Everyone on the platform, and their pets.
class UsersPage extends StatelessWidget {
  const UsersPage({super.key, this.tab});

  final String? tab;

  Widget _account(BuildContext context, Account user) {
    final (t, show) = (context.t, context.show);
    final contact = user.email ?? user.phone;
    return UiRow(
      lead: UiAvatar(media: user.avatar, name: user.name, size: 52),
      title: user.name,
      sub: contact == null ? null : Format.ltr(contact),
      when: show.date(user.createdAt, short: true),
      state: UiWrap([UiTag(user.role.name, icon: 'user'), if (user.suspended) UiTag(t('admin.user.suspended'), icon: 'ban', tone: TagTone.red)]),
      // Nobody locks themselves out.
      actions: user.id == context.kernel.session.me?.id
          ? const []
          : rowTools(
              context,
              deleted: user.deletedAt != null,
              edit: '/admin/users/${user.id}',
              row: AdminApi.user(user.id),
              restore: AdminApi.restoreUser(user.id),
              deleteAsk: t('admin.user_delete', {'name': user.name}),
              deleteBody: t('admin.user_delete_body'),
              restoreAsk: t('admin.user_restore', {'name': user.name}),
            ),
    );
  }

  Widget _pet(BuildContext context, ManagedPet pet) {
    final (t, show) = (context.t, context.show);
    return UiRow(
      lead: UiAvatar(media: pet.photo, icon: pet.species.icon, size: 52),
      title: pet.name,
      sub: show.dots([pet.kind, pet.owner.name]),
      when: show.date(pet.createdAt, short: true),
      state: UiWrap([PetStatusTag(pet.status), if (!pet.isPublic) UiTag(t('admin.pet_hidden'), icon: 'eye-off')]),
      to: pet.deletedAt != null || !pet.isPublic ? null : '/pets/${pet.slug}',
      actions: rowTools(
        context,
        deleted: pet.deletedAt != null,
        row: AdminApi.pet(pet.id),
        restore: AdminApi.restorePet(pet.id),
        deleteAsk: t('admin.pet_delete', {'name': pet.name}),
        deleteBody: t('admin.pet_delete_body'),
        restoreAsk: t('admin.pet_restore', {'name': pet.name}),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('nav.users'), icon: 'users'),
        UiTabbed(
          open: tab,
          tabs: [
            (
              key: 'accounts',
              label: t('admin.accounts'),
              icon: 'users',
              count: 0,
              children: (context) => [
                Managed(AdminApi.users, icon: 'users', bin: true, states: choicesOf(_states, (key) => t('admin.user.$key')), row: (user) => _account(context, user)),
              ],
            ),
            (
              key: 'pets',
              label: t('admin.pets'),
              icon: 'paw-print',
              count: 0,
              children: (context) => [
                Managed(
                  AdminApi.pets,
                  icon: 'paw-print',
                  bin: true,
                  states: [for (final MapEntry(:key, :value) in Looks.pet.entries) (value: key, label: t('pet.status.$key'), icon: value.icon, media: null)],
                  row: (pet) => _pet(context, pet),
                ),
              ],
            ),
          ],
        ),
      ],
    );
  }
}

/// One account: who it is, what it may do, and whether it is open.
class UserPage extends StatelessWidget {
  const UserPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return LoadPage(
      AdminApi.user(id),
      fresh: true,
      beside: [AdminApi.rows('roles')],
      builder: (context, user) => UiSheet(
        title: user.name,
        sub: user.role.name,
        back: '/admin/users',
        lead: UiAvatar(media: user.avatar, name: user.name, size: 56),
        children: [
          UiFacts([
            (label: t('admin.email'), value: user.email == null ? null : Format.ltr(user.email!), icon: 'mail'),
            (label: t('admin.phone'), value: user.phone == null ? null : Format.ltr(user.phone!), icon: 'phone'),
            (label: t('admin.joined'), value: show.date(user.createdAt), icon: 'calendar-days'),
          ]),
          Load(
            AdminApi.rows('roles'),
            builder: (context, roles, _) => UiForm(
              to: (_) => AdminApi.user(id),
              verb: Verb.patch,
              initial: {'role_id': user.role.id, 'status': user.suspended ? 'suspended' : 'active'},
              required: const {'role_id', 'status'},
              ask: (_) => Question(t('admin.user_save', {'name': user.name}), body: t('admin.user_save_body'), yes: t('common.yes_save'), icon: 'user'),
              send: t('common.save'),
              sendIcon: 'check',
              onSaved: (_, _) => context.leave('/admin/users'),
              builder: (_, _) => [
                UiSelect(
                  name: 'role_id',
                  icon: 'user',
                  label: t('admin.role'),
                  options: [for (final role in roles) Option.of(role.id, role.label, icon: 'user')],
                ),
                UiChoice(name: 'status', small: true, columns: 2, label: t('admin.status'), choices: choicesOf(_states, (key) => t('admin.user.$key'))),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
