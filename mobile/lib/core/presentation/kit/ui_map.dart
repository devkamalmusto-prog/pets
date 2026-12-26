import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/gestures.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart' show LatLng;

import '../../application/ports.dart';
import '../../domain/shared.dart';
import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';

typedef MapPin = ({GeoPoint at, String label, Tone tone, String? to});

/// The one map of the app: shows places, or lets the person choose a spot.
class UiMap extends StatefulWidget {
  const UiMap({super.key, this.pins = const [], this.center, this.picked, this.onPick, this.height = 300});

  final List<MapPin> pins;
  final GeoPoint? center;
  final GeoPoint? picked;
  final ValueChanged<GeoPoint>? onPick;
  final double height;

  @override
  State<UiMap> createState() => _UiMapState();
}

class _UiMapState extends State<UiMap> {
  final _map = MapController();
  bool _ready = false;

  static LatLng _spot(GeoPoint at) => LatLng(at.lat, at.lng);

  List<LatLng> get _seen => [for (final pin in widget.pins) _spot(pin.at), if (widget.picked != null) _spot(widget.picked!)];

  /// Where the map opens: on what it shows, else where the page points, else where the team put it.
  (LatLng, double) get _view {
    if (_seen.isNotEmpty) return (_seen.first, 14);
    if (widget.center case final center?) return (_spot(center), 11);
    final home = context.kernel.platform.map;
    return (_spot(home.center), home.zoom);
  }

  /// Several places are all in sight.
  CameraFit? get _fit => _seen.length < 2 ? null : CameraFit.coordinates(coordinates: _seen, padding: const EdgeInsets.fromLTRB(36, 68, 36, 24), maxZoom: 14);

  void _frame() {
    if (!_ready) return;
    if (_fit case final fit?) {
      _map.fitCamera(fit);
    } else {
      _map.move(_view.$1, _view.$2);
    }
  }

  @override
  void didUpdateWidget(UiMap old) {
    super.didUpdateWidget(old);
    final chosen = old.picked == null && widget.picked != null;
    if (chosen || old.pins.length != widget.pins.length || (widget.picked == null && old.center?.raw != widget.center?.raw)) _frame();
  }

  @override
  Widget build(BuildContext context) => Semantics(
    label: context.t('common.map'),
    child: ClipRRect(
      borderRadius: Shade.round(20),
      child: SizedBox(
        height: widget.height,
        child: FlutterMap(
          mapController: _map,
          options: MapOptions(
            initialCenter: _view.$1,
            initialZoom: _view.$2,
            initialCameraFit: _fit,
            maxZoom: 19,
            backgroundColor: Shade.well,
            interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
            onMapReady: () => setState(() => _ready = true),
            onTap: widget.onPick == null
                ? null
                : (_, at) => widget.onPick!(GeoPoint.at(double.parse(at.latitude.toStringAsFixed(6)), double.parse(at.longitude.toStringAsFixed(6)))),
          ),
          children: [
            // The map finds its frame first, so no tile of another place is asked for.
            if (_ready || _fit == null) TileLayer(urlTemplate: context.kernel.platform.map.tiles, maxNativeZoom: 19, tileProvider: _KeptTiles(), userAgentPackageName: 'app.pety'),
            MarkerLayer(
              markers: [for (final pin in widget.pins) _marker(pin.at, pin.tone, pin.label, pin.to), if (widget.picked != null) _marker(widget.picked!, Tone.brand, '', null)],
            ),
            Align(
              alignment: Alignment.bottomRight,
              child: ColoredBox(
                color: Shade.card.withValues(alpha: 0.8),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  child: Text('© OpenStreetMap', textDirection: TextDirection.ltr, style: Letter.tiny.copyWith(fontSize: 11)),
                ),
              ),
            ),
          ],
        ),
      ),
    ),
  );

  Marker _marker(GeoPoint at, Tone tone, String label, String? to) => Marker(
    point: _spot(at),
    width: 44,
    height: 52,
    alignment: Alignment.topCenter,
    child: Semantics(
      label: label,
      button: to != null,
      child: GestureDetector(
        dragStartBehavior: DragStartBehavior.down,
        onTap: to == null ? null : () => context.kernel.navigation.open(to),
        child: CustomPaint(
          painter: _PinPainter(switch (tone) {
            Tone.red => Shade.red,
            Tone.mint => Shade.mintInk,
            _ => Shade.brand,
          }),
          child: Align(
            alignment: Alignment(0, -0.42),
            child: UiIcon('paw-print', size: 22, color: Shade.card),
          ),
        ),
      ),
    ),
  );
}

class _PinPainter extends CustomPainter {
  const _PinPainter(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final (w, h) = (size.width, size.height);
    final pin = Path()
      ..moveTo(w / 2, h)
      ..cubicTo(w * 0.2, h * 0.72, 0, h * 0.6, 0, w / 2)
      ..arcToPoint(Offset(w, w / 2), radius: Radius.circular(w / 2))
      ..cubicTo(w, h * 0.6, w * 0.8, h * 0.72, w / 2, h);
    canvas
      ..drawPath(pin, Paint()..color = color)
      ..drawPath(
        pin,
        Paint()
          ..color = Shade.card
          ..style = PaintingStyle.stroke
          ..strokeWidth = 2,
      );
  }

  @override
  bool shouldRepaint(_PinPainter old) => old.color != color;
}

/// Tiles stay on the phone, so a map seen before opens without a connection.
class _KeptTiles extends TileProvider {
  @override
  ImageProvider getImage(TileCoordinates coordinates, TileLayer options) => CachedNetworkImageProvider(getTileUrl(coordinates, options), headers: headers);
}
