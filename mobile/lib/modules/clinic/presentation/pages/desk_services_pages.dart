import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../widgets/desk_page.dart';

/// What a practice offers, for how long and for how much.
class DeskServicesPage extends StatelessWidget {
  const DeskServicesPage(this.id, {super.key});

  final String id;

  Widget _row(BuildContext context, Offer row, {required bool deleted}) {
    final (t, show, kernel) = (context.t, context.show, context.kernel);
    final api = DeskApi(id);
    final edit = '/desk/$id/services/${row.id}';
    return UiRow(
      icon: row.icon,
      title: row.name,
      sub: t('booking.minutes', const {}, row.minutes),
      when: row.price == null ? t('desk.no_price') : show.syp(row.price!),
      to: deleted ? null : edit,
      state: UiTag(t(row.isActive ? 'desk.service_on' : 'desk.service_off'), icon: row.isActive ? 'eye' : 'eye-off', tone: row.isActive ? TagTone.mint : TagTone.soft),
      actions: deleted
          ? [
              UiButton(
                t('common.restore'),
                icon: 'archive-restore',
                tone: ButtonTone.mint,
                size: ButtonSize.sm,
                onTap: () => kernel.act(
                  Verb.post,
                  api.restoreOffer(row.id),
                  ask: Question(t('desk.service_restore', {'name': row.name}), yes: t('common.yes_restore'), icon: 'archive-restore', tone: Tone.mint),
                ),
              ),
            ]
          : [
              UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.soft, size: ButtonSize.sm, to: edit),
              UiButton.icon(
                'trash-2',
                label: t('common.delete'),
                size: ButtonSize.sm,
                ink: Shade.red,
                onTap: () => kernel.act(
                  Verb.delete,
                  api.offer(row.id),
                  ask: Question(t('desk.service_delete', {'name': row.name}), body: t('desk.service_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
                  undo: () => kernel.act(Verb.post, api.restoreOffer(row.id)),
                ),
              ),
            ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return DeskPage(
      id,
      title: t('nav.services'),
      icon: 'list-checks',
      children: (_, _) => [
        UiPanel(
          children: [
            UiFlip(
              label: t('common.deleted'),
              icon: 'trash-2',
              actions: [UiButton(t('desk.service_new'), icon: 'plus', to: '/desk/$id/services/new')],
              builder: (context, deleted) => Listing(
                DeskApi(id).offers,
                query: {'per_page': 50, if (deleted) 'trashed': true},
                icon: 'list-checks',
                empty: t(deleted ? 'common.nothing' : 'desk.no_services'),
                body: deleted ? null : t('desk.no_services_body'),
                builder: (context, rows) => lines(rows, (row) => _row(context, row, deleted: deleted)),
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class DeskServicePage extends StatelessWidget {
  const DeskServicePage(this.id, {super.key, this.offer});

  final String id;

  /// Without one, a new service is added.
  final String? offer;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final api = DeskApi(id);
    return DeskPage(
      id,
      title: t(offer == null ? 'desk.service_new' : 'desk.service_edit'),
      icon: 'list-checks',
      back: '/desk/$id/services',
      children: (context, _) => [if (offer == null) _Form(api) else Load(api.offer(offer!), fresh: true, builder: (context, row, _) => _Form(api, offer: row))],
    );
  }
}

class _Form extends StatelessWidget {
  const _Form(this.api, {this.offer});

  final DeskApi api;
  final Offer? offer;

  static const _usualMinutes = 30;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiForm(
      to: (_) => offer == null ? api.addOffer : api.offer(offer!.id),
      verb: offer == null ? Verb.post : Verb.put,
      initial: {
        'name': offer?.name ?? '',
        'kind': offer?.kind ?? 'visit',
        'minutes': offer?.minutes ?? _usualMinutes,
        'price_syp': offer?.price,
        'is_active': offer?.isActive ?? true,
      },
      required: const {'name', 'kind', 'minutes'},
      ask: (form) => Question(t('desk.service_save', {'name': form.text('name')}), yes: t('common.yes_save'), icon: 'list-checks'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) => context.leave('/desk/${api.id}/services'),
      builder: (context, _) => [
        UiChoice(name: 'kind', small: true, columns: 2, label: t('record.kind'), choices: choicesOf(Looks.records, (kind) => t('record.kinds.$kind'))),
        UiText(name: 'name', icon: 'pencil', length: 80, label: t('desk.service_name'), placeholder: t('desk.service_name_hint')),
        UiText(name: 'minutes', icon: 'clock', kind: TextKind.whole, label: t('desk.service_minutes')),
        UiText(name: 'price_syp', icon: 'banknote', kind: TextKind.whole, label: t('desk.service_price'), hint: t('desk.service_price_hint')),
        UiToggle(name: 'is_active', icon: 'eye', label: t('desk.service_shown'), hint: t('desk.service_shown_hint')),
      ],
    );
  }
}
