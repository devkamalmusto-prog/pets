import '../../../../core/presentation/ui.dart';
import '../../application/control_api.dart';
import '../../domain/admin.dart';
import '../../domain/control.dart';
import '../../domain/designed_admin.dart';
import '../widgets/described_fields.dart';
import '../widgets/managed.dart';

/// Versions of the phone app. Stopping one closes it on every phone with the next request.
class ReleasesPage extends StatelessWidget {
  const ReleasesPage({super.key, this.tab});

  final String? tab;

  static const _systems = ['android', 'ios'];

  Widget _turn(BuildContext context, AppRelease release) {
    final t = context.t;
    final names = {'version': release.version};
    final stopped = release.isStopped;
    return UiButton(
      t(stopped ? 'control.release.open' : 'control.release.stop'),
      icon: stopped ? 'circle-check' : 'octagon-x',
      tone: stopped ? ButtonTone.mint : ButtonTone.line,
      size: ButtonSize.sm,
      // Everything the form would send, with one switch turned.
      onTap: () => context.kernel.act(
        Verb.put,
        ControlApi.release(release.id),
        body: {...release.raw, 'is_stopped': !stopped},
        ask: stopped
            ? Question(t('control.release.open_ask', names), yes: t('control.release.open_yes'), icon: 'circle-check')
            : Question(t('control.release.stop_ask', names), body: t('control.release.stop_body'), yes: t('control.release.stop_yes'), icon: 'octagon-x', tone: Tone.red),
      ),
    );
  }

  Widget _row(BuildContext context, AppRelease release) {
    final (t, show) = (context.t, context.show);
    final gone = release.deletedAt != null;
    return UiRow(
      icon: 'smartphone',
      tone: release.isStopped ? Tone.red : Tone.brand,
      title: release.version,
      sub: release.notes(t.locale),
      when: show.date(release.createdAt),
      state: UiWrap([
        release.isStopped ? UiTag(t('control.release.stopped'), icon: 'octagon-x', tone: TagTone.red) : UiTag(t('control.release.works'), icon: 'circle-check', tone: TagTone.mint),
        if (release.isRequired) UiTag(t('control.release.required'), tone: TagTone.amber),
      ]),
      actions: [
        if (!gone) _turn(context, release),
        ...rowTools(
          context,
          deleted: gone,
          edit: '/admin/control/releases/${release.id}',
          row: ControlApi.release(release.id),
          restore: ControlApi.restoreRelease(release.id),
          purge: ControlApi.purgeRelease(release.id),
          deleteAsk: t('control.release.delete_ask', {'version': release.version}),
          deleteBody: t('admin.row_delete_body'),
          restoreAsk: t('admin.row_restore', {'name': release.version}),
          purgeAsk: t('admin.row_purge', {'name': release.version}),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('control.group.releases'), sub: t('control.about.releases'), icon: 'smartphone', back: '/admin/control?part=running'),
        UiTabbed(
          open: tab,
          tabs: [
            for (final system in _systems)
              (
                key: system,
                label: t('control.release.$system'),
                icon: 'smartphone',
                count: 0,
                children: (context) => [
                  UiFlip(
                    key: ValueKey(system),
                    label: t('common.deleted'),
                    icon: 'trash-2',
                    actions: [UiButton(t('control.release.new'), icon: 'plus', to: '/admin/control/releases/new?platform=$system')],
                    builder: (context, deleted) => Listing(
                      ControlApi.releases,
                      query: {'status': system, if (deleted) 'trashed': 1, 'per_page': 12},
                      icon: 'smartphone',
                      empty: t('control.release.none'),
                      body: t('control.release.none_body'),
                      builder: (context, rows) => lines(rows, (release) => _row(context, release)),
                    ),
                  ),
                ],
              ),
          ],
        ),
      ],
    );
  }
}

/// Publishes a version of the phone app, or changes what an old one may still do.
class ReleasePage extends StatelessWidget {
  const ReleasePage({super.key, this.id, this.system});

  final String? id;
  final String? system;

  @override
  Widget build(BuildContext context) => id == null ? _sheet(context, null) : LoadPage(ControlApi.release(id!), fresh: true, builder: _sheet);

  Widget _sheet(BuildContext context, AppRelease? release) {
    final t = context.t;
    return UiSheet(
      title: release?.version ?? t('control.release.new'),
      sub: t('control.about.releases'),
      icon: 'smartphone',
      back: '/admin/control/releases',
      children: [
        UiForm(
          to: (_) => release == null ? ControlApi.addRelease : ControlApi.release(release.id),
          verb: release == null ? Verb.post : Verb.put,
          initial: releaseFields.filled(release?.raw ?? {'platform': system ?? 'android'}),
          required: releaseFields.plainRequired,
          ask: (form) => Question(
            t(release == null ? 'control.release.add_ask' : 'control.release.save_ask', {'version': form.text('version')}),
            body: t(form['is_required'] == true || form['is_stopped'] == true ? 'control.release.closes' : 'control.release.offers'),
            yes: t(release == null ? 'common.yes_add' : 'common.yes_save'),
            icon: 'smartphone',
          ),
          send: t(release == null ? 'control.release.publish' : 'common.save'),
          sendIcon: 'check',
          onSaved: (_, form) => context.leave('/admin/control/releases?tab=${form.text('platform')}'),
          builder: (context, _) => [
            DescribedFields(
              releaseFields,
              label: (name) => t('control.release.field.$name'),
              choice: (choice, _) => (t('control.release.$choice'), 'smartphone'),
              hint: (field) => t.has('control.release.hint.${field.name}') ? t('control.release.hint.${field.name}') : null,
            ),
          ],
        ),
      ],
    );
  }
}
