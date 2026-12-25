import '../../../../core/presentation/ui.dart';
import '../../domain/directory.dart';

/// The branches of a place on a map, with their hours.
class Branches extends StatelessWidget {
  const Branches({super.key, required this.branches, required this.name});

  final List<Branch> branches;
  final String name;

  @override
  Widget build(BuildContext context) {
    String nameOf(Branch branch) => branch.name.isEmpty ? name : branch.name;
    final pins = <MapPin>[
      for (final branch in branches)
        if (branch.address.location case final at?) (at: at, label: nameOf(branch), tone: Tone.brand, to: null),
    ];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        if (pins.isNotEmpty) UiMap(pins: pins, height: 240),
        UiRows([for (final branch in branches) _BranchLine(branch)]),
      ],
    );
  }
}

class _BranchLine extends StatefulWidget {
  const _BranchLine(this.branch);

  final Branch branch;

  @override
  State<_BranchLine> createState() => _BranchLineState();
}

class _BranchLineState extends State<_BranchLine> {
  bool _open = false;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final branch = widget.branch;
    final area = show.area(branch.address);
    final hours = branch.hours ?? const {};
    final at = branch.address.location;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        UiRow(
          icon: 'map-pin',
          title: branch.name.isEmpty ? area : branch.name,
          sub: [area, ?branch.address.street].where((part) => part.isNotEmpty).join(' - '),
          actions: [
            if (at != null) UiButton(t('directory.route'), icon: 'navigation', size: ButtonSize.sm, tone: ButtonTone.soft, to: Calls.way(at.lat, at.lng)),
            if (branch.phone != null) UiButton(t('common.call'), icon: 'phone', size: ButtonSize.sm, tone: ButtonTone.soft, to: Calls.phone(branch.phone!)),
            if (hours.isNotEmpty) UiButton(t('directory.hours'), icon: 'clock', size: ButtonSize.sm, tone: ButtonTone.ghost, onTap: () => setState(() => _open = !_open)),
          ],
        ),
        if (_open)
          for (final MapEntry(key: day, value: number) in Looks.week.entries)
            _HoursLine(day: show.weekdayOf(number), hours: hours.one(day, (row) => row), isToday: Calendar.now.weekday == number),
      ],
    );
  }
}

class _HoursLine extends StatelessWidget {
  const _HoursLine({required this.day, required this.hours, required this.isToday});

  final String day;
  final Json? hours;
  final bool isToday;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(color: isToday ? Shade.well : null, borderRadius: Shade.round(10)),
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
      child: Row(
        children: [
          Expanded(child: Text(day, style: isToday ? Letter.label : Letter.note.on(Shade.ink))),
          Text(hours == null ? context.t('directory.closed') : Format.ltr('${hours!.text('open')} - ${hours!.text('close')}'), style: isToday ? Letter.label : Letter.note),
        ],
      ),
    ),
  );
}
