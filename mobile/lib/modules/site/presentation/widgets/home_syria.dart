import '../../../../core/presentation/ui.dart';
import '../../../pets/presentation/widgets/waves.dart';

/// The governorates placed by their real positions, drawn without loading a map.
class HomeSyria extends StatefulWidget {
  const HomeSyria({super.key});

  @override
  State<HomeSyria> createState() => _HomeSyriaState();
}

class _HomeSyriaState extends State<HomeSyria> {
  static const (double, double, double, double) _box = (35.4, 42.3, 32.3, 37.4);
  static const _height = 330.0;
  static const _pin = Size(76, 46);

  late final Future<List<Option>> _places = context.kernel.options('governorates');

  static Offset _spot(GeoPoint at) {
    final (west, east, south, north) = _box;
    return Offset((at.lng - west) / (east - west), (north - at.lat) / (north - south));
  }

  @override
  Widget build(BuildContext context) => Waves(
    color: Shade.brand,
    child: Padding(
      padding: const EdgeInsets.all(18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 10,
        children: [
          Text(context.t('home.syria.title'), style: Letter.title.on(Shade.white)),
          Text(context.t('home.syria.body'), style: Letter.body.on(Shade.white.withValues(alpha: 0.88))),
          SizedBox(
            height: _height,
            child: FutureBuilder(
              future: _places,
              builder: (context, answer) => LayoutBuilder(builder: (context, room) => _map(context, [...?answer.data?.where((place) => place.location != null)], room.maxWidth)),
            ),
          ),
        ],
      ),
    ),
  );

  Widget _map(BuildContext context, List<Option> places, double width) {
    final spots = [for (final place in places) _spot(place.location!)];
    return Stack(
      clipBehavior: Clip.none,
      children: [
        for (final (at, place) in places.indexed)
          Positioned(
            left: spots[at].dx * (width - _pin.width),
            top: spots[at].dy * (_height - _pin.height),
            width: _pin.width,
            height: _pin.height,
            // A name moves above its pin when a neighbour sits right below it.
            child: _Pin(
              place,
              raised: spots.any((other) => other != spots[at] && (other.dx - spots[at].dx).abs() < 0.2 && other.dy >= spots[at].dy && other.dy - spots[at].dy < 0.12),
            ),
          ),
      ],
    );
  }
}

class _Pin extends StatelessWidget {
  const _Pin(this.place, {required this.raised});

  final Option place;
  final bool raised;

  @override
  Widget build(BuildContext context) {
    final name = Text(place.label, maxLines: 1, style: Letter.tiny.bold.on(Shade.white).copyWith(fontSize: 12, height: 1.2));
    final pin = UiIcon('map-pin', size: 26, color: Shade.mint);
    return UiTap(
      to: '/directory?governorate_id=${place.value}',
      color: Shade.clear,
      radius: 10,
      child: Column(children: raised ? [name, pin] : [pin, name]),
    );
  }
}
