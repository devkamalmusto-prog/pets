import '../../../../core/application/words.dart';
import '../../../../core/presentation/ui.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import '../../domain/designed_admin.dart';
import '../widgets/described_fields.dart';
import '../widgets/managed.dart';

const _anyList = 'list-checks';

/// Texts of the site have keys, the rest has a name.
String _title(BuildContext context, String list, ReferenceRow row) => list == 'site_texts' ? context.t('admin.key.${row.key}') : row.label;

/// Every managed list of the platform on one screen. What each holds comes from the API.
class ListsPage extends StatelessWidget {
  const ListsPage({super.key, this.list});

  final String? list;

  Widget _row(BuildContext context, String list, ReferenceRow row) {
    final t = context.t;
    return UiRow(
      lead: row.picture == null ? null : UiAvatar(media: row.picture, size: 56, icon: 'image'),
      icon: row.icon ?? listIcons[list],
      title: _title(context, list, row),
      sub: context.show.dots([row.above, row.english]),
      to: row.deletedAt == null ? '/admin/lists/$list/${row.id}' : null,
      actions: rowTools(
        context,
        deleted: row.deletedAt != null,
        edit: '/admin/lists/$list/${row.id}',
        row: AdminApi.row(list, row.id),
        restore: AdminApi.restoreRow(list, row.id),
        purge: AdminApi.purgeRow(list, row.id),
        deleteAsk: t('admin.row_delete', {'name': row.label}),
        deleteBody: t('admin.row_delete_body'),
        restoreAsk: t('admin.row_restore', {'name': row.label}),
        purgeAsk: t('admin.row_purge', {'name': row.label}),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return LoadPage(
      AdminApi.lists,
      builder: (context, lists) => UiPage(
        children: [
          UiHead(t('nav.lists'), icon: _anyList),
          UiTabbed(
            open: list,
            tabs: [
              for (final one in lists)
                (
                  key: one.key,
                  label: t('admin.list.${one.key}'),
                  icon: listIcons[one.key] ?? _anyList,
                  count: 0,
                  children: (context) => [
                    Managed(
                      AdminApi.rows(one.key),
                      key: ValueKey(one.key),
                      icon: listIcons[one.key] ?? _anyList,
                      bin: true,
                      actions: [UiButton(t('common.add'), icon: 'plus', to: '/admin/lists/${one.key}/new')],
                      row: (row) => _row(context, one.key, row),
                    ),
                  ],
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// One line of a managed list, on a page drawn from what the API says about the list.
class ListRowPage extends StatelessWidget {
  const ListRowPage(this.list, {super.key, this.row});

  final String list;

  /// Without one, a new line is added.
  final String? row;

  @override
  Widget build(BuildContext context) => LoadPage(
    AdminApi.lists,
    beside: [if (row != null) AdminApi.row(list, row!)],
    builder: (context, lists) {
      final schema = lists.firstWhere((one) => one.key == list);
      if (row == null) return _sheet(context, schema, null);
      return LoadPage(AdminApi.row(list, row!), fresh: true, builder: (context, now) => _sheet(context, schema, now));
    },
  );

  Widget _sheet(BuildContext context, ReferenceList schema, ReferenceRow? row) {
    final t = context.t;
    return UiSheet(
      title: row == null ? t('common.add') : _title(context, list, row),
      sub: t('admin.list.$list'),
      icon: listIcons[list] ?? _anyList,
      back: '/admin/lists?list=$list',
      children: [_RowForm(schema, row: row)],
    );
  }
}

class _RowForm extends StatelessWidget {
  const _RowForm(this.list, {this.row});

  final ReferenceList list;
  final ReferenceRow? row;

  /// Choices carry the words of the part they belong to: permissions, record kinds, texts of the site, tag shapes.
  static (String, String?) _choice(BuildContext context, String choice) {
    final t = context.t;
    final key = ['admin.permission.${choice.replaceAll('.', '_')}', 'record.kinds.$choice', 'admin.key.$choice', 'tag.shape.$choice'].where(t.has).firstOrNull;
    return (key == null ? choice : t(key), null);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final fields = list.fields;
    final names = {'list': t('admin.list.${list.key}')};
    return UiForm(
      to: (_) => AdminApi.row(list.key, row?.id),
      verb: row == null ? Verb.post : Verb.put,
      initial: fields.filled(row?.raw),
      required: fields.plainRequired,
      accepts: (form) => fields.spokenInFull(form.values, Words.languages.length),
      ask: (_) => Question(t(row == null ? 'admin.row_add' : 'admin.row_save', names), yes: t(row == null ? 'common.yes_add' : 'common.yes_save'), icon: _anyList),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave('/admin/lists?list=${list.key}'),
      builder: (context, _) => [
        DescribedFields(
          fields,
          label: (name) => t('admin.field.$name'),
          choice: (choice, _) => _choice(context, choice),
          hint: (field) => field.type == 'place' ? t('admin.place_hint') : null,
          pictures: row?.pictures ?? const {},
          locked: row == null ? const {} : const {'key'},
        ),
        if (row?.slug case final slug?) UiText(value: Format.ltr(slug), locked: true, label: t('admin.field.slug')),
      ],
    );
  }
}
