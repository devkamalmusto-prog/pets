import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../application/care_api.dart';

/// A visit that ended. The owner opens the file again with a new number.
class ClosedFile extends StatelessWidget {
  const ClosedFile({super.key});

  @override
  Widget build(BuildContext context) => UiEmpty(
    icon: 'lock',
    title: context.t('vet.closed'),
    body: context.t('vet.closed_body'),
    actions: [UiButton(context.t('vet.open_file'), icon: 'key-round', to: '/vet/open')],
  );
}

/// One task on the open file of a pet.
class VetSheet extends StatelessWidget {
  const VetSheet(this.id, {super.key, required this.title, this.sub, this.tab, this.beside = const [], required this.children});

  final String id;
  final String title;
  final String? sub;

  /// The tab of the file this task belongs to.
  final String? tab;
  final List<Endpoint<Object?>> beside;
  final List<Widget> Function(BuildContext context, PetCard pet) children;

  static String home(String id, [String? tab]) => '/vet/pets/$id${tab == null ? '' : '?tab=$tab'}';

  @override
  Widget build(BuildContext context) => LoadPage(
    VetApi.pet(id),
    beside: beside,
    shut: const ClosedFile(),
    builder: (context, pet) => UiSheet(
      title: title,
      sub: sub ?? pet.name,
      back: home(id, tab),
      lead: UiAvatar(media: pet.photo, name: pet.name, icon: pet.species.icon, size: 56),
      children: children(context, pet),
    ),
  );
}
