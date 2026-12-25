import '../../../../core/presentation/ui.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';

/// The finder shows where the pet is. The spot is found first, then checked by the finder.
class ScanPlacePage extends StatelessWidget {
  const ScanPlacePage(this.code, {super.key});

  final String code;

  @override
  Widget build(BuildContext context) => LoadPage(PetsApi.scan(code), builder: (context, card) => _Place(code, card));
}

class _Place extends StatefulWidget {
  const _Place(this.code, this.card);

  final String code;
  final PetCard card;

  @override
  State<_Place> createState() => _PlaceState();
}

class _PlaceState extends State<_Place> {
  final _form = GlobalKey<UiFormState>();

  @override
  void initState() {
    super.initState();
    _find();
  }

  Future<void> _find() async {
    final here = await context.kernel.device.locate();
    final form = _form.currentState?.form;
    if (here != null && mounted && form != null && form['location'] == null) form.change('location', here);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final back = '/q/${widget.code}';
    return UiSheet(
      icon: 'map-pin',
      back: back,
      title: t('scan.send_place'),
      sub: t('scan.place_sub', {'name': widget.card.name}),
      children: [
        UiForm(
          key: _form,
          to: (_) => PetsApi.ping(widget.code),
          initial: const {'location': null, 'phone': '', 'note': ''},
          required: const {'location'},
          ask: (_) => Question(t('scan.send_ask'), body: t('scan.send_body'), yes: t('common.yes_send'), icon: 'map-pin'),
          send: t('common.send'),
          sendIcon: 'send',
          tone: ButtonTone.mint,
          onSaved: (_, _) => context.leave(back),
          builder: (context, _) => [
            UiPin(name: 'location', center: widget.card.alert?.location, label: t('scan.where')),
            UiText(name: 'phone', kind: TextKind.phone, icon: 'phone', label: t('lost.your_phone')),
            UiText(name: 'note', icon: 'notebook-pen', length: 300, label: t('lost.notes')),
          ],
        ),
      ],
    );
  }
}
