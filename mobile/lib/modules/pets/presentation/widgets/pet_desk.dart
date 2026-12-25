import '../../../../core/presentation/ui.dart';
import '../../../care/application/care_api.dart';
import '../../../care/domain/care.dart';
import '../../../care/presentation/widgets/doctor_list.dart';
import '../../../care/presentation/widgets/due_rows.dart';
import '../../../care/presentation/widgets/medicine_list.dart';
import '../../../care/presentation/widgets/record_list.dart';
import '../../../care/presentation/widgets/stay_list.dart';
import '../../../care/presentation/widgets/visit_list.dart';
import '../../../family/presentation/widgets/family_desk.dart';
import '../../application/pets_api.dart';
import '../../domain/pet.dart';
import 'card_tab.dart';
import 'pet_passport.dart';
import 'pet_sheet.dart';

/// Everything about one pet: its card, what is due, quick access and the tabs.
class PetDesk extends StatelessWidget {
  const PetDesk(this.id, {super.key, this.tab});

  final String id;
  final String? tab;

  @override
  Widget build(BuildContext context) {
    final due = CareApi(Door.owner, id).due;
    const waiting = Column(spacing: 16, children: [UiSkeleton(rows: 1, tall: true), UiSkeleton(rows: 4)]);
    return Load(
      PetsApi.one(id),
      beside: [due],
      waiting: waiting,
      builder: (context, pet, _) => Load(
        due,
        waiting: waiting,
        builder: (context, reminders, _) => _Desk(pet, reminders, tab: tab),
      ),
    );
  }
}

class _Desk extends StatefulWidget {
  const _Desk(this.pet, this.reminders, {this.tab});

  final Pet pet;
  final List<Reminder> reminders;
  final String? tab;

  @override
  State<_Desk> createState() => _DeskState();
}

class _DeskState extends State<_Desk> {
  late String? _tab = widget.tab;

  Pet get _pet => widget.pet;
  String get _base => PetSheet.home(_pet.id);

  @override
  void didUpdateWidget(_Desk old) {
    super.didUpdateWidget(old);
    if (old.tab != widget.tab) _tab = widget.tab;
  }

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 16,
      children: [
        PetPassport(
          _pet,
          facts: [(label: t('pet.weight'), value: show.weight(_pet.weight), ltr: false), (label: t('pet.chip'), value: _pet.microchip, ltr: true)],
          child: _strip(context),
        ),
        UiGrid(columns: 3, children: _doors(context)),
        UiTabbed(open: _tab, onOpen: (key) => _tab = key, tabs: _tabs(context)),
      ],
    );
  }

  Widget _strip(BuildContext context) {
    final t = context.t;
    if (_pet.isLost) {
      return PetStrip(
        icon: 'map-pin',
        title: t('owner.strip.lost'),
        sub: t('owner.strip.lost_sub'),
        action: UiButton(t('common.open'), tone: ButtonTone.light, size: ButtonSize.sm, to: '$_base/lost'),
      );
    }
    final next = widget.reminders.firstOrNull;
    if (next == null) return PetStrip(icon: 'calendar-check', title: t('owner.strip.clear'), sub: t('owner.strip.clear_sub'));
    return PetStrip(
      icon: next.icon,
      title: next.title,
      sub: context.show.due(next.daysLeft),
      action: UiButton(t('owner.tabs.next'), tone: ButtonTone.light, size: ButtonSize.sm, onTap: () => setState(() => _tab = 'next')),
    );
  }

  List<Widget> _doors(BuildContext context) {
    final t = context.t;
    final near = {'kind': 'clinic', 'governorate_id': ?_pet.address?.governorate?.id};
    return [
      UiDoor(icon: 'calendar-plus', label: t('owner.quick.visit'), to: '$_base/visits/new'),
      UiDoor(icon: 'clipboard-plus', label: t('owner.quick.record'), to: '$_base/records/new'),
      UiDoor(icon: 'qr-code', label: t('owner.quick.qr'), to: '$_base/qr'),
      UiDoor(icon: 'key-round', label: t('owner.quick.pin'), to: '$_base/pin'),
      UiDoor(
        icon: 'hospital',
        label: t('owner.quick.clinic'),
        to: '${Uri(path: '/directory', queryParameters: near)}',
      ),
      UiDoor(icon: _pet.isLost ? 'heart-handshake' : 'siren', label: t(_pet.isLost ? 'owner.quick.lost_open' : 'owner.quick.lost'), ink: Shade.red, to: '$_base/lost'),
    ];
  }

  List<TabView> _tabs(BuildContext context) {
    final t = context.t;
    final care = CareApi(Door.owner, _pet.id);
    TabView tab(String key, String icon, List<Widget> Function() children, {int count = 0}) =>
        (key: key, label: t('owner.tabs.$key'), icon: icon, count: count, children: (_) => children());
    return [
      tab(
        'next',
        'calendar-clock',
        count: DueRows.near(widget.reminders),
        () => [UiHeading(t('visit.list')), VisitList(care, base: _base), UiHeading(t('owner.next.title')), DueRows(widget.reminders, petId: _pet.id)],
      ),
      tab('medicines', 'pill', () => [MedicineList(care, base: _base)]),
      tab('records', 'syringe', () => [RecordList(care, base: _base)]),
      tab('family', 'network', () => [FamilyDesk(_pet)]),
      tab('doctors', 'stethoscope', () => [DoctorList(care, base: _base)]),
      tab('care', 'hand-heart', () => [StayList(care, base: _base)]),
      tab('card', 'id-card', () => [CardTab(_pet)]),
    ];
  }
}
