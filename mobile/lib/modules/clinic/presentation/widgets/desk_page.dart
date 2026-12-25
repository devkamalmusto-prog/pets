import '../../../../core/presentation/ui.dart';
import '../../application/clinic_api.dart';
import '../../domain/clinic.dart';
import '../../domain/duties.dart';

/// Every page of a desk: it knows the practice and what the reader may do there, and the menus follow it.
class DeskPage extends StatefulWidget {
  const DeskPage(
    this.id, {
    super.key,
    required this.title,
    required this.icon,
    required this.children,
    this.sub,
    this.back,
    this.isHome = false,
    this.actions,
    this.beside = const [],
    this.bare = false,
  });

  final String id;
  final String title;
  final String icon;
  final String? sub;

  /// A page with one thing to do goes back here when it is done.
  final String? back;

  /// The page a desk opens on.
  final bool isHome;
  final List<Widget> Function(BuildContext context, Desk desk)? actions;
  final List<Widget> Function(BuildContext context, Desk desk) children;
  final List<Endpoint<Object?>> beside;

  /// The children bring panels of their own.
  final bool bare;

  @override
  State<DeskPage> createState() => _DeskPageState();
}

class _DeskPageState extends State<DeskPage> {
  void _learn(Desk desk) {
    final kernel = context.kernel;
    final known = kernel.duties.value[desk.id];
    if ('$known' == '${desk.abilities}') return;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      kernel.duties.value = {...kernel.duties.value, desk.id: desk.abilities};
      if (!mounted || !widget.isHome || desk.may('desk')) return;
      // The desk opens on the day's list. Someone who only answers messages starts there instead.
      final first = deskLinks.where((link) => desk.may(link.$4)).firstOrNull;
      if (first != null) kernel.navigation.go('/desk/${desk.id}${first.$1}');
    });
  }

  @override
  Widget build(BuildContext context) => LoadPage(
    DeskApi(widget.id).one,
    beside: widget.beside,
    builder: (context, desk) {
      _learn(desk);
      final actions = widget.actions?.call(context, desk) ?? const <Widget>[];
      final children = widget.children(context, desk);
      return widget.back == null
          ? UiPage(
              children: [
                UiHead(widget.title, sub: widget.sub ?? desk.name, icon: widget.icon, actions: actions),
                ...children,
              ],
            )
          : UiSheet(
              title: widget.title,
              sub: widget.sub ?? desk.name,
              icon: widget.icon,
              back: widget.back!,
              bare: widget.bare,
              children: [if (actions.isNotEmpty) UiWrap(actions), ...children],
            );
    },
  );
}
