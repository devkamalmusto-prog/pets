import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/domain/seen_code.dart';
import '../../../pets/presentation/widgets/code_reader.dart';
import '../../../pets/presentation/widgets/pet_passport.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import '../widgets/medicine_form.dart';
import '../widgets/medicine_list.dart';
import '../widgets/record_form.dart';
import '../widgets/record_line.dart';
import '../widgets/record_view.dart';
import '../widgets/vet_sheet.dart';
import '../widgets/visit_form.dart';
import '../widgets/visit_list.dart';
import 'care_forms.dart' show fresh;

/// The vet's first page: open files, booked visits and vaccines that fall due.
class VetHomePage extends StatelessWidget {
  const VetHomePage({super.key, this.tab});

  final String? tab;

  Widget _face(PetSummary? pet) => UiAvatar(media: pet?.photo, icon: pet?.species.icon ?? 'paw-print', size: 56);

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return UiPage(
      children: [
        UiHead(
          t('nav.vet_area'),
          icon: 'stethoscope',
          actions: [UiButton(t('vet.open_file'), icon: 'key-round', size: ButtonSize.lg, to: '/vet/open')],
        ),
        Load(
          VetApi.dashboard,
          live: const ['notice'],
          builder: (context, data, _) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 16,
            children: [
              UiTotals([
                (icon: 'paw-print', label: t('vet.patients'), value: show.number(data.patients), to: null, alert: false),
                (icon: 'shield-check', label: t('vet.sealed_month'), value: show.number(data.sealedThisMonth), to: null, alert: false),
                (icon: 'syringe', label: t('vet.sealed_total'), value: show.number(data.sealedTotal), to: null, alert: false),
              ]),
              UiTabbed(
                open: tab,
                tabs: [
                  _tab(
                    context,
                    'open',
                    'key-round',
                    data.open,
                    (file) => UiRow(
                      title: file.pet.name,
                      sub: file.pet.kind,
                      when: t('vet.until', {'time': show.time(file.expiresAt)}),
                      lead: _face(file.pet),
                      to: '/vet/pets/${file.pet.id}',
                      warm: VetApi.pet(file.pet.id),
                    ),
                    body: t('vet.no_open_body'),
                  ),
                  _tab(
                    context,
                    'appointments',
                    'calendar-check',
                    data.appointments,
                    (visit) => UiRow(
                      title: visit.pet?.name ?? '',
                      sub: show.dots([visit.title, t('record.kinds.${visit.kind}')]),
                      when: show.time(visit.startsAt),
                      lead: _face(visit.pet),
                      state: VisitTag(visit),
                    ),
                  ),
                  _tab(
                    context,
                    'upcoming',
                    'calendar-clock',
                    data.upcoming,
                    (due) => UiRow(title: due.pet?.name ?? '', sub: due.title, when: show.date(due.dueOn), lead: _face(due.pet)),
                  ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  TabView _tab<T>(BuildContext context, String key, String icon, List<T> rows, Widget Function(T row) line, {String? body}) => (
    key: key,
    label: context.t('vet.$key'),
    icon: icon,
    count: rows.length,
    children: (_) => [rows.isEmpty ? UiEmpty(icon: icon, title: context.t('vet.no_$key'), body: body) : lines(rows, line)],
  );
}

/// Opening a file at a visit: the code of the card, and the number the owner reads out.
class VetOpenPage extends StatelessWidget {
  const VetOpenPage({super.key, this.code});

  final String? code;

  /// The tag on the collar holds the code of the card. The owner's number is still asked for.
  Future<void> _scan(BuildContext context, FormController form) async {
    final page = await readCode(context, byHand: false);
    final seen = page == null ? null : SeenCode.card(page);
    if (seen != null) return form.change('code', seen);
    if (page != null && context.mounted) context.kernel.voice.say(context.t('phone.scan_other'), bad: true);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('vet.open_file'), sub: t('vet.open_sub'), icon: 'key-round'),
        UiPanel(
          children: [
            UiForm(
              to: (_) => VetApi.open,
              initial: {'code': code ?? '', 'pin': ''},
              required: const {'code', 'pin'},
              send: t('vet.open_file'),
              sendIcon: 'key-round',
              onSaved: (envelope, _) => context.open('/vet/pets/${envelope.need('data', OpenFile.new).petId}'),
              builder: (context, form) => [
                UiButton(t('phone.scan'), icon: 'scan-line', size: ButtonSize.lg, wide: true, tone: ButtonTone.mint, onTap: () => _scan(context, form)),
                UiText(name: 'code', kind: TextKind.code, icon: 'qr-code', length: 8, label: t('pet.code'), hint: t('vet.code_hint')),
                UiText(name: 'pin', last: true, kind: TextKind.code, icon: 'key-round', length: 6, label: t('vet.pin'), hint: t('vet.pin_hint')),
              ],
            ),
          ],
        ),
      ],
    );
  }
}

/// The open file of a pet: its records, visits and medicines, and what the vet does now.
class VetPetPage extends StatelessWidget {
  const VetPetPage(this.id, {super.key, this.tab});

  final String id;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(VetApi.pet(id), beside: [CareApi(Door.vet, id).records], shut: const ClosedFile(), builder: _page);

  Widget _page(BuildContext context, PetCard pet) {
    final (t, show) = (context.t, context.show);
    final care = CareApi(Door.vet, id);
    final base = '/vet/pets/$id';
    final weight = pet.weight == null ? null : show.weight(pet.weight);
    return UiPage(
      children: [
        UiHead(pet.name, back: '/vet', icon: pet.species.icon),
        PetPassport(
          pet,
          facts: [(label: t('pet.weight'), value: weight, ltr: false)],
          child: PetStrip(
            icon: pet.allergies == null ? 'stethoscope' : 'triangle-alert',
            title: pet.allergies == null ? t('vet.visit_open') : t('vet.allergic', {'to': pet.allergies}),
            sub: pet.owner == null ? null : t('vet.owner', {'name': pet.owner!.name}),
          ),
        ),
        UiGrid(
          columns: 2,
          children: [
            UiDoor(icon: 'shield-check', label: t('vet.seal_new'), to: '$base/records/new'),
            UiDoor(icon: 'calendar-plus', label: t('visit.next'), to: '$base/visits/new'),
            UiDoor(icon: 'pill', label: t('medicine.new'), to: '$base/medicines/new'),
            if (!pet.isAgeVerified) UiDoor(icon: 'cake', label: t('vet.confirm_age'), to: '$base/age'),
          ],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            (key: 'records', label: t('vet.records'), icon: 'syringe', count: 0, children: (_) => [_records(context, care, base)]),
            (key: 'visits', label: t('vet.visits'), icon: 'calendar-clock', count: 0, children: (_) => [VisitList(care, base: base)]),
            (key: 'medicines', label: t('vet.medicines'), icon: 'pill', count: 0, children: (_) => [MedicineList(care, base: base)]),
            (
              key: 'about',
              label: t('vet.about'),
              icon: 'id-card',
              count: 0,
              children: (_) => [
                UiFacts([
                  (label: t('pet.weight'), value: weight, icon: 'weight'),
                  (label: t('vet.chip'), value: pet.microchip == null ? null : Format.ltr(pet.microchip!), icon: 'scan-line'),
                  (label: t('vet.blood'), value: pet.blood == null ? null : Format.ltr(pet.blood!), icon: 'droplet'),
                  (label: t('pet.allergies'), value: pet.allergies, icon: 'wheat-off'),
                  (label: t('pet.chronic'), value: pet.chronic, icon: 'activity'),
                  (label: t('pet.food'), value: pet.diet, icon: 'bone'),
                  (label: t('pet.temperament'), value: pet.temperament, icon: 'smile'),
                  (label: t('pet.marks'), value: pet.marks, icon: 'fingerprint-pattern'),
                  (label: t('vet.emergency'), value: pet.emergency, icon: 'shield-alert'),
                ]),
              ],
            ),
          ],
        ),
      ],
    );
  }

  Widget _records(BuildContext context, CareApi care, String base) => Listing(
    care.records,
    query: const {'per_page': 8},
    icon: 'syringe',
    empty: context.t('record.none'),
    builder: (context, rows) => lines(rows, (record) => RecordLine(record, to: '$base/records/${record.id}')),
  );
}

/// The vet writes and seals. It can finish a visit, or correct an earlier sealed record.
class VetNewRecordPage extends StatelessWidget {
  const VetNewRecordPage(this.id, {super.key, this.visit, this.amends});

  final String id;
  final String? visit;
  final String? amends;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.vet, id);
    Widget form(PetCard pet, {MedicalRecord? amends, RecordStart? start}) =>
        RecordForm(care, speciesId: pet.species.id, amends: amends, start: start, onSaved: () => context.leave(VetSheet.home(id, 'records')));
    return VetSheet(
      id,
      tab: 'records',
      title: context.t(amends == null ? 'vet.seal_new' : 'record.amend'),
      beside: [if (visit != null) care.appointment(visit!), if (amends != null) care.record(amends!)],
      children: (context, pet) => [
        if (amends != null)
          Load(care.record(amends!), builder: (_, record, _) => form(pet, amends: record))
        else if (visit != null)
          Load(care.appointment(visit!), builder: (_, booked, _) => form(pet, start: (kind: booked.kind, title: booked.title, protocolId: null, visitId: visit)))
        else
          form(pet),
      ],
    );
  }
}

class VetRecordPage extends StatelessWidget {
  const VetRecordPage(this.id, this.record, {super.key});

  final String id;
  final String record;

  @override
  Widget build(BuildContext context) => LoadPage(
    CareApi(Door.vet, id).record(record),
    shut: const ClosedFile(),
    builder: (context, one) => UiSheet(
      icon: one.icon,
      back: VetSheet.home(id, 'records'),
      title: one.title,
      sub: context.t('record.kinds.${one.kind}'),
      children: [
        RecordView(one),
        if (one.sealed) UiButton(context.t('record.amend'), icon: 'pencil', tone: ButtonTone.soft, wide: true, to: '/vet/pets/$id/records/new?amends=${one.id}'),
      ],
    ),
  );
}

class VetVisitPage extends StatelessWidget {
  const VetVisitPage(this.id, this.visit, {super.key});

  final String id;
  final String visit;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.vet, id);
    void leave() => context.leave(VetSheet.home(id, 'visits'));
    return VetSheet(
      id,
      tab: 'visits',
      title: context.t(visit == fresh ? 'visit.next' : 'visit.edit'),
      children: (_, _) => [
        visit == fresh
            ? VisitForm(care, onSaved: leave)
            : Load(
                care.appointment(visit),
                fresh: true,
                builder: (_, one, _) => VisitForm(care, visit: one, onSaved: leave),
              ),
      ],
    );
  }
}

class VetMedicinePage extends StatelessWidget {
  const VetMedicinePage(this.id, this.medicine, {super.key});

  final String id;
  final String medicine;

  @override
  Widget build(BuildContext context) {
    final care = CareApi(Door.vet, id);
    void leave() => context.leave(VetSheet.home(id, 'medicines'));
    return VetSheet(
      id,
      tab: 'medicines',
      title: context.t(medicine == fresh ? 'medicine.new' : 'medicine.edit'),
      children: (_, _) => [
        medicine == fresh
            ? MedicineForm(care, onSaved: leave)
            : Load(
                care.medicine(medicine),
                fresh: true,
                builder: (_, one, _) => MedicineForm(care, medicine: one, onSaved: leave),
              ),
      ],
    );
  }
}

/// The vet's word on the age. Afterwards the owner cannot change the date.
class VetAgePage extends StatelessWidget {
  const VetAgePage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return VetSheet(
      id,
      title: t('vet.confirm_age'),
      children: (context, pet) => [
        UiForm(
          to: (_) => VetApi.confirmAge(id),
          initial: {'birth_date': pet.birthDate ?? '', 'is_birth_estimated': pet.isBirthEstimated},
          required: const {'birth_date'},
          ask: (form) => Question(
            t('vet.age_ask', {'name': pet.name, 'age': show.age(form.text('birth_date'), estimated: form['is_birth_estimated'] == true)}),
            body: t('vet.age_body'),
            yes: t('record.seal_yes'),
            icon: 'shield-check',
          ),
          send: t('vet.confirm_age'),
          sendIcon: 'shield-check',
          onSaved: (_, _) => context.leave(VetSheet.home(id)),
          builder: (context, _) => [
            UiDate(name: 'birth_date', icon: 'cake', max: Calendar.day(), label: t('vet.birth')),
            UiToggle(name: 'is_birth_estimated', icon: 'circle-help', label: t('vet.estimated')),
          ],
        ),
      ],
    );
  }
}
