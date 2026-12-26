import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart' show MaterialPage;

import '../core/application/ports.dart';
import '../core/application/session.dart';
import '../core/application/words.dart';
import 'menu.dart';
import 'missing_page.dart';
import 'shell.dart';
import 'stops.dart';
import 'visit.dart';

/// Where the person is and how they get elsewhere.
class AppNavigation implements Navigation {
  AppNavigation(this._session, this._device);

  final Session _session;
  final Device _device;

  static const _quick = Duration(milliseconds: 170);
  static final _guards = {for (final stop in stops) stop.path: stop};

  GlobalKey<NavigatorState> _root = GlobalKey();
  late GoRouter router = _build('/');

  /// The open address, for the marks in both bars.
  final at = ValueNotifier('/');

  BuildContext get context => _root.currentContext!;

  @override
  String get here => at.value;

  String get path => Uri.parse(here).path;

  /// Builds every page again from the start, after the language changed.
  void restart() {
    final now = here;
    _root = GlobalKey();
    router = _build(now);
  }

  GoRouter _build(String start) {
    final made = GoRouter(
      navigatorKey: _root,
      initialLocation: start,
      redirect: _guard,
      errorPageBuilder: (_, state) => NoTransitionPage(
        key: state.pageKey,
        child: const Shell(child: MissingPage()),
      ),
      routes: [
        ShellRoute(
          pageBuilder: (_, _, child) => NoTransitionPage(child: Shell(child: child)),
          routes: [for (final stop in stops) GoRoute(path: stop.path, pageBuilder: (_, state) => _page(state, stop.show(Visit(state))))],
        ),
      ],
    );
    made.routerDelegate.addListener(() => at.value = '${_top(made)}');
    return made;
  }

  static Uri _top(GoRouter router) => router.routerDelegate.currentConfiguration.isEmpty ? Uri(path: '/') : _addresses(router).last;

  /// Every page under the open one, from the first to the open one.
  static List<Uri> _addresses(GoRouter router) {
    final all = router.routerDelegate.currentConfiguration;
    final found = <Uri>[];
    void walk(List<RouteMatchBase> matches) {
      for (final match in matches) {
        switch (match) {
          case ShellRouteMatch(:final matches):
            walk(matches);
          case ImperativeRouteMatch(:final matches):
            found.add(matches.uri);
          default:
            found.add(all.uri);
        }
      }
    }

    walk(all.matches);
    return found.isEmpty ? [all.uri] : found;
  }

  /// Pages of the bars change at once, like tabs. The rest slide in shortly, and an iPhone keeps its swipe back.
  /// A link to the open page with other filters builds it again.
  Page<void> _page(GoRouterState state, Widget page) {
    final child = KeyedSubtree(key: ValueKey(state.uri), child: page);
    if (isRoot(state.uri.path)) return NoTransitionPage(key: state.pageKey, child: child);
    if (defaultTargetPlatform == TargetPlatform.iOS) return MaterialPage(key: state.pageKey, child: child);
    return CustomTransitionPage(
      key: state.pageKey,
      transitionDuration: _quick,
      reverseTransitionDuration: _quick,
      child: child,
      transitionsBuilder: (context, coming, _, child) {
        final from = Directionality.of(context) == TextDirection.rtl ? -0.08 : 0.08;
        final move = coming.drive(Tween(begin: Offset(from, 0), end: Offset.zero).chain(CurveTween(curve: Curves.easeOutCubic)));
        return FadeTransition(
          opacity: coming,
          child: SlideTransition(position: move, child: child),
        );
      },
    );
  }

  /// A page behind a sign-in sends the visitor there first and brings them back after it.
  Future<String?> _guard(BuildContext _, GoRouterState state) async {
    if (plain(state.uri) case final address?) return address;
    final stop = _guards[state.topRoute?.path];
    if (stop == null || stop.isOpen) return null;
    await _session.settle();
    if (!_session.signedIn) return signIn('${state.uri}');
    return stop.permission == null || _session.can(stop.permission!) ? null : missingPath;
  }

  static final _language = RegExp('^/(?:${Words.languages.join('|')})(?=/|\$)');

  /// A link of the site as an address of the app, or null when it is one already. The person reads the page in their own
  /// language, whatever the link names.
  static String? plain(Uri link) {
    final path = link.path.replaceFirst(_language, '');
    final address = '${Uri(path: path.isEmpty ? '/' : path, query: link.hasQuery ? link.query : null)}';
    return address == '$link' ? null : address;
  }

  static String signIn(String next) => '${Uri(path: '/login', queryParameters: {'next': next})}';

  @override
  void go(String path) => router.go(path);

  @override
  void open(String path) {
    if (!path.startsWith('/')) return _device.open(path).ignore();
    if (path == here) return;
    isRoot(Uri.parse(path).path) ? router.go(path) : router.push(path);
  }

  @override
  void back(String fallback) => router.canPop() ? router.pop() : router.go(fallback);

  @override
  void leave(String to) {
    final under = _addresses(router).reversed.skip(1).toList();
    final at = under.indexWhere((address) => address.path == Uri.parse(to).path);
    if (at < 0) return router.canPop() ? router.pushReplacement(to).ignore() : router.go(to);
    for (var pops = 0; pops <= at; pops++) {
      router.pop();
    }
  }
}
