import '../../../../core/presentation/ui.dart';
import '../../domain/pet.dart';

/// A pet's picture, or the icon of its species.
class PetPhoto extends StatelessWidget {
  const PetPhoto(this.pet, {super.key, this.width, this.height, this.full = false, this.icon = 84});

  final PetSummary pet;
  final double? width;
  final double? height;

  /// The large picture instead of the small one of lists.
  final bool full;
  final double icon;

  @override
  Widget build(BuildContext context) {
    final blank = ColoredBox(
      color: Shade.well,
      child: Center(
        child: UiIcon(pet.species.icon, size: icon, color: Shade.brand),
      ),
    );
    final photo = pet.photo;
    return SizedBox(
      width: width,
      height: height,
      child: photo == null ? blank : UiPicture(full ? photo.url : photo.small, width: width, height: height, label: pet.name, blank: blank),
    );
  }
}

class PetStatusTag extends StatelessWidget {
  const PetStatusTag(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) => UiTag.look(context.t('pet.status.$status'), Looks.pet[status]!);
}
