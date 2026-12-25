import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';

/// One task about one pet, on a page of its own.
class PetSheet extends StatelessWidget {
  const PetSheet(this.id, {super.key, required this.title, this.sub, this.tab, this.back, this.bare = false, this.beside = const [], required this.children});

  final String id;
  final String title;
  final String? sub;

  /// The tab of the pet's page this task belongs to.
  final String? tab;
  final String? back;
  final bool bare;

  /// What the task reads besides the pet, asked for at the same moment.
  final List<Endpoint<Object?>> beside;
  final List<Widget> Function(BuildContext context, Pet pet) children;

  static String home(String id, [String? tab]) => '/app/pets/$id${tab == null ? '' : '?tab=$tab'}';

  @override
  Widget build(BuildContext context) => LoadPage(
    PetsApi.one(id),
    beside: beside,
    builder: (context, pet) => UiSheet(
      title: title,
      sub: sub ?? pet.name,
      back: back ?? home(id, tab),
      lead: UiAvatar(media: pet.photo, name: pet.name, icon: pet.species.icon, size: 56),
      bare: bare,
      children: children(context, pet),
    ),
  );
}
