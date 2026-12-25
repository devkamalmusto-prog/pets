import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/pet_tile.dart';
import '../../application/clinic_api.dart';
import '../widgets/bill_paper.dart';
import '../widgets/booking_row.dart';
import '../widgets/desk_page.dart';
import 'desk_bookings_pages.dart' show DeskMessage;

/// Every pet that visited the practice.
class DeskPatientsPage extends StatelessWidget {
  const DeskPatientsPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return DeskPage(
      id,
      title: t('desk.patients'),
      icon: 'paw-print',
      children: (_, _) => [
        Filtered(
          const ['q'],
          placeholder: t('desk.search_patient'),
          builder: (context, query) => Listing(
            DeskApi(id).patients,
            query: {...query, 'per_page': 18},
            icon: 'paw-print',
            empty: t('desk.no_patients'),
            body: t('desk.no_patients_body'),
            waiting: const UiSkeleton(tall: true),
            builder: (context, rows) => cards(rows, (pet) => PetTile(pet, to: '/desk/$id/patients/${pet.id}')),
          ),
        ),
      ],
    );
  }
}

/// One patient: its visits here, what was written in its file here, and its bills.
class DeskPatientPage extends StatelessWidget {
  const DeskPatientPage(this.id, this.pet, {super.key, this.tab});

  final String id;
  final String pet;
  final String? tab;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final api = DeskApi(id);
    return DeskPage(
      id,
      title: t('desk.patient'),
      icon: 'paw-print',
      back: '/desk/$id/patients',
      bare: true,
      beside: [api.patient(pet)],
      children: (context, desk) => [
        Load(
          api.patient(pet),
          waiting: const UiSkeleton(rows: 4),
          builder: (context, row, _) {
            final (one, client) = (row.pet, row.client);
            Widget list<T>(List<T> rows, String icon, String empty, Widget Function(T row) line, [String? body]) =>
                rows.isEmpty ? UiEmpty(icon: icon, title: t(empty), body: body) : lines(rows, line);
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 14,
              children: [
                UiPanel(
                  children: [
                    UiRow(
                      title: one.name,
                      sub: one.kind,
                      lead: UiAvatar(media: one.photo, icon: one.species.icon, size: 84, ring: Shade.mint),
                    ),
                    UiFacts([
                      (label: t('pet.age'), value: show.age(one.birthDate), icon: 'cake'),
                      (label: t('pet.code'), value: Format.ltr(row.code), icon: 'qr-code'),
                      (label: t('bill.client'), value: client?.name, icon: 'user'),
                    ]),
                    UiWrap([
                      UiButton(t('desk.write'), icon: 'calendar-plus', to: '/desk/$id/bookings/new?code=${row.code}'),
                      if (client != null && desk.mayWrite) DeskMessage(desk, client),
                      if (client?.phone != null) UiButton(t('common.call'), icon: 'phone', tone: ButtonTone.line, to: Calls.phone(client!.phone!)),
                      UiButton(t('pet.open_card'), icon: 'id-card', tone: ButtonTone.line, to: '/pets/${one.slug}'),
                    ]),
                  ],
                ),
                UiTabbed(
                  open: tab,
                  tabs: [
                    (
                      key: 'visits',
                      label: t('desk.patient_tabs.visits'),
                      icon: 'calendar-check',
                      count: 0,
                      children: (_) => [list(row.bookings, 'calendar-check', 'desk.none_past', (one) => DeskBookingRow(one, desk: id, steps: false))],
                    ),
                    (
                      key: 'records',
                      label: t('desk.patient_tabs.records'),
                      icon: 'syringe',
                      count: 0,
                      children: (_) => [
                        list(
                          row.records,
                          'syringe',
                          'desk.no_records',
                          (record) => UiRow(
                            icon: record.icon,
                            title: record.title,
                            sub: record.diagnosis ?? t('record.kinds.${record.kind}'),
                            when: show.date(record.recordedOn),
                            to: record.rx,
                            state: record.nextDueOn == null ? null : UiTag(show.date(record.nextDueOn, short: true), icon: 'calendar-clock'),
                          ),
                          t('desk.no_records_body'),
                        ),
                      ],
                    ),
                    (
                      key: 'bills',
                      label: t('desk.patient_tabs.bills'),
                      icon: 'receipt',
                      count: 0,
                      children: (_) => [list(row.bills, 'receipt', 'booking.none_bills', (bill) => BillRow(bill, desk: true, to: '/desk/$id/bills/${bill.id}'))],
                    ),
                  ],
                ),
              ],
            );
          },
        ),
      ],
    );
  }
}
