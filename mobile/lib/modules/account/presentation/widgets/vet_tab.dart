import '../../../../core/presentation/ui.dart';
import '../../../directory/domain/directory.dart';
import '../../../directory/presentation/widgets/review_state.dart';
import '../../application/account_api.dart';

/// Applying for the vet role, and the vet's public profile after approval.
class VetTab extends StatelessWidget {
  const VetTab({super.key});

  @override
  Widget build(BuildContext context) => Load(AccountApi.vet, fresh: true, builder: (context, vet, _) => _form(context, vet));

  Widget _form(BuildContext context, Vet? vet) {
    final t = context.t;
    final review = vet?.review;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        if (review == null) UiHint(t('vet_profile.intro'), icon: 'stethoscope') else ReviewState(review),
        UiForm(
          key: ValueKey(vet?.id),
          to: (_) => AccountApi.vet,
          verb: Verb.put,
          initial: {
            'specialty_id': vet?.specialty?.id,
            'license_number': review?.licenseNumber ?? '',
            'license_id': review?.license?.id,
            'phone': vet?.phone ?? '',
            'experience_years': vet?.experience,
            'about': vet?.about ?? '',
            ...Address.fields(vet?.address),
          },
          required: const {'license_number', 'governorate_id'},
          ask: (_) => Question(t(vet == null ? 'vet_profile.apply_ask' : 'vet_profile.save_ask'), body: t('vet_profile.ask_body'), yes: t('common.yes_send'), icon: 'stethoscope'),
          send: t(vet == null ? 'vet_profile.apply' : 'common.save'),
          sendIcon: 'send',
          onSaved: (_, _) {},
          builder: (context, _) => [
            UiText(name: 'license_number', icon: 'badge-check', length: 60, label: t('vet_profile.license')),
            UiSelect(name: 'specialty_id', list: 'specialties', icon: 'stethoscope', label: t('filters.specialty')),
            UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', label: t('vet_profile.phone')),
            UiText(name: 'experience_years', kind: TextKind.whole, icon: 'star', label: t('vet_profile.years')),
            UiText(name: 'about', rows: 3, length: 1000, label: t('profile.about')),
            UiPhoto(name: 'license_id', collection: 'license', icon: 'file-badge', current: review?.license, label: t('vet_profile.license_photo')),
            const UiPlace(pin: true),
          ],
        ),
      ],
    );
  }
}
