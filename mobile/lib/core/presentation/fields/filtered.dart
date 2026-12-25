import 'package:flutter/widgets.dart';

import '../../domain/json.dart';
import '../kit/ui_page.dart';
import 'ui_filters.dart';

/// Keeps the filters of a list and hands them to it as a query. A link may open it already filtered.
class Filtered extends StatefulWidget {
  const Filtered(this.names, {super.key, this.start, this.placeholder, this.above, required this.builder});

  final List<String> names;
  final String? Function(String name)? start;
  final String? placeholder;

  /// Stands over the filters, such as the tabs of a kind.
  final Widget? above;
  final Widget Function(BuildContext context, Json query) builder;

  @override
  State<Filtered> createState() => _FilteredState();
}

class _FilteredState extends State<Filtered> {
  late Json _filters = {for (final name in widget.names) name: widget.start?.call(name) ?? ''};

  Json get _query => {
    for (final MapEntry(:key, :value) in _filters.entries)
      if ('$value'.isNotEmpty) key: value,
  };

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 14,
    children: [
      ?widget.above,
      UiFilters(filters: _filters, placeholder: widget.placeholder, onChanged: (now) => setState(() => _filters = now)),
      widget.builder(context, _query),
    ],
  );
}

/// Tabs over a list that choose one kind of its rows.
class Kinds extends StatefulWidget {
  const Kinds({super.key, required this.kinds, required this.builder, this.open});

  /// The first one means all of them.
  final List<({String key, String label, String icon, int count})> kinds;
  final String? open;
  final Widget Function(BuildContext context, Widget tabs, String? kind) builder;

  @override
  State<Kinds> createState() => _KindsState();
}

class _KindsState extends State<Kinds> {
  late String _open = widget.kinds.any((kind) => kind.key == widget.open) ? widget.open! : widget.kinds.first.key;

  @override
  Widget build(BuildContext context) => widget.builder(
    context,
    UiTabs(tabs: widget.kinds, open: _open, onOpen: (key) => setState(() => _open = key)),
    _open == widget.kinds.first.key ? null : _open,
  );
}
