import '../../../../core/presentation/ui.dart';

/// Results as cards or on a map. Places, vets and lost pets share it.
class Browser<T> extends StatefulWidget {
  const Browser({super.key, required this.to, required this.query, required this.empty, required this.card, required this.pins, this.icon = 'hospital', this.map = false});

  final Endpoint<List<T>> to;
  final Json query;
  final String empty;
  final String icon;
  final Widget Function(T row) card;
  final List<MapPin> Function(List<T> rows) pins;

  /// A link may open the map at once.
  final bool map;

  @override
  State<Browser<T>> createState() => _BrowserState<T>();
}

class _BrowserState<T> extends State<Browser<T>> {
  late bool _map = widget.map;

  @override
  Widget build(BuildContext context) {
    Widget view(String label, String icon, bool map) => UiButton(
      context.t(label),
      icon: icon,
      size: ButtonSize.sm,
      tone: _map == map ? ButtonTone.brand : ButtonTone.line,
      onTap: () => setState(() => _map = map),
    );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 14,
      children: [
        UiWrap([view('common.list', 'layout-dashboard', false), view('common.map', 'map', true)]),
        Listing(
          widget.to,
          query: widget.query,
          icon: widget.icon,
          empty: widget.empty,
          body: context.t('directory.none_body'),
          waiting: const UiSkeleton(tall: true, rows: 4),
          builder: (context, rows) => _map ? UiMap(pins: widget.pins(rows), height: 460) : cards(rows, widget.card),
        ),
      ],
    );
  }
}
