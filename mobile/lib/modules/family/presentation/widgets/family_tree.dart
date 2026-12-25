import '../../../../core/presentation/ui.dart';
import '../../../pets/domain/pet.dart';
import '../../../pets/presentation/widgets/waves.dart';
import '../../domain/family.dart';

/// What the owner may do with the place someone tapped.
typedef FamilyActions = List<Widget> Function(String? place, FamilyNode? node);

/// A family as a tree: grandparents on top, the pet in the middle, its children below.
/// Three generations fit on a phone, and choosing a relative climbs from there.
class FamilyTree extends StatefulWidget {
  const FamilyTree({super.key, required this.chart, required this.pet, this.pending = const [], this.actions});

  final FamilyChart chart;
  final PetSummary pet;
  final List<String> pending;

  /// The owner may fill the empty places.
  final FamilyActions? actions;

  @override
  State<FamilyTree> createState() => _FamilyTreeState();
}

class _FamilyTreeState extends State<FamilyTree> {
  static const _generations = 3;

  /// Whose family is on screen: "" is the pet, "s" its father, and so on.
  String _root = '';

  /// A place in the tree, or the id of a child, a sibling or a partner.
  String? _place;
  FamilyNode? _other;

  late final FamilyNode _self = FamilyNode({
    'id': widget.pet.id,
    'name': widget.pet.name,
    'photo': widget.pet.photo,
    'gender': widget.pet.gender,
    'birth_year': int.tryParse((widget.pet.birthDate ?? '').split('-').first),
  });

  bool get _editable => widget.actions != null;
  Map<String, FamilyNode> get _ancestors => widget.chart.ancestors;
  FamilyNode? _at(String place) => place.isEmpty ? _self : _ancestors[place];
  bool _known(String start) => _ancestors.keys.any((place) => place != start && place.startsWith(start));

  String _role(BuildContext context, String place) =>
      place.isEmpty ? context.t('family.self') : context.t('family.role.${place.length > 2 ? 'great_${place[place.length - 1]}' : place}');

  /// Places of one generation above the root, the father's side first.
  List<String> _places(int up) => up == 0
      ? [_root]
      : [
          for (final place in _places(up - 1)) ...['${place}s', '${place}d'],
        ];

  /// A generation shows when someone in it is known, and one empty generation more for the owner to fill.
  bool _shows(int up) {
    if (_root.length + up > _generations) return false;
    if (up <= 1) return true;
    bool lives(int up) => _places(up).any((place) => _at(place) != null);
    return lives(up) || _editable && lives(up - 1);
  }

  bool _canFill(String place) => _editable && !widget.pending.contains(place) && (place.length < 2 || _at(place.substring(0, place.length - 1)) != null);

  void _choose(String? place, [FamilyNode? other]) => setState(() {
    _place = place;
    _other = other;
  });

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final rows = [
      for (var up = 2; up >= 0; up--)
        if (_shows(up)) _places(up),
    ];
    final below = [
      ('offspring', 'baby', widget.chart.offspring),
      ('siblings', 'users', widget.chart.siblings),
      ('mates', 'heart', widget.chart.mates),
    ].where((group) => _root.isEmpty && group.$3.isNotEmpty);
    final chosen = _place != null || _other != null;
    return Waves(
      color: Shade.brand,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (_root.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: UiButton(
                  t('family.back_to', {'name': widget.pet.name}),
                  icon: 'undo-2',
                  size: ButtonSize.sm,
                  tone: ButtonTone.light,
                  onTap: () => setState(() {
                    _root = '';
                    _choose('');
                  }),
                ),
              ),
            for (final (index, places) in rows.indexed) ...[
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  for (final place in places)
                    Expanded(
                      child: Center(
                        child: _Face(
                          node: _at(place),
                          role: widget.pending.contains(place) ? t('family.waiting') : _role(context, place),
                          icon: widget.pet.species.icon,
                          small: places.length > 2,
                          active: _other == null && _place == place,
                          empty: widget.pending.contains(place)
                              ? 'clock'
                              : _canFill(place)
                              ? 'plus'
                              : 'circle-help',
                          onTap: _at(place) != null || _canFill(place) ? () => _choose(place) : null,
                        ),
                      ),
                    ),
                ],
              ),
              if (index < rows.length - 1)
                SizedBox(
                  height: 36,
                  child: CustomPaint(
                    painter: _LinesPainter([
                      for (final child in rows[index + 1]) ...[_at('${child}s') != null, _at('${child}d') != null],
                    ], isRight: Directionality.of(context) == TextDirection.rtl),
                  ),
                ),
            ],
            for (final (key, icon, list) in below)
              _Relatives(
                title: t('family.$key'),
                icon: icon,
                children: [for (final node in list) _Face(node: node, icon: widget.pet.species.icon, small: true, active: _other?.id == node.id, onTap: () => _choose(null, node))],
              ),
            if (chosen) Padding(padding: const EdgeInsets.only(top: 14), child: _picked(context)),
          ],
        ),
      ),
    );
  }

  /// The relative someone tapped: who they are and what can be opened from here.
  Widget _picked(BuildContext context) {
    final t = context.t;
    final place = _place;
    final node = _other ?? (place == null ? null : _at(place));
    final role = _other == null && place != null ? _role(context, place) : null;
    final climbs = place != null && place.isNotEmpty && place != _root && place.length < _generations && _known(place);
    return UiPanel(
      spacing: 12,
      children: [
        Row(
          spacing: 12,
          children: [
            if (node != null) UiAvatar(media: node.photo, icon: widget.pet.species.icon, size: 64, name: node.name),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(node?.name ?? role ?? '', style: Letter.strong),
                  Text(node == null ? t('family.empty_place') : context.show.dots([role, node.breed, node.birthYear?.toString()]), style: Letter.note),
                  if (node?.note != null) Text(node!.note!, style: Letter.note),
                ],
              ),
            ),
          ],
        ),
        UiWrap([
          if (climbs)
            UiButton(
              t('family.climb'),
              icon: 'network',
              size: ButtonSize.sm,
              tone: ButtonTone.soft,
              onTap: () => setState(() => _root = place),
            ),
          if (node?.slug != null) UiButton(t('pet.open_card'), icon: 'id-card', size: ButtonSize.sm, to: '/pets/${node!.slug}'),
          ...?widget.actions?.call(_other == null ? place : null, node),
        ]),
      ],
    );
  }
}

/// One face of the tree. An empty place is a thin ring.
class _Face extends StatelessWidget {
  const _Face({required this.icon, required this.active, this.node, this.role, this.small = false, this.empty = 'circle-help', this.onTap});

  final FamilyNode? node;
  final String? role;
  final String icon;
  final bool active;
  final bool small;
  final String empty;
  final VoidCallback? onTap;

  static const _width = 88.0;

  @override
  Widget build(BuildContext context) {
    final node = this.node;
    final side = small ? 52.0 : 72.0;
    final faint = Shade.white.withValues(alpha: 0.7);
    final ring = switch (node?.gender) {
      'male' => Shade.male,
      'female' => Shade.female,
      _ => faint,
    };
    final sub = node == null ? null : role ?? node.birthYear?.toString();
    return Semantics(
      button: onTap != null,
      selected: active,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: onTap,
        child: SizedBox(
          width: _width,
          child: Column(
            spacing: 5,
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Container(
                    width: side + 8,
                    height: side + 8,
                    padding: const EdgeInsets.all(4),
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: active
                            ? Shade.mint
                            : node == null
                            ? Shade.white.withValues(alpha: 0.45)
                            : ring,
                        width: active
                            ? 4
                            : node == null
                            ? 1.5
                            : 3,
                      ),
                    ),
                    child: node == null
                        ? Center(
                            child: UiIcon(empty, size: small ? 24 : 34, color: faint),
                          )
                        : UiAvatar(media: node.photo, icon: icon, size: side, name: node.name),
                  ),
                  if (node != null && !node.written && node.raw.containsKey('written'))
                    PositionedDirectional(
                      end: -4,
                      bottom: -2,
                      child: Container(
                        padding: const EdgeInsets.all(4),
                        decoration: BoxDecoration(color: Shade.mint, shape: BoxShape.circle),
                        child: UiIcon('qr-code', size: 15, color: Shade.deep),
                      ),
                    ),
                ],
              ),
              Text(
                node?.name ?? role ?? '',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: Letter.tiny.bold.on(Shade.white).copyWith(height: 1.25),
              ),
              if (sub != null) Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.tiny.on(faint).copyWith(fontSize: 12.5, height: 1.2)),
            ],
          ),
        ),
      ),
    );
  }
}

class _Relatives extends StatelessWidget {
  const _Relatives({required this.title, required this.icon, required this.children});

  final String title;
  final String icon;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(top: 12),
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: Shade.white.withValues(alpha: 0.08), borderRadius: Shade.round(20)),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 10,
      children: [
        Row(
          spacing: 8,
          children: [
            UiIcon(icon, color: Shade.mint),
            Text(title, style: Letter.label.on(Shade.white)),
          ],
        ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, spacing: 4, children: children),
        ),
      ],
    ),
  );
}

/// Curves from each child up to both parents. A known parent has a full line.
class _LinesPainter extends CustomPainter {
  const _LinesPainter(this.known, {required this.isRight});

  final List<bool> known;
  final bool isRight;

  @override
  void paint(Canvas canvas, Size size) {
    if (isRight) canvas.translate(size.width, 0);
    if (isRight) canvas.scale(-1, 1);
    final step = size.width / known.length;
    for (final (index, known) in known.indexed) {
      final (from, to) = ((index + 0.5) * step, (index ~/ 2 * 2 + 1) * step);
      canvas.drawPath(
        Path()
          ..moveTo(from, 0)
          ..cubicTo(from, size.height * 0.6, to, size.height * 0.4, to, size.height),
        Paint()
          ..style = PaintingStyle.stroke
          ..strokeCap = StrokeCap.round
          ..strokeWidth = known ? 3.5 : 1.5
          ..color = known ? Shade.mint : Shade.white.withValues(alpha: 0.35),
      );
    }
  }

  @override
  bool shouldRepaint(_LinesPainter old) => old.known.join() != known.join() || old.isRight != isRight;
}
