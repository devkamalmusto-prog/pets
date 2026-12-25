import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../widgets/pet_form.dart';
import '../widgets/pet_sheet.dart';

class NewPetPage extends StatelessWidget {
  const NewPetPage({super.key, this.organizationId});

  final String? organizationId;

  @override
  Widget build(BuildContext context) => UiPage(
    children: [
      UiHead(context.t('owner.add'), sub: context.t('owner.add_sub'), back: organizationId == null ? '/app/pets' : '/org/$organizationId?tab=pets'),
      PetForm(organizationId: organizationId),
    ],
  );
}

class EditPetPage extends StatelessWidget {
  const EditPetPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => LoadPage(
    PetsApi.one(id),
    fresh: true,
    builder: (context, pet) => UiPage(
      children: [
        UiHead(context.t('owner.edit', {'name': pet.name}), back: PetSheet.home(id)),
        PetForm(pet: pet),
      ],
    ),
  );
}
