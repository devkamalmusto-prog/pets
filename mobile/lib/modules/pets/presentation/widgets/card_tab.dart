import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';

/// What others see, the pet's state, and the steps that change who it belongs to.
class CardTab extends StatelessWidget {
  const CardTab(this.pet, {super.key});

  final Pet pet;

  static const _states = ['active', 'for_adoption', 'traveling', 'memorial'];
  static const _shown = {
    'show_owner': 'user',
    'show_area': 'map-pin',
    'show_health': 'syringe',
    'show_phone': 'phone',
    'show_family': 'network',
    'lost_show_phone': 'siren',
    'lost_show_health': 'shield-alert',
  };

  void _setStatus(BuildContext context, Object? status) {
    if (status == null || status == pet.status) return;
    final t = context.t;
    context.kernel.act(
      Verb.patch,
      PetsApi.status(pet.id),
      body: {'status': status},
      ask: Question(
        t('owner.card.status_ask', {'status': t('pet.status.$status')}),
        body: t('owner.card.status_body.$status'),
        yes: t('common.yes_save'),
        icon: Looks.pet[status]!.icon,
      ),
    );
  }

  void _setPrivacy(BuildContext context, String key, {required bool on}) => context.kernel.act(
    Verb.patch,
    PetsApi.privacy(pet.id),
    body: {key: on},
    ask: Question(
      context.t(on ? 'owner.card.show_ask' : 'owner.card.hide_ask', {'what': context.t('owner.privacy.$key')}),
      yes: context.t('common.yes_save'),
      icon: on ? 'eye' : 'eye-off',
    ),
  );

  Future<void> _remove(BuildContext context) async {
    final t = context.t;
    final done = await context.kernel.act(
      Verb.delete,
      PetsApi.one(pet.id),
      ask: Question(t('owner.delete_ask', {'name': pet.name}), body: t('owner.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
    );
    if (done != null && context.mounted) context.leave('/app/pets');
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        UiText(
          icon: 'lock',
          kind: TextKind.link,
          locked: true,
          label: t('owner.card.link'),
          hint: t('owner.card.link_hint'),
          value: pet.link.replaceFirst(RegExp('^https?://'), ''),
        ),
        UiWrap([
          UiButton(t('pet.open_card'), icon: 'id-card', to: '/pets/${pet.slug}'),
          UiButton(t('common.share'), icon: 'share-2', tone: ButtonTone.soft, onTap: () => context.kernel.device.share(pet.link)),
          UiButton(t('tag.title'), icon: 'qr-code', tone: ButtonTone.soft, to: '/app/pets/${pet.id}/qr'),
        ]),
        if (_states.contains(pet.status))
          UiChoice(
            columns: 2,
            small: true,
            label: t('owner.card.status'),
            value: pet.status,
            choices: choicesOf({for (final state in _states) state: Looks.pet[state]!.icon}, (state) => t('pet.status.$state')),
            onChanged: (now) => _setStatus(context, now),
          ),
        UiHeading(t('owner.card.privacy'), icon: 'eye'),
        for (final MapEntry(:key, :value) in _shown.entries)
          UiToggle(
            icon: value,
            label: t('owner.privacy.$key'),
            value: pet.privacy.flag(key),
            onChanged: (on) => _setPrivacy(context, key, on: on),
          ),
        UiWrap([
          UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.line, to: '/app/pets/${pet.id}/edit'),
          UiButton(t('owner.transfer.title'), icon: 'arrow-left-right', tone: ButtonTone.line, to: '/app/pets/${pet.id}/transfer'),
          UiButton(t('common.delete'), icon: 'trash-2', tone: ButtonTone.line, onTap: () => _remove(context)),
        ]),
      ],
    );
  }
}
