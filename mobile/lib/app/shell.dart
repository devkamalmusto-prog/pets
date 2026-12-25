import 'package:material_ui/material_ui.dart';

import '../core/application/ports.dart';
import '../core/domain/shared.dart';
import '../core/presentation/context.dart';
import '../core/presentation/icons/ui_icon.dart';
import '../core/presentation/kit/ui_basics.dart';
import '../core/presentation/kit/ui_brand.dart';
import '../core/presentation/kit/ui_button.dart';
import '../core/presentation/kit/ui_lines.dart';
import '../core/presentation/kit/ui_tap.dart';
import '../core/presentation/theme/letter.dart';
import '../core/presentation/theme/shade.dart';
import '../core/presentation/voice.dart';
import 'app_scope.dart';
import 'menu.dart';

/// What stays while pages change: the bar above, the bar below, and the team's announcement.
class Shell extends StatelessWidget {
  const Shell({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    return ListenableBuilder(
      listenable: Listenable.merge([app.navigation.at, app.kernel.duties]),
      child: child,
      builder: (context, child) {
        final path = app.navigation.path;
        final area = Area.of(path);
        final full = isFull(path);
        // Going back from a link of the bar leads to the first page of its area, and only there out of the app.
        return PopScope(
          canPop: path == area.home,
          onPopInvokedWithResult: (popped, _) => popped ? null : app.navigation.go(area.home),
          child: Scaffold(
            backgroundColor: Shade.page,
            body: Column(
              children: [
                if (!full) ...[_Top(area, path), const _Announcement(), const _Newer()],
                Expanded(child: child!),
              ],
            ),
            bottomNavigationBar: full ? null : _Bar(area, path),
          ),
        );
      },
    );
  }
}

class _Top extends StatelessWidget {
  const _Top(this.area, this.path);

  final Area area;
  final String path;

  static const _height = 60.0;

  @override
  Widget build(BuildContext context) {
    final app = AppScope.of(context);
    final session = context.kernel.session;
    final t = context.t;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: Shade.card,
        border: Border(bottom: BorderSide(color: Shade.line)),
      ),
      child: SafeArea(
        bottom: false,
        child: SizedBox(
          height: _height,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Row(
              spacing: 4,
              children: [
                UiTap(
                  to: '/',
                  color: Shade.clear,
                  label: t('nav.home'),
                  child: const Row(spacing: 8, children: [UiBrand('mark', height: 40), UiBrand('word', height: 28)]),
                ),
                const Spacer(),
                UiButton(t('nav.language'), size: ButtonSize.sm, tone: ButtonTone.ghost, onTap: app.switchLanguage),
                ListenableBuilder(
                  listenable: session,
                  builder: (context, _) => switch (session.me) {
                    null => UiButton(t('nav.login'), icon: 'log-in', size: ButtonSize.sm, to: '/login'),
                    final me => Row(
                      children: [
                        if (session.can(Permission.write)) _Alert('message-circle', label: t('nav.chat'), to: '/chat', count: session.chats),
                        _Alert('bell', label: t('nav.notifications'), to: '/app/notifications', count: session.unread),
                        UiTap(
                          radius: 22,
                          label: t('nav.menu'),
                          color: Shade.clear,
                          onTap: () => openSheet<void>(context, (_) => _Menu(area, path)),
                          child: UiAvatar(media: me.avatar, size: 44, ring: Shade.mint),
                        ),
                      ],
                    ),
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// An icon of the top bar with a dot while something new waits behind it.
class _Alert extends StatelessWidget {
  const _Alert(this.icon, {required this.label, required this.to, required this.count});

  final String icon;
  final String label;
  final String to;
  final ValueNotifier<int> count;

  @override
  Widget build(BuildContext context) => ValueListenableBuilder(
    valueListenable: count,
    builder: (context, count, button) => Stack(
      children: [
        button!,
        if (count > 0) const PositionedDirectional(end: 9, top: 9, child: _Dot()),
      ],
    ),
    child: UiButton.icon(icon, label: label, to: to),
  );
}

class _Dot extends StatelessWidget {
  const _Dot();

  @override
  Widget build(BuildContext context) => IgnorePointer(
    child: Container(
      width: 13,
      height: 13,
      decoration: BoxDecoration(
        color: Shade.red,
        shape: BoxShape.circle,
        border: Border.all(color: Shade.card, width: 2),
      ),
    ),
  );
}

/// One line above everything, switched on in the admin area.
class _Announcement extends StatelessWidget {
  const _Announcement();

  @override
  Widget build(BuildContext context) {
    final banner = context.kernel.platform.banner;
    if (banner.text == null) return const SizedBox.shrink();
    return UiTap(
      radius: 0,
      color: Shade.mint,
      to: banner.link,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          spacing: 10,
          children: [
            UiIcon('megaphone', color: Shade.deep),
            Flexible(child: Text(banner.text!, style: Letter.label.on(Shade.deep))),
          ],
        ),
      ),
    );
  }
}

/// A newer version is out. This one still works, so the line can be put away.
class _Newer extends StatefulWidget {
  const _Newer();

  @override
  State<_Newer> createState() => _NewerState();
}

class _NewerState extends State<_Newer> {
  bool _away = false;

  @override
  Widget build(BuildContext context) {
    final release = context.kernel.platform.setup.release;
    if (_away || release == null || !release.hasNewer) return const SizedBox.shrink();
    final t = context.t;
    return ColoredBox(
      color: Shade.page,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
        child: UiNotice(
          icon: 'download',
          title: t('phone.newer_title', {'version': release.latest}),
          body: release.notes,
          tone: Tone.mint,
          child: Row(
            children: [
              if (release.link != null) UiButton(t('phone.update'), size: ButtonSize.sm, tone: ButtonTone.mint, to: release.link),
              UiButton.icon('x', label: t('common.close'), size: ButtonSize.sm, onTap: () => setState(() => _away = true)),
            ],
          ),
        ),
      ),
    );
  }
}

/// Links around one raised button, under the thumb.
class _Bar extends StatelessWidget {
  const _Bar(this.area, this.path);

  final Area area;
  final String path;

  static const _height = 76.0;

  @override
  Widget build(BuildContext context) {
    final kernel = context.kernel;
    final (links, main) = (barOf(area, kernel, path), mainOf(area, kernel, path));
    final half = main == null ? links.length : (links.length / 2).ceil();
    return DecoratedBox(
      decoration: BoxDecoration(
        color: Shade.card,
        border: Border(top: BorderSide(color: Shade.line)),
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: _height,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 6),
            child: Row(
              children: [
                for (final item in links.take(half)) Expanded(child: _BarLink(item, open: isMarked(item, path))),
                if (main != null) Expanded(child: _BarMain(main)),
                for (final item in links.skip(half)) Expanded(child: _BarLink(item, open: isMarked(item, path))),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _BarLink extends StatelessWidget {
  const _BarLink(this.item, {required this.open});

  final NavItem item;
  final bool open;

  @override
  Widget build(BuildContext context) {
    final ink = open ? Shade.brand : Shade.mute;
    return UiTap(
      to: item.to,
      color: Shade.clear,
      radius: 16,
      selected: open,
      child: SizedBox(
        height: 64,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          spacing: 4,
          children: [
            UiIcon(item.icon, size: 29, color: ink, fill: open ? Shade.well : null),
            Text(item.label, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.tiny.bold.on(ink).copyWith(height: 1.2)),
          ],
        ),
      ),
    );
  }
}

class _BarMain extends StatelessWidget {
  const _BarMain(this.item);

  final NavItem item;

  static const _side = 62.0;
  static const _raised = 28.0;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    label: item.label,
    excludeSemantics: true,
    child: GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: () => context.open(item.to),
      child: Stack(
        clipBehavior: Clip.none,
        alignment: Alignment.topCenter,
        children: [
          Positioned(
            top: -_raised + 8,
            child: Container(
              width: _side,
              height: _side,
              decoration: BoxDecoration(
                color: Shade.brand,
                borderRadius: Shade.round(22),
                border: Border.all(color: Shade.card, width: 5, strokeAlign: BorderSide.strokeAlignOutside),
              ),
              child: Center(child: UiIcon(item.icon, size: 34, color: Shade.white)),
            ),
          ),
          Align(
            alignment: const Alignment(0, 0.72),
            child: Text(item.label, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.tiny.bold.on(Shade.brand).copyWith(height: 1.2)),
          ),
        ],
      ),
    ),
  );
}

/// Everything a person may open, as large tiles.
class _Menu extends StatelessWidget {
  const _Menu(this.area, this.path);

  final Area area;
  final String path;

  @override
  Widget build(BuildContext context) {
    final kernel = context.kernel;
    final t = context.t;
    void leaveFor(void Function() next) {
      Navigator.of(context).pop();
      next();
    }

    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(context).height * 0.86),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 20, 16, 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            UiHeading(kernel.session.me?.name ?? '', icon: 'user'),
            UiGrid(
              columns: 3,
              children: [for (final tile in tilesOf(area, kernel, path)) UiDoor(icon: tile.icon, label: tile.label, onTap: () => leaveFor(() => kernel.navigation.open(tile.to)))],
            ),
            UiButton(
              t('nav.logout'),
              icon: 'log-out',
              tone: ButtonTone.soft,
              size: ButtonSize.lg,
              wide: true,
              onTap: () => leaveFor(() async {
                final sure = await kernel.voice.ask(Question(t('nav.logout_ask'), yes: t('nav.logout_yes'), icon: 'log-out', tone: Tone.brand), kernel.session.leave);
                if (sure) kernel.navigation.go('/');
              }),
            ),
          ],
        ),
      ),
    );
  }
}
