import '../../../../core/presentation/ui.dart';
import '../../application/account_api.dart';

/// Name, picture, area and who to call in their place.
class DetailsTab extends StatelessWidget {
  const DetailsTab({super.key});

  @override
  Widget build(BuildContext context) {
    final (t, session) = (context.t, context.kernel.session);
    final me = session.me!;
    return UiForm(
      to: (_) => AccountApi.me,
      verb: Verb.patch,
      initial: {
        'name': me.name,
        'bio': me.bio ?? '',
        'avatar_id': me.avatar?.id,
        'emergency_contact_name': me.emergencyName ?? '',
        'emergency_contact_phone': me.emergencyPhone ?? '',
        ...Address.fields(me.address),
      },
      required: const {'name'},
      ask: (_) => Question(t('account.save_ask'), yes: t('common.yes_save'), icon: 'user'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (envelope, _) => session.update(AccountApi.me.read(envelope['data'])),
      builder: (context, _) => [
        UiPhoto(name: 'avatar_id', collection: 'avatar', current: me.avatar, label: t('account.photo')),
        UiText(name: 'name', icon: 'user', length: 80, autofill: const [AutofillHints.name], label: t('account.name')),
        UiText(name: 'bio', rows: 3, length: 300, label: t('account.bio')),
        UiText(name: 'emergency_contact_name', icon: 'heart-handshake', length: 80, label: t('account.contact_name')),
        UiText(name: 'emergency_contact_phone', kind: TextKind.phone, icon: 'phone', label: t('account.contact_phone')),
        const UiPlace(),
      ],
    );
  }
}
