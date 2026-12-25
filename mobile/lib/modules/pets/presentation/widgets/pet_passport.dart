import '../../../../core/presentation/ui.dart';
import '../../domain/pet.dart';
import 'pet_photo.dart';
import 'waves.dart';

typedef PassportFact = ({String label, String? value, bool ltr});

/// The identity card. The same card for the owner, the vet and whoever scans the tag.
class PetPassport extends StatelessWidget {
  const PetPassport(this.pet, {super.key, this.facts = const [], this.child, this.picture});

  final PetSummary pet;
  final List<PassportFact> facts;

  /// What matters now: a warning, the next date, a button.
  final Widget? child;

  /// Stands in place of the pet's own photo.
  final Widget? picture;

  static const photo = 132.0;
  static const _most = 3;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final lost = pet.isLost;
    final known = [
      (label: t('pet.age'), value: context.show.age(pet.birthDate, estimated: pet.isBirthEstimated), ltr: false),
      if (pet.gender != null) (label: t('pet.gender'), value: t('pet.${pet.gender}'), ltr: false),
      ...facts.where((fact) => fact.value != null && fact.value!.isNotEmpty),
    ].take(_most);
    final white = Shade.white;
    return Semantics(
      container: true,
      label: t('pet.passport'),
      child: Waves(
        color: lost ? Color.lerp(Shade.red, Shade.deep, 0.18)! : Shade.brand,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 14,
            children: [
              Row(
                spacing: 14,
                children: [
                  ClipRRect(
                    borderRadius: Shade.round(22),
                    child: picture ?? PetPhoto(pet, width: photo, height: photo, full: true),
                  ),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      spacing: 6,
                      children: [
                        Text(pet.name, maxLines: 2, overflow: TextOverflow.ellipsis, style: Letter.hero.on(white).copyWith(fontSize: 28)),
                        Text(pet.kind, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.note.on(white.withValues(alpha: 0.85))),
                        if (lost || pet.status != 'active')
                          UiTag(t('pet.status.${pet.status}'), icon: Looks.pet[pet.status]!.icon, tone: lost ? TagTone.light : TagTone.soft)
                        else if (pet.isAgeVerified)
                          UiTag(t('pet.vet_verified'), icon: 'shield-check', tone: TagTone.solid),
                      ],
                    ),
                  ),
                ],
              ),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                spacing: 12,
                children: [
                  for (final fact in known)
                    Flexible(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(fact.label, style: Letter.tiny.on(white.withValues(alpha: 0.8))),
                          Text(fact.ltr ? Format.ltr(fact.value!) : fact.value!, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.strong.on(white)),
                        ],
                      ),
                    ),
                ],
              ),
              ?child,
            ],
          ),
        ),
      ),
    );
  }
}

/// The one line on the card that says what matters now.
class PetStrip extends StatelessWidget {
  const PetStrip({super.key, required this.icon, required this.title, this.sub, this.action});

  final String icon;
  final String title;
  final String? sub;
  final Widget? action;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(color: Shade.white.withValues(alpha: 0.12), borderRadius: Shade.round(18)),
    child: Padding(
      padding: const EdgeInsets.all(12),
      child: Row(
        spacing: 12,
        children: [
          UiIcon(icon, size: 36, color: Shade.mint),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: Letter.label.on(Shade.white)),
                if (sub != null && sub!.isNotEmpty) Text(sub!, style: Letter.tiny.on(Shade.white.withValues(alpha: 0.85))),
              ],
            ),
          ),
          ?action,
        ],
      ),
    ),
  );
}
