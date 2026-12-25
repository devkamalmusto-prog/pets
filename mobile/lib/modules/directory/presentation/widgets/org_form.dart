import '../../../../core/presentation/ui.dart';
import '../../application/directory_api.dart';
import '../../domain/directory.dart';

/// Registering takes three steps. Editing shows the same fields without the kind and the first address.
class OrgForm extends StatelessWidget {
  const OrgForm({super.key, this.organization, required this.onSaved});

  final Organization? organization;
  final void Function(Organization saved) onSaved;

  static const _licensed = {'clinic', 'pharmacy'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final one = organization;
    final review = one?.review;
    final values = {
      'name': one?.name ?? '',
      'about': one?.about ?? '',
      'phone': one?.phone ?? '',
      'whatsapp': one?.whatsapp ?? '',
      'email': one?.email ?? '',
      'website': one?.website ?? '',
      'license_number': review?.licenseNumber ?? '',
      'license_id': review?.license?.id,
      'logo_id': one?.logo?.id,
      'cover_id': one?.cover?.id,
      'services': one?.services ?? const <String>[],
      'is_emergency': one?.isEmergency ?? false,
    };
    return UiForm(
      to: (_) => one == null ? OrgApi.create : OrgApi.one(one.id),
      verb: one == null ? Verb.post : Verb.patch,
      initial: one == null ? {'kind': null, ...values, ...Address.fields(null)} : values,
      required: one == null ? const {'kind', 'name', 'phone', 'governorate_id'} : const {'name', 'phone'},
      ask: (form) => Question(
        t(one == null ? 'org.create_ask' : 'org.save_ask', {'name': form.text('name')}),
        body: t(one == null ? 'org.create_body' : 'org.save_body'),
        yes: t(one == null ? 'common.yes_send' : 'common.yes_save'),
        icon: 'building-2',
      ),
      send: t(one == null ? 'common.send' : 'common.save'),
      sendIcon: one == null ? 'send' : 'check',
      onSaved: (envelope, _) => onSaved(envelope.need('data', Organization.new)),
      builder: one == null ? null : (context, form) => [..._who(context, form), ..._reach(context), ..._proof(context)],
      steps: one != null
          ? null
          : [
              FormStep(label: t('org.step_who'), icon: 'building-2', names: const {'kind', 'name', 'logo_id'}, fields: (form) => _who(context, form)),
              FormStep(
                label: t('org.step_reach'),
                icon: 'phone',
                names: const {'phone', 'whatsapp', 'email', 'website', 'governorate_id', 'city_id'},
                fields: (_) => [..._reach(context), const UiPlace(pin: true)],
              ),
              FormStep(label: t('org.step_proof'), icon: 'badge-check', names: const {'license_number', 'license_id', 'services'}, fields: (_) => _proof(context)),
            ],
    );
  }

  List<Widget> _who(BuildContext context, FormController form) {
    final t = context.t;
    final one = organization;
    return [
      if (one == null)
        UiChoice(
          name: 'kind',
          columns: 2,
          label: t('org.kind'),
          choices: choicesOf(Looks.organizations, (kind) => t('directory.kind.$kind')),
          onChanged: (kind) => form.require('license_number', on: _licensed.contains(kind)),
        ),
      UiText(name: 'name', icon: 'building-2', length: 120, label: t('org.name')),
      if (one != null) UiText(icon: 'lock', kind: TextKind.link, locked: true, value: one.slug, label: t('org.slug'), hint: t('org.slug_hint')),
      UiPhoto(name: 'logo_id', collection: 'organization', current: one?.logo, label: t('org.logo')),
      UiPhoto(name: 'cover_id', collection: 'organization', icon: 'image', wide: true, current: one?.cover, label: t('org.cover')),
      UiText(name: 'about', rows: 3, length: 1500, label: t('profile.about')),
    ];
  }

  List<Widget> _reach(BuildContext context) {
    final t = context.t;
    return [
      UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', label: t('org.phone')),
      UiText(name: 'whatsapp', kind: TextKind.phone, icon: 'message-circle', label: t('profile.whatsapp')),
      UiText(name: 'email', kind: TextKind.email, icon: 'mail', label: t('org.email')),
      UiText(name: 'website', kind: TextKind.link, icon: 'globe', label: t('profile.website'), placeholder: 'https://'),
    ];
  }

  List<Widget> _proof(BuildContext context) {
    final t = context.t;
    final one = organization;
    return [
      UiText(name: 'license_number', icon: 'badge-check', length: 60, label: t('org.license'), hint: one == null ? null : t('org.license_hint')),
      UiSelect(name: 'services', list: 'services', many: true, icon: 'list-checks', label: t('org.services')),
      UiPhoto(name: 'license_id', collection: 'license', icon: 'file-badge', current: one?.review.license, label: t('org.license_photo')),
      UiToggle(name: 'is_emergency', icon: 'ambulance', label: t('org.emergency')),
    ];
  }
}
