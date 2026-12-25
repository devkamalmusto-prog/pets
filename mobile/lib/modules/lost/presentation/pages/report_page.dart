import '../../../../core/application/config.dart';
import '../../../../core/presentation/ui.dart';
import '../../../pets/application/pets_api.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../application/lost_api.dart';
import '../../domain/lost.dart';

/// The owner's side of a lost pet: raising the alert, then what people saw.
class ReportPage extends StatelessWidget {
  const ReportPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    PetsApi.one(id),
    beside: [LostApi.mine(id)],
    builder: (context, pet) => LoadPage(
      LostApi.mine(id),
      builder: (context, alert) => UiPage(
        children: [
          UiHead(
            context.t(alert == null ? 'report.title' : 'report.open_title', {'name': pet.name}),
            sub: alert == null ? context.t('report.sub') : null,
            back: PetSheet.home(id),
            lead: const UiWell('siren', size: 56, tone: Tone.red),
          ),
          if (alert == null) UiPanel(children: [_Report(pet)]) else _Alert(alert),
        ],
      ),
    ),
  );
}

/// Two steps, because the owner is in a hurry: where and when, then what helps.
class _Report extends StatelessWidget {
  const _Report(this.pet);

  final Pet pet;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiForm(
      to: (_) => LostApi.report(pet.id),
      initial: {'last_seen_at': Calendar.minute(), ...Address.fields(pet.address), 'notes': '', 'reward': ''},
      required: const {'last_seen_at', 'governorate_id', 'location'},
      shape: (values) => {...values, 'last_seen_at': Calendar.moment(values.maybe('last_seen_at'))},
      ask: (_) => Question(t('report.ask', {'name': pet.name}), body: t('report.ask_body'), yes: t('report.yes'), icon: 'siren', tone: Tone.red),
      send: t('report.publish'),
      sendIcon: 'siren',
      tone: ButtonTone.red,
      onSaved: (_, _) {},
      steps: [
        FormStep(
          label: t('report.step_where'),
          icon: 'map-pin',
          names: const {'last_seen_at', 'governorate_id', 'city_id', 'location'},
          fields: (_) => [
            UiDate(name: 'last_seen_at', kind: DateKind.minute, icon: 'clock', max: Calendar.minute(), label: t('lost.last_seen')),
            UiPlace(pin: true, pinLabel: t('report.where')),
          ],
        ),
        FormStep(
          label: t('report.step_more'),
          icon: 'notebook-pen',
          names: const {},
          fields: (_) => [
            UiText(name: 'notes', rows: 3, length: 1000, label: t('report.notes'), placeholder: t('report.notes_hint')),
            UiText(name: 'reward', icon: 'gift', length: 120, label: t('lost.reward')),
            UiNotice(icon: 'phone', title: t(pet.privacy.flag('lost_show_phone') ? 'report.phone_shown' : 'report.phone_hidden')),
          ],
        ),
      ],
    );
  }
}

/// An open alert: how to end it, and every place the pet was seen.
class _Alert extends StatelessWidget {
  const _Alert(this.alert);

  final LostAlert alert;

  void _end(BuildContext context, String outcome) {
    final t = context.t;
    final found = outcome == 'found';
    context.kernel.act(
      Verb.post,
      LostApi.resolve(alert.id),
      body: {'outcome': outcome},
      ask: Question(
        t('report.${outcome}_ask', {'name': alert.pet.name}),
        body: t('report.${outcome}_body'),
        yes: t('report.${outcome}_yes'),
        icon: found ? 'heart-handshake' : 'ban',
        tone: found ? Tone.mint : Tone.brand,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final start = alert.address.location;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        UiButton(t('report.found'), icon: 'heart-handshake', tone: ButtonTone.mint, size: ButtonSize.lg, wide: true, onTap: () => _end(context, 'found')),
        UiWrap([
          UiButton(t('common.share'), icon: 'share-2', onTap: () => context.kernel.device.share(Config.link('/lost/${alert.id}'))),
          UiButton(t('report.cancel'), icon: 'ban', tone: ButtonTone.line, onTap: () => _end(context, 'cancelled')),
        ]),
        UiPanel(
          children: [
            UiFacts([
              (label: t('lost.last_seen'), value: show.time(alert.lastSeenAt), icon: 'clock'),
              (label: t('lost.where'), value: show.area(alert.address), icon: 'map-pin'),
              (label: t('report.radius'), value: t('unit.km', {'n': alert.radius}), icon: 'radar'),
              (label: t('report.notified'), value: '${alert.notified}', icon: 'bell'),
            ]),
          ],
        ),
        UiPanel(
          title: t('report.sightings'),
          icon: 'eye',
          children: [
            if (alert.sightings.isEmpty)
              UiEmpty(icon: 'eye', title: t('report.no_sightings'), body: t('report.no_sightings_body'))
            else
              lines(alert.sightings, (row) => _sighting(context, row)),
          ],
        ),
        if (start != null || alert.sightings.isNotEmpty)
          UiMap(
            pins: [
              if (start != null) (at: start, label: t('lost.last_seen'), tone: Tone.red, to: null),
              for (final row in alert.sightings) (at: row.location, label: show.time(row.seenAt), tone: Tone.brand, to: null),
            ],
          ),
      ],
    );
  }

  Widget _sighting(BuildContext context, Sighting row) {
    final t = context.t;
    final scanned = row.source == 'scan';
    return UiRow(
      icon: scanned ? 'qr-code' : 'eye',
      title: row.note ?? t(scanned ? 'report.scanned' : 'report.seen'),
      sub: context.show.ago(row.seenAt),
      actions: [
        if (row.photos.isNotEmpty) UiPapers(row.photos, label: t('report.photo')),
        if (row.phone != null) UiButton(t('common.call'), icon: 'phone', size: ButtonSize.sm, to: Calls.phone(row.phone!)),
        UiButton(t('common.map'), icon: 'map-pin', tone: ButtonTone.soft, size: ButtonSize.sm, to: Calls.spot(row.location.lat, row.location.lng)),
      ],
    );
  }
}
