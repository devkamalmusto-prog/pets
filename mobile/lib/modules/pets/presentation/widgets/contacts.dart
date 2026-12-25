import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../domain/pet.dart';

/// Who to reach about a lost pet, as large as a hurry needs: names, numbers, WhatsApp and a message.
class Contacts extends StatelessWidget {
  const Contacts(this.card, {super.key});

  final PetCard card;

  static const _icons = {'owner': 'user', 'organization': 'building-2', 'emergency': 'phone-call'};

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final (owner, alert) = (card.owner, card.alert);
    return UiPanel(
      color: Shade.redWell,
      children: [
        Row(
          spacing: 10,
          children: [
            UiIcon('siren', size: 34, color: Shade.red),
            Expanded(child: Text(t('contact.title'), style: Letter.heading.on(Shade.red))),
          ],
        ),
        for (final one in card.contacts)
          UiPanel(
            padding: 12,
            spacing: 10,
            children: [
              UiRow(
                title: one.name ?? t('contact.${one.role}'),
                sub: t('contact.${one.role}'),
                icon: _icons[one.role],
                tone: Tone.red,
                lead: one.role == 'emergency' || owner == null ? null : UiAvatar(media: owner.avatar, name: one.name, icon: _icons[one.role]!, size: 60, ring: Shade.mint),
                state: Text(Format.ltr(one.phone), style: Letter.title),
              ),
              Row(
                spacing: 8,
                children: [
                  Expanded(
                    child: UiButton(t('common.call'), icon: 'phone', tone: ButtonTone.red, size: ButtonSize.lg, wide: true, to: Calls.phone(one.phone)),
                  ),
                  Expanded(
                    child: UiButton(
                      t('profile.whatsapp'),
                      icon: 'message-circle',
                      tone: ButtonTone.mint,
                      size: ButtonSize.lg,
                      wide: true,
                      to: Calls.chat(one.phone, t('contact.words', {'name': card.name, 'code': card.code})),
                    ),
                  ),
                ],
              ),
            ],
          ),
        if (card.contacts.isEmpty) Text(t('contact.hidden'), style: Letter.body),
        if (alert != null) UiButton(t('contact.seen'), icon: 'map-pin', size: ButtonSize.lg, wide: true, to: '/lost/${alert.id}/seen'),
        if (owner != null) OwnerMessage(owner, tone: ButtonTone.line),
        if (alert?.reward case final reward?) UiHint(reward, icon: 'gift'),
      ],
    );
  }
}

/// Writes to whoever keeps the pet.
class OwnerMessage extends StatelessWidget {
  const OwnerMessage(this.owner, {super.key, this.tone = ButtonTone.soft});

  final CardOwner owner;
  final ButtonTone tone;

  @override
  Widget build(BuildContext context) =>
      MessageButton(person: owner.isOrganization ? null : owner.id, organization: owner.isOrganization ? owner.id : null, name: owner.name, tone: tone);
}
