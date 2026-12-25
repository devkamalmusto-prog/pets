import '../../../../core/presentation/ui.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';

/// The doctors who know the pet.
class DoctorList extends StatelessWidget {
  const DoctorList(this.care, {super.key, required this.base});

  final CareApi care;
  final String base;

  void _remove(BuildContext context, Doctor doctor) => context.kernel.act(
    Verb.delete,
    care.doctor(doctor.id),
    ask: Question(
      context.t('doctors.delete_ask', {'name': doctor.name}),
      body: context.t('doctors.delete_body'),
      yes: context.t('common.yes_delete'),
      icon: 'trash-2',
      tone: Tone.red,
    ),
  );

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([
          UiButton(t('doctors.add'), icon: 'plus', to: '$base/doctors/new'),
          UiButton(t('doctors.find'), icon: 'search', tone: ButtonTone.soft, to: '/vets'),
        ]),
        Load(
          care.doctors,
          builder: (context, doctors, _) => doctors.isEmpty
              ? UiEmpty(icon: 'stethoscope', title: t('doctors.none'), body: t('doctors.none_body'))
              : lines(
                  doctors,
                  (doctor) => UiRow(
                    lead: UiWell('stethoscope', size: 60, tone: doctor.isPrimary ? Tone.mint : Tone.brand),
                    title: doctor.name,
                    sub: show.dots([doctor.clinic, if (doctor.visits > 0) t('doctors.visits', const {}, doctor.visits)]),
                    when: doctor.lastVisitOn == null ? null : t('doctors.last', {'date': show.date(doctor.lastVisitOn, short: true)}),
                    state: doctor.isPrimary ? UiTag(t('doctors.primary'), icon: 'star', tone: TagTone.mint) : null,
                    actions: [
                      if (doctor.phone != null) UiButton(t('common.call'), icon: 'phone', size: ButtonSize.sm, to: Calls.phone(doctor.phone!)),
                      if (doctor.vetSlug != null) UiButton.icon('user', label: t('directory.open'), tone: ButtonTone.soft, size: ButtonSize.sm, to: '/vets/${doctor.vetSlug}'),
                      UiButton.icon('pencil', label: t('common.edit'), size: ButtonSize.sm, to: '$base/doctors/${doctor.id}'),
                      UiButton.icon('trash-2', label: t('common.delete'), size: ButtonSize.sm, onTap: () => _remove(context, doctor)),
                    ],
                  ),
                ),
        ),
      ],
    );
  }
}
