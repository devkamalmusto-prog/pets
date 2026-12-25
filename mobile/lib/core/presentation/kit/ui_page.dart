import 'dart:ui' show SemanticsRole;

import 'package:material_ui/material_ui.dart';

import '../context.dart';
import '../icons/ui_icon.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'ui_basics.dart';
import 'ui_button.dart';

/// The body of every screen. Pulling it down asks the API again.
class UiPage extends StatelessWidget {
  const UiPage({super.key, required this.children, this.spacing = 16});

  final List<Widget> children;
  final double spacing;

  static const _widest = 720.0;

  @override
  Widget build(BuildContext context) => ColoredBox(
    color: Shade.page,
    child: RefreshIndicator(
      color: Shade.brand,
      semanticsLabel: context.t('phone.refresh'),
      onRefresh: () async {
        context.kernel.answers.age();
        await Future<void>.delayed(const Duration(milliseconds: 350));
      },
      child: LayoutBuilder(
        builder: (context, box) {
          final side = box.maxWidth > _widest ? (box.maxWidth - _widest) / 2 : 16.0;
          return ListView.separated(
            physics: const AlwaysScrollableScrollPhysics(),
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: EdgeInsets.fromLTRB(side, 16, side, 28),
            itemCount: children.length,
            separatorBuilder: (_, _) => SizedBox(height: spacing * Shade.spacing),
            // A screen reader stops at every part, not once for the whole panel.
            itemBuilder: (_, at) => Semantics(container: true, explicitChildNodes: true, child: children[at]),
          );
        },
      ),
    ),
  );
}

/// The top of every page. With [back] it also shows the way to the page above.
class UiHead extends StatelessWidget {
  const UiHead(this.title, {super.key, this.sub, this.icon, this.back, this.lead, this.actions = const []});

  final String title;
  final String? sub;
  final String? icon;
  final String? back;
  final Widget? lead;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    spacing: 12,
    children: [
      Row(
        spacing: 12,
        children: [
          if (back != null) UiButton.icon('arrow-left', label: context.t('common.back'), tone: ButtonTone.soft, onTap: () => context.kernel.navigation.back(back!)),
          if (lead != null || (icon != null && back == null)) lead ?? UiWell(icon!, size: 56),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Semantics(header: true, child: Text(title, style: Letter.title)),
                if (sub != null && sub!.isNotEmpty) Text(sub!, style: Letter.note),
              ],
            ),
          ),
        ],
      ),
      if (actions.isNotEmpty) UiWrap(actions),
    ],
  );
}

/// A page with one task on it: where you are, the way back, and one panel.
class UiSheet extends StatelessWidget {
  const UiSheet({super.key, required this.title, required this.children, this.sub, this.icon, this.back, this.lead, this.bare = false});

  final String title;
  final String? sub;
  final String? icon;
  final String? back;
  final Widget? lead;

  /// Without the panel around it.
  final bool bare;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => UiPage(
    children: [
      UiHead(title, sub: sub, icon: icon, back: back, lead: lead),
      if (bare) ...children else UiPanel(children: children),
    ],
  );
}

/// Nothing here yet: why, and what to do about it.
class UiEmpty extends StatelessWidget {
  const UiEmpty({super.key, required this.icon, required this.title, this.body, this.actions = const []});

  final String icon;
  final String title;
  final String? body;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 28, horizontal: 8),
    child: Column(
      spacing: 12,
      children: [
        UiWell(icon, size: 96),
        Text(title, textAlign: TextAlign.center, style: Letter.heading),
        if (body != null) Text(body!, textAlign: TextAlign.center, style: Letter.note),
        if (actions.isNotEmpty) UiWrap(actions, align: WrapAlignment.center),
      ],
    ),
  );
}

/// The shape of a list while it is on its way.
class UiSkeleton extends StatefulWidget {
  const UiSkeleton({super.key, this.rows = 3, this.tall = false});

  final int rows;
  final bool tall;

  @override
  State<UiSkeleton> createState() => _UiSkeletonState();
}

class _UiSkeletonState extends State<UiSkeleton> with SingleTickerProviderStateMixin {
  late final _beat = AnimationController(vsync: this, duration: const Duration(milliseconds: 800))..repeat(reverse: true);

  @override
  void dispose() {
    _beat.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Semantics(
    label: context.t('common.loading'),
    child: FadeTransition(
      opacity: Tween(begin: 0.45, end: 1.0).animate(_beat),
      child: Column(
        spacing: 12,
        children: [
          for (var row = 0; row < widget.rows; row++)
            Container(
              height: widget.tall ? 130 : 68,
              decoration: BoxDecoration(color: Shade.well, borderRadius: Shade.round(20)),
            ),
        ],
      ),
    ),
  );
}

typedef TabItem = ({String key, String label, String icon, int count});

/// Tabs with real icons, one swipe wide.
class UiTabs extends StatefulWidget {
  const UiTabs({super.key, required this.tabs, required this.open, required this.onOpen});

  final List<TabItem> tabs;
  final String open;
  final ValueChanged<String> onOpen;

  @override
  State<UiTabs> createState() => _UiTabsState();
}

class _UiTabsState extends State<UiTabs> {
  static const _slide = Duration(milliseconds: 180);

  final _shown = GlobalKey();

  @override
  void initState() {
    super.initState();
    _reveal(Duration.zero);
  }

  @override
  void didUpdateWidget(UiTabs old) {
    super.didUpdateWidget(old);
    if (old.open != widget.open) _reveal(_slide);
  }

  /// A link may open a tab that stands outside the screen.
  void _reveal(Duration slide) => WidgetsBinding.instance.addPostFrameCallback((_) {
    final tab = _shown.currentContext;
    if (tab == null) return;
    Scrollable.of(tab).position.ensureVisible(tab.findRenderObject()!, alignment: 0.5, duration: slide);
  });

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
    scrollDirection: Axis.horizontal,
    child: Semantics(
      role: SemanticsRole.tabBar,
      explicitChildNodes: true,
      child: Row(
        spacing: 4,
        children: [
          for (final tab in widget.tabs) _Tab(tab, key: tab.key == widget.open ? _shown : ValueKey(tab.key), selected: tab.key == widget.open, onTap: () => widget.onOpen(tab.key)),
        ],
      ),
    ),
  );
}

class _Tab extends StatelessWidget {
  const _Tab(this.tab, {super.key, required this.selected, required this.onTap});

  final TabItem tab;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final ink = selected ? Shade.brand : Shade.mute;
    final shape = RoundedRectangleBorder(borderRadius: Shade.round(16));
    return Semantics(
      role: SemanticsRole.tab,
      selected: selected,
      child: Material(
        color: selected ? Shade.well : Shade.clear,
        shape: shape,
        child: InkWell(
          customBorder: shape,
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Row(
              spacing: 8,
              children: [
                UiIcon(tab.icon, size: 26, color: ink),
                Text(tab.label, style: Letter.label.on(ink)),
                if (tab.count > 0)
                  Container(
                    constraints: const BoxConstraints(minWidth: 24),
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(color: Shade.brand, borderRadius: Shade.round(12)),
                    child: Text(
                      '${tab.count}',
                      textAlign: TextAlign.center,
                      style: Letter.tiny.copyWith(color: Shade.card, fontWeight: FontWeight.w700, height: 1.4),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

typedef TabView = ({String key, String label, String icon, int count, List<Widget> Function(BuildContext context) children});

/// One page split into tabs instead of a long scroll. Only the open tab is built.
class UiTabbed extends StatefulWidget {
  const UiTabbed({super.key, required this.tabs, this.open, this.onOpen, this.panel = true});

  final List<TabView> tabs;

  /// The tab a link asked for.
  final String? open;
  final ValueChanged<String>? onOpen;

  /// Puts tabs and content in one panel.
  final bool panel;

  @override
  State<UiTabbed> createState() => _UiTabbedState();
}

class _UiTabbedState extends State<UiTabbed> {
  late String? _open = widget.open;

  @override
  void didUpdateWidget(UiTabbed old) {
    super.didUpdateWidget(old);
    if (old.open != widget.open) _open = widget.open;
  }

  @override
  Widget build(BuildContext context) {
    final now = widget.tabs.where((tab) => tab.key == _open).firstOrNull ?? widget.tabs.first;
    final parts = [
      UiTabs(
        tabs: [for (final tab in widget.tabs) (key: tab.key, label: tab.label, icon: tab.icon, count: tab.count)],
        open: now.key,
        onOpen: (key) {
          setState(() => _open = key);
          widget.onOpen?.call(key);
        },
      ),
      KeyedSubtree(
        key: ValueKey(now.key),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 14, children: now.children(context)),
      ),
    ];
    return widget.panel ? UiPanel(padding: 14, children: parts) : Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 14, children: parts);
  }
}

typedef StepItem = ({String label, String icon});

/// Where a person is in a longer task.
class UiSteps extends StatelessWidget {
  const UiSteps({super.key, required this.steps, required this.at});

  final List<StepItem> steps;
  final int at;

  @override
  Widget build(BuildContext context) => Row(
    crossAxisAlignment: CrossAxisAlignment.start,
    spacing: 8,
    children: [
      for (final (index, step) in steps.indexed)
        Expanded(
          child: Builder(
            builder: (_) {
              final (bar, ink) = index < at
                  ? (Shade.mint, Shade.mintInk)
                  : index == at
                  ? (Shade.brand, Shade.brand)
                  : (Shade.well, Shade.mute);
              return Semantics(
                selected: index == at,
                child: Column(
                  spacing: 6,
                  children: [
                    Container(
                      height: 5,
                      decoration: BoxDecoration(color: bar, borderRadius: Shade.round(3)),
                    ),
                    UiIcon(index < at ? 'check' : step.icon, size: 24, color: ink),
                    Text(
                      step.label,
                      textAlign: TextAlign.center,
                      style: Letter.tiny.copyWith(color: ink, fontWeight: FontWeight.w700, height: 1.25),
                    ),
                  ],
                ),
              );
            },
          ),
        ),
    ],
  );
}
