import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_sheet.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';

/// Six digits for the vet. They open the file for this visit only.
class PinPage extends StatelessWidget {
  const PinPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => PetSheet(id, title: context.t('owner.pin.title'), sub: context.t('owner.pin.body'), children: (_, pet) => [_Pin(pet)]);
}

class _Pin extends StatefulWidget {
  const _Pin(this.pet);

  final Pet pet;

  @override
  State<_Pin> createState() => _PinState();
}

class _PinState extends State<_Pin> {
  static const _hidden = '••••••';
  static const _qr = 220.0;

  VisitPin? _pin;

  Future<void> _issue() async {
    final t = context.t;
    final answer = await context.kernel.act(
      Verb.post,
      CareApi(Door.owner, widget.pet.id).pin,
      ask: Question(t('owner.pin.ask'), body: t('owner.pin.ask_body', {'name': widget.pet.name}), yes: t('owner.pin.yes'), icon: 'key-round'),
    );
    if (answer != null && mounted) setState(() => _pin = answer.data);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final pin = _pin;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        Center(
          child: SizedBox(
            width: _qr,
            child: QrTag(value: widget.pet.link, name: widget.pet.name, look: plainLook(context.kernel.platform), bare: true),
          ),
        ),
        Row(
          spacing: 10,
          children: [
            _code(t('pet.code'), widget.pet.code),
            _code(t('owner.pin.pin'), pin?.pin ?? _hidden),
          ],
        ),
        if (pin != null)
          UiNotice(icon: 'clock', title: t('owner.pin.until', {'time': context.show.time(pin.expiresAt)}), tone: Tone.mint)
        else
          for (final (at, step) in const ['one', 'two', 'three'].indexed)
            Row(
              spacing: 12,
              children: [
                DecoratedBox(
                  decoration: BoxDecoration(color: Shade.brand, borderRadius: Shade.round(12)),
                  child: SizedBox.square(
                    dimension: 34,
                    child: Center(child: Text('${at + 1}', style: Letter.strong.on(Shade.card))),
                  ),
                ),
                Expanded(child: Text(t('owner.pin.$step'), style: Letter.body)),
              ],
            ),
        UiButton(
          t(pin == null ? 'owner.pin.make' : 'owner.pin.again'),
          icon: 'key-round',
          size: ButtonSize.lg,
          wide: true,
          tone: pin == null ? ButtonTone.brand : ButtonTone.soft,
          onTap: _issue,
        ),
      ],
    );
  }

  Widget _code(String label, String value) => Expanded(
    child: DecoratedBox(
      decoration: BoxDecoration(color: Shade.page, borderRadius: Shade.round(18)),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
        child: Column(
          children: [
            Text(label, style: Letter.note),
            FittedBox(child: Text(Format.ltr(value), style: Letter.title.on(Shade.brand).copyWith(letterSpacing: 2))),
          ],
        ),
      ),
    ),
  );
}
