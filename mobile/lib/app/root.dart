import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../core/application/platform.dart';
import '../core/domain/shared.dart';
import '../core/presentation/context.dart';
import '../core/presentation/theme/shade.dart';
import '../core/presentation/theme/theme.dart';
import '../core/presentation/voice.dart';
import 'app.dart';
import 'app_scope.dart';
import 'gate_page.dart';

/// The first widget: language, colours, the message over every page, and the gate in front of them.
class PetyRoot extends StatefulWidget {
  const PetyRoot(this.app, {super.key});

  final PetyApp app;

  @override
  State<PetyRoot> createState() => _PetyRootState();
}

class _PetyRootState extends State<PetyRoot> {
  static const _largest = 1.35;

  PetyApp get _app => widget.app;
  late final _life = AppLifecycleListener(onResume: _app.wake, onPause: _app.live.rest);

  @override
  void initState() {
    super.initState();
    _life;
    _app.addListener(_repaint);
  }

  @override
  void dispose() {
    _life.dispose();
    _app.removeListener(_repaint);
    super.dispose();
  }

  /// Colours are read while drawing, so a change of them draws everything once more.
  void _repaint() {
    void again(Element element) {
      element.markNeedsBuild();
      element.visitChildren(again);
    }

    context.visitChildElements(again);
    setState(() {});
  }

  bool get _shut => switch (_app.platform.gate) {
    Gate.open => false,
    Gate.stopped => true,
    Gate.closed => !_app.session.can(Permission.admin) && _app.navigation.path != '/login',
  };

  @override
  Widget build(BuildContext context) => KernelScope(
    kernel: _app.kernel,
    child: AppScope(
      app: _app,
      child: MaterialApp.router(
        key: ValueKey(_app.locale),
        title: _app.platform.name,
        debugShowCheckedModeBanner: false,
        theme: petyTheme(),
        locale: Locale(_app.locale),
        supportedLocales: const [Locale('ar'), Locale('en')],
        localizationsDelegates: GlobalMaterialLocalizations.delegates,
        routerConfig: _app.navigation.router,
        builder: (context, page) => AnnotatedRegion(
          value: SystemUiOverlayStyle.dark.copyWith(statusBarColor: Shade.clear, systemNavigationBarColor: Shade.card),
          child: MediaQuery.withClampedTextScaling(
            minScaleFactor: Shade.letters,
            maxScaleFactor: _largest * Shade.letters,
            child: ToastHost(
              voice: _app.voice,
              child: ListenableBuilder(
                listenable: Listenable.merge([_app.session, _app.navigation.at]),
                child: page,
                // The page stays alive behind the gate, so nothing is lost when it opens again.
                builder: (_, page) => Stack(
                  children: [
                    page!,
                    if (_shut) GatePage(onTeam: () => _app.navigation.go('/login')),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    ),
  );
}
