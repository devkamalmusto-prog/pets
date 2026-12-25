import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../domain/tag.dart';
import 'qr_tag.dart';

/// The code of one of my pets in some look.
class PetTag extends StatelessWidget {
  const PetTag(this.pet, this.look, {super.key, this.bare = false});

  final Pet pet;
  final QrLook look;
  final bool bare;

  @override
  Widget build(BuildContext context) => QrTag(
    value: pet.link,
    look: look,
    name: pet.name,
    icon: pet.species.icon,
    photo: pet.photo,
    bare: bare,
  );
}

typedef TagOption = ({String value, String label, QrLook look});

/// A choice made by looking: each option shows the real code in that look.
class TagOptions extends StatelessWidget {
  const TagOptions(
    this.options, {
    super.key,
    required this.pet,
    required this.chosen,
    required this.onPick,
    this.label,
    this.bare = false,
  });

  final List<TagOption> options;
  final Pet pet;
  final String? chosen;
  final ValueChanged<String> onPick;
  final String? label;

  /// Shows the code alone, when its shape is not what is being chosen.
  final bool bare;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 8,
    children: [
      if (label != null) Text(label!, style: Letter.label),
      UiGrid(
        columns: bare ? 4 : 3,
        spacing: 8,
        children: [
          for (final option in options)
            UiTap(
              selected: option.value == chosen,
              label: option.label,
              color: Shade.page,
              border: true,
              borderColor: option.value == chosen ? Shade.brand : Shade.clear,
              onTap: () => onPick(option.value),
              child: Padding(
                padding: const EdgeInsets.all(8),
                child: Column(
                  spacing: 6,
                  children: [
                    SizedBox(
                      height: bare ? 62 : 84,
                      child: Center(
                        child: PetTag(pet, option.look, bare: bare),
                      ),
                    ),
                    ExcludeSemantics(
                      child: Text(
                        option.label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: Letter.tiny.on(Shade.ink),
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    ],
  );
}
