import '../../../../core/presentation/ui.dart';
import '../../../ratings/presentation/widgets/stars.dart';
import '../../application/admin_api.dart';
import '../../domain/admin.dart';
import 'managed.dart';

/// What people reported, with the two answers the team can give.
class Reports extends StatelessWidget {
  const Reports({super.key});

  static const _states = {'open': 'clock', 'removed': 'trash-2', 'dismissed': 'circle-check'};
  static const _kinds = {'post': 'message-circle-heart', 'comment': 'message-circle', 'message': 'messages-square', 'user': 'user'};

  Widget _row(BuildContext context, Report row) {
    final (t, show, kernel) = (context.t, context.show, context.kernel);
    Widget answer(String decision, String label, ButtonTone tone, Question ask) => UiButton(
      label,
      icon: ask.icon,
      tone: tone,
      size: ButtonSize.sm,
      onTap: () => kernel.act(Verb.post, AdminApi.report(row.id), body: {'decision': decision}, ask: ask),
    );
    return UiRow(
      icon: _kinds[row.type],
      tone: Tone.red,
      title: row.text ?? t('admin.gone'),
      sub: show.dots([row.reporter.name, row.note]),
      when: show.ago(row.createdAt),
      state: UiTag(t('social.reasons.${row.reason}'), icon: 'flag', tone: TagTone.amber),
      actions: row.status != 'open'
          ? const []
          : [
              answer('removed', t('admin.remove'), ButtonTone.red, Question(t('admin.remove_ask'), body: row.text, yes: t('admin.remove_yes'), icon: 'trash-2', tone: Tone.red)),
              answer('dismissed', t('admin.dismiss'), ButtonTone.line, Question(t('admin.dismiss_ask'), yes: t('admin.dismiss_yes'), icon: 'circle-check')),
            ],
    );
  }

  @override
  Widget build(BuildContext context) => Managed(
    AdminApi.reports,
    icon: 'flag',
    searches: false,
    states: choicesOf(_states, (key) => context.t('admin.report.$key')),
    start: 'open',
    empty: context.t('admin.no_reports'),
    perPage: 10,
    row: (row) => _row(context, row),
  );
}

/// What people wrote about doctors, places and hosts. The team takes down only what breaks the rules.
class Ratings extends StatelessWidget {
  const Ratings({super.key});

  static const _kinds = {'vet': 'stethoscope', 'organization': 'building-2', 'host': 'house-heart'};

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Managed(
      AdminApi.ratings,
      icon: 'star',
      bin: true,
      states: choicesOf(const {'low': 'trending-down'}, (_) => t('admin.rating_low')),
      empty: t('rating.none'),
      perPage: 10,
      row: (row) => UiRow(
        icon: _kinds[row.kind],
        title: row.author.name,
        sub: row.words,
        when: show.ago(row.createdAt),
        state: StarRow(row.stars),
        actions: rowTools(
          context,
          deleted: row.deletedAt != null,
          row: AdminApi.rating(row.id),
          restore: AdminApi.restoreRating(row.id),
          deleteAsk: t('admin.rating_delete', {'name': row.author.name}),
          deleteBody: row.words,
          restoreAsk: t('admin.rating_restore'),
        ),
      ),
    );
  }
}

/// Pets that are missing now, and how far the word went.
class Alerts extends StatelessWidget {
  const Alerts({super.key});

  static const _states = {'active': 'siren', 'found': 'heart-handshake', 'cancelled': 'ban'};

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Managed(
      AdminApi.alerts,
      icon: 'siren',
      states: choicesOf(_states, (key) => t('admin.alert.$key')),
      start: 'active',
      empty: t('admin.no_alerts'),
      perPage: 10,
      row: (row) => UiRow(
        lead: UiAvatar(media: row.pet.photo, icon: row.pet.species.icon, size: 56),
        title: row.pet.name,
        sub: show.area(row.address),
        when: show.ago(row.lastSeenAt),
        to: '/lost/${row.id}',
        state: UiWrap([
          UiTag(t('unit.km', {'n': row.radius}), icon: 'radar'),
          UiTag(t('admin.notified', {'n': row.notified}), icon: 'bell'),
          if (row.sightingsCount > 0) UiTag(t('admin.sightings', {'n': row.sightingsCount}), icon: 'eye', tone: TagTone.mint),
        ]),
      ),
    );
  }
}
