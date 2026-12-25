import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/post_item.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../../family/presentation/widgets/family_tree.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';
import '../widgets/contacts.dart';
import '../widgets/owner_line.dart';
import '../widgets/pet_passport.dart';

/// The public card: who this pet is, its health as the owner allows, and its posts.
class CardPage extends StatelessWidget {
  const CardPage(this.slug, {super.key, this.tab});

  final String slug;
  final String? tab;

  @override
  Widget build(BuildContext context) => LoadPage(PetsApi.card(slug), builder: _page);

  Widget _page(BuildContext context, PetCard card) {
    final (t, show) = (context.t, context.show);
    final family = card.family;
    return UiPage(
      children: [
        UiHead(card.name, back: '/'),
        PetPassport(card, facts: [(label: t('pet.code'), value: card.code, ltr: true)], child: _strip(context, card)),
        if (card.isLost) Contacts(card),
        UiPanel(
          children: [
            if (card.owner case final owner?) OwnerLine(owner),
            UiWrap([if (card.owner != null && !card.isLost) OwnerMessage(card.owner!), FollowButton(type: 'pet', id: card.id, name: card.name), ShareButton('/pets/${card.slug}')]),
          ],
        ),
        UiTabbed(
          open: tab,
          tabs: [
            (
              key: 'about',
              label: t('profile.about'),
              icon: 'id-card',
              count: 0,
              children: (_) => [
                UiFacts([
                  (label: t('pet.age'), value: show.age(card.birthDate, estimated: card.isBirthEstimated), icon: 'cake'),
                  (label: t('pet.color'), value: card.color, icon: 'palette'),
                  (label: t('pet.coat'), value: card.coat, icon: 'feather'),
                  (
                    label: t('pet.neutered'),
                    value: switch (card.isNeutered) {
                      null => null,
                      true => t('pet.yes'),
                      false => t('pet.no'),
                    },
                    icon: 'scissors',
                  ),
                  (label: t('pet.marks'), value: card.marks, icon: 'fingerprint-pattern'),
                  (label: t('pet.temperament'), value: card.temperament, icon: 'smile'),
                  (label: t('profile.area'), value: show.area(card.address), icon: 'map-pin'),
                ]),
              ],
            ),
            if (card.showsHealth)
              (
                key: 'health',
                label: t('profile.health'),
                icon: 'syringe',
                count: 0,
                children: (_) => [
                  UiFacts([
                    (label: t('pet.allergies'), value: card.allergies, icon: 'wheat-off'),
                    (label: t('pet.chronic'), value: card.chronic, icon: 'activity'),
                    (label: t('pet.food'), value: card.diet, icon: 'bone'),
                    (label: t('pet.vet'), value: card.doctor?.name, icon: 'stethoscope'),
                  ]),
                  card.vaccines.isEmpty ? UiEmpty(icon: 'syringe', title: t('card.no_vaccines')) : VaccineRows(card.vaccines),
                ],
              ),
            if (family != null && !family.isEmpty) (key: 'family', label: t('profile.family'), icon: 'network', count: 0, children: (_) => [FamilyTree(chart: family, pet: card)]),
            (
              key: 'posts',
              label: t('profile.posts'),
              icon: 'message-circle-heart',
              count: 0,
              children: (_) => [
                PostList(query: {'pet': card.slug}),
              ],
            ),
          ],
        ),
      ],
    );
  }

  Widget? _strip(BuildContext context, PetCard card) {
    final t = context.t;
    if (card.alert case final alert?) {
      return PetStrip(
        icon: 'siren',
        title: t('card.lost_strip'),
        sub: alert.area,
        action: UiButton(t('card.help'), tone: ButtonTone.light, size: ButtonSize.sm, to: '/lost/${alert.id}'),
      );
    }
    if (card.status != 'for_adoption') return null;
    return PetStrip(
      icon: 'house-heart',
      title: t('adopt.strip', {'name': card.name}),
      sub: t('adopt.free'),
      action: UiButton(t('adopt.ask'), tone: ButtonTone.mint, size: ButtonSize.sm, to: '/app/adopt/${card.slug}'),
    );
  }
}
