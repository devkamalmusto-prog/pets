import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../application/care_api.dart';
import '../widgets/due_rows.dart';
import '../widgets/medicine_card.dart';
import '../widgets/visit_list.dart';

/// Everything that waits for any of the person's pets, in one place.
class AgendaPage extends StatelessWidget {
  const AgendaPage({super.key, this.tab});

  final String? tab;

  Widget _face(PetSummary? pet, String id, [String? tab]) => UiTap(
    to: '/app/pets/$id${tab == null ? '' : '?tab=$tab'}',
    radius: 28,
    color: Shade.clear,
    child: UiAvatar(media: pet?.photo, name: pet?.name, icon: pet?.species.icon ?? 'paw-print', size: 56),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPage(
      children: [
        UiHead(t('nav.agenda'), sub: t('agenda.sub'), icon: 'calendar-days'),
        Load(
          CareApi.agenda,
          beside: [CareApi.reminders],
          waiting: const UiPanel(children: [UiSkeleton(rows: 4)]),
          builder: (context, agenda, _) => Load(
            CareApi.reminders,
            waiting: const UiPanel(children: [UiSkeleton(rows: 4)]),
            builder: (context, reminders, _) => UiTabbed(
              open: tab,
              tabs: [
                (
                  key: 'visits',
                  label: t('agenda.visits'),
                  icon: 'calendar-clock',
                  count: agenda.appointments.length,
                  children: (context) => [
                    if (agenda.appointments.isEmpty) UiEmpty(icon: 'calendar-check', title: t('visit.none'), body: t('agenda.none_body')),
                    lines(
                      agenda.appointments,
                      (row) => UiRow(
                        lead: _face(row.pet, row.petId),
                        title: '${row.pet?.name}: ${row.title}',
                        sub: visitLine(context, row),
                        when: context.show.time(row.startsAt),
                        state: VisitTag(row),
                        actions: [UiButton(t('visit.finish'), icon: 'check', tone: ButtonTone.mint, size: ButtonSize.sm, to: '/app/pets/${row.petId}/records/new?visit=${row.id}')],
                      ),
                    ),
                  ],
                ),
                (
                  key: 'medicines',
                  label: t('agenda.medicines'),
                  icon: 'pill',
                  count: agenda.medicines.length,
                  children: (_) => [
                    if (agenda.medicines.isEmpty) UiEmpty(icon: 'pill', title: t('medicine.none'), body: t('agenda.none_body')),
                    cards(agenda.medicines, (row) => MedicineCard(row, door: Door.owner, lead: _face(row.pet, row.petId, 'medicines'))),
                  ],
                ),
                (key: 'routines', label: t('agenda.routines'), icon: 'syringe', count: DueRows.near(reminders), children: (_) => [DueRows(reminders)]),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
