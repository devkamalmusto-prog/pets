import 'package:material_ui/material_ui.dart';

import '../core/application/platform.dart';
import '../core/presentation/context.dart';
import '../core/presentation/kit/ui_brand.dart';
import '../core/presentation/kit/ui_button.dart';
import '../core/presentation/kit/ui_page.dart';
import '../core/presentation/theme/shade.dart';

/// Stands in front of the whole app while this version is stopped or the platform is closed.
class GatePage extends StatefulWidget {
  const GatePage({super.key, required this.onTeam});

  /// The team signs in even while the platform is closed.
  final VoidCallback onTeam;

  @override
  State<GatePage> createState() => _GatePageState();
}

class _GatePageState extends State<GatePage> {
  bool _busy = false;

  Future<void> _retry() async {
    final kernel = context.kernel;
    setState(() => _busy = true);
    await kernel.platform.load().catchError(kernel.explain);
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final platform = context.kernel.platform;
    final t = context.t;
    final stopped = platform.gate == Gate.stopped;
    return Scaffold(
      backgroundColor: Shade.page,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Column(
              spacing: 24,
              children: [
                const UiBrand('mark', height: 72),
                UiEmpty(
                  icon: stopped ? 'smartphone' : 'wrench',
                  title: t(stopped ? 'phone.stopped_title' : 'errors.closed_title'),
                  body: platform.reason ?? t(stopped ? 'phone.stopped_body' : 'errors.closed_body'),
                  actions: [
                    if (stopped && platform.link != null)
                      UiButton(t('phone.update'), icon: 'download', size: ButtonSize.lg, onTap: () => context.kernel.device.open(platform.link!)),
                    UiButton(t('common.retry'), icon: 'rotate-cw', size: ButtonSize.lg, tone: ButtonTone.soft, busy: _busy, onTap: _retry),
                    if (!stopped) UiButton(t('nav.login'), icon: 'log-in', size: ButtonSize.lg, tone: ButtonTone.ghost, onTap: widget.onTeam),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
