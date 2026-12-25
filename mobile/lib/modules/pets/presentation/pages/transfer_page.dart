import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../widgets/pet_sheet.dart';

/// Hands the pet to another person, who has to accept it.
class TransferPage extends StatelessWidget {
  const TransferPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return PetSheet(
      id,
      tab: 'card',
      title: t('owner.transfer.title'),
      children: (context, pet) => [
        UiForm(
          to: (_) => PetsApi.transfer(id),
          initial: const {'login': '', 'message': ''},
          required: const {'login'},
          ask: (_) => Question(t('owner.transfer.ask', {'name': pet.name}), body: t('owner.transfer.body'), yes: t('common.yes_send'), icon: 'arrow-left-right', tone: Tone.amber),
          send: t('common.send'),
          sendIcon: 'send',
          onSaved: (_, _) => context.leave('/app/requests?tab=transfers'),
          builder: (context, _) => [
            UiText(name: 'login', kind: TextKind.email, icon: 'user', label: t('owner.transfer.to'), hint: t('owner.transfer.to_hint')),
            UiText(name: 'message', rows: 2, length: 300, label: t('owner.transfer.message')),
          ],
        ),
      ],
    );
  }
}
