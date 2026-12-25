import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/pet_passport.dart';
import 'home_sections.dart';

/// A sample card to play with: another animal, and what a scan shows when it is lost.
class HomeSample extends StatefulWidget {
  const HomeSample({super.key});

  @override
  State<HomeSample> createState() => _HomeSampleState();
}

class _HomeSampleState extends State<HomeSample> {
  static const _points = {'identity': 'qr-code', 'health': 'syringe', 'family': 'git-fork', 'lost': 'siren'};

  String _kind = 'dog';
  bool _lost = false;

  PetSummary _sample(BuildContext context) => PetSummary({
    'id': _kind,
    'slug': _kind,
    'name': context.t('home.sample.$_kind'),
    'species': {'id': _kind, 'name': context.t('home.sample.${_kind}_kind'), 'icon': _kind},
    'breed': context.t('home.sample.${_kind}_breed'),
    'gender': _kind == 'dog' ? 'male' : 'female',
    'birth_date': _kind == 'dog' ? '2023-03-14' : '2025-02-02',
    'is_age_verified': true,
    'photo': context.kernel.platform.picture(_kind),
    'status': _lost ? 'lost' : 'active',
  });

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return HomeSection(
      title: t('home.card.title'),
      children: [
        PetPassport(
          _sample(context),
          picture: UiBrand.photo(_kind, width: PetPassport.photo, height: PetPassport.photo),
          child: _lost
              ? PetStrip(icon: 'phone', title: t('home.sample.lost'), sub: t('home.sample.lost_sub'))
              : PetStrip(icon: 'syringe', title: t('home.sample.next'), sub: t('home.sample.next_sub')),
        ),
        UiWrap([
          for (final kind in const ['dog', 'cat'])
            UiButton(t('home.sample.${kind}_kind'), icon: kind, tone: _kind == kind ? ButtonTone.brand : ButtonTone.line, onTap: () => setState(() => _kind = kind)),
          UiButton(t('pet.status.lost'), icon: 'siren', tone: _lost ? ButtonTone.red : ButtonTone.line, onTap: () => setState(() => _lost = !_lost)),
        ]),
        Text(t('home.sample.note'), style: Letter.tiny),
        for (final MapEntry(:key, value: icon) in _points.entries) HomePoint(icon: icon, title: t('home.card.$key'), body: t('home.card.${key}_body')),
      ],
    );
  }
}
