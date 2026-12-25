import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/message_button.dart';
import '../../../tags/presentation/widgets/qr_tag.dart';
import '../../application/care_api.dart';
import '../../domain/care.dart';
import '../widgets/record_view.dart';

/// A prescription, for the pharmacy and the keeper. Whoever holds its code can open it.
class RxPage extends StatefulWidget {
  const RxPage(this.code, {super.key});

  final String code;

  @override
  State<RxPage> createState() => _RxPageState();
}

class _RxPageState extends State<RxPage> {
  static const _millimetres = 148.0;
  static const _codeSide = 116.0;

  final _shot = GlobalKey<UiShotState>();

  @override
  Widget build(BuildContext context) => LoadPage(CareApi.rx(widget.code), builder: _page);

  Widget _page(BuildContext context, Rx rx) {
    final (t, show) = (context.t, context.show);
    final doctor = rx.doctor;
    final name = t('directory.doctor', {'name': doctor.name});
    return UiPage(
      children: [
        UiHead(t('rx.title'), icon: 'pill', back: '/'),
        UiPanel(
          children: [
            UiShot(
              key: _shot,
              child: ColoredBox(
                color: Shade.card,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  spacing: 16,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      spacing: 12,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            spacing: 4,
                            children: [
                              if (doctor.picture == null) const UiWell('stethoscope', size: 56) else UiAvatar(media: doctor.picture, size: 56),
                              Text(name, style: Letter.heading),
                              Text(show.dots([doctor.specialty ?? t('directory.vet'), doctor.clinic]), style: Letter.note),
                              if (doctor.area != null) Text(doctor.area!, style: Letter.tiny),
                              if (doctor.license != null) Text('${t('rx.license')} ${Format.ltr(doctor.license!)}', style: Letter.tiny),
                            ],
                          ),
                        ),
                        Column(
                          children: [
                            SizedBox.square(
                              dimension: _codeSide,
                              child: QrTag(bare: true, value: rx.link, look: plainLook(context.kernel.platform), name: t('rx.title')),
                            ),
                            Text(Format.ltr(rx.code), style: Letter.tiny),
                          ],
                        ),
                      ],
                    ),
                    UiFacts([
                      (label: t('rx.pet'), value: show.dots([rx.pet.name, rx.pet.kind]), icon: rx.pet.species.icon),
                      (label: t('pet.age'), value: show.age(rx.pet.birthDate), icon: 'cake'),
                      (label: t('pet.weight'), value: rx.weight == null ? null : show.weight(rx.weight), icon: 'weight'),
                      (label: t('record.on'), value: show.date(rx.recordedOn), icon: 'calendar-days'),
                    ]),
                    if (rx.what != null) UiNotice(icon: 'clipboard-check', title: t('rx.what'), body: rx.what),
                    if (rx.medicines.isNotEmpty) ...[UiHeading(t('record.medicines'), icon: 'pill'), MedicineLines(rx.medicines)],
                    if (rx.advice != null) Advice(rx.advice!),
                    if (rx.nextDueOn != null) UiHint(t('rx.next', {'date': show.date(rx.nextDueOn)}), icon: 'calendar-clock'),
                    if (rx.sealed)
                      Align(
                        alignment: AlignmentDirectional.centerStart,
                        child: UiTag(t('record.sealed_long'), icon: 'shield-check', tone: TagTone.mint),
                      ),
                  ],
                ),
              ),
            ),
            UiWrap([
              UiButton(
                t('common.print'),
                icon: 'printer',
                onTap: () => _shot.currentState!.share('${t('rx.title')} ${rx.code}', millimetres: _millimetres),
              ),
              UiButton(t('common.share'), icon: 'share-2', tone: ButtonTone.soft, onTap: () => context.kernel.device.share(rx.link)),
              if (doctor.phone != null) UiButton(t('common.call'), icon: 'phone', tone: ButtonTone.soft, to: Calls.phone(doctor.phone!)),
              if (doctor.personId != null) MessageButton(person: doctor.personId, name: name),
              if (doctor.slug != null) UiButton(t('directory.open'), icon: 'id-card', tone: ButtonTone.line, to: '/vets/${doctor.slug}'),
            ]),
          ],
        ),
      ],
    );
  }
}
