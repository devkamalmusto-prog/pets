import '../../../../core/presentation/ui.dart';
import '../../domain/pet.dart';

/// Pets as large picture choices.
List<Choice> petChoices(List<PetSummary> pets) => [for (final pet in pets) (value: pet.id, label: pet.name, icon: pet.species.icon, media: pet.photo)];
