import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../application/ports.dart';
import 'context.dart';
import 'icons/ui_icon.dart';
import 'kit/ui_basics.dart';
import 'kit/ui_button.dart';
import 'theme/letter.dart';
import 'theme/shade.dart';

class ToastNote {
  const ToastNote(this.text, {this.bad = false, this.undo, this.link});

  final String text;
  final bool bad;
  final Future<void> Function()? undo;
  final (String, String)? link;
}

/// Questions rise from below, short messages float over the bar.
class AppVoice implements Voice {
  AppVoice(this._root, this._done);

  final BuildContext Function() _root;
  final String Function() _done;

  static const _stay = Duration(seconds: 6);

  final note = ValueNotifier<ToastNote?>(null);
  Timer? _timer;

  @override
  Future<bool> ask(Question question, [Future<void> Function()? run]) async => await openSheet<bool>(_root(), (_) => _QuestionSheet(question, run ?? () async {})) ?? false;

  @override
  void say(String? text, {bool bad = false, Future<void> Function()? undo, (String, String)? link}) {
    _timer?.cancel();
    note.value = ToastNote(text == null || text.isEmpty ? _done() : text, bad: bad, undo: undo, link: link);
    _timer = Timer(_stay, hush);
  }

  @override
  void hush() => note.value = null;
}

/// Every window of the app: a sheet from below, under the thumb. A message still floating there makes way.
Future<T?> openSheet<T>(BuildContext context, WidgetBuilder builder) {
  context.kernel.voice.hush();
  return showModalBottomSheet<T>(
    context: context,
    useRootNavigator: true,
    isScrollControlled: true,
    backgroundColor: Shade.card,
    barrierColor: Shade.veil,
    sheetAnimationStyle: const AnimationStyle(duration: Duration(milliseconds: 200), reverseDuration: Duration(milliseconds: 140)),
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
    builder: (context) => Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: SafeArea(top: false, child: builder(context)),
    ),
  );
}

class _QuestionSheet extends StatefulWidget {
  const _QuestionSheet(this.question, this.run);

  final Question question;
  final Future<void> Function() run;

  @override
  State<_QuestionSheet> createState() => _QuestionSheetState();
}

class _QuestionSheetState extends State<_QuestionSheet> {
  bool _busy = false;

  Future<void> _agree() async {
    setState(() => _busy = true);
    try {
      await widget.run();
    } finally {
      if (mounted) Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final question = widget.question;
    return PopScope(
      canPop: !_busy,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 24, 20, 16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            Center(child: UiWell(question.icon, size: 88, tone: question.tone)),
            Text(question.title, textAlign: TextAlign.center, style: Letter.heading),
            if (question.body != null) Text(question.body!, textAlign: TextAlign.center, style: Letter.note),
            const SizedBox(height: 2),
            Row(
              spacing: 10,
              children: [
                Expanded(
                  flex: 3,
                  child: UiButton(question.yes, size: ButtonSize.lg, wide: true, tone: question.tone == Tone.red ? ButtonTone.red : ButtonTone.mint, busy: _busy, onTap: _agree),
                ),
                Expanded(
                  flex: 2,
                  child: UiButton(
                    context.t('common.cancel'),
                    size: ButtonSize.lg,
                    wide: true,
                    tone: ButtonTone.soft,
                    enabled: !_busy,
                    onTap: () => Navigator.of(context).pop(false),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// The message on screen, over everything else.
class ToastHost extends StatelessWidget {
  const ToastHost({super.key, required this.voice, required this.child});

  final AppVoice voice;
  final Widget child;

  @override
  Widget build(BuildContext context) => Stack(
    children: [
      child,
      Positioned(
        left: 12,
        right: 12,
        bottom: MediaQuery.paddingOf(context).bottom + 92,
        child: ValueListenableBuilder(
          valueListenable: voice.note,
          builder: (context, note, _) => AnimatedSwitcher(
            duration: const Duration(milliseconds: 180),
            child: note == null ? const SizedBox.shrink() : _Toast(note, voice, key: ObjectKey(note)),
          ),
        ),
      ),
    ],
  );
}

class _Toast extends StatelessWidget {
  const _Toast(this.note, this.voice, {super.key});

  final ToastNote note;
  final AppVoice voice;

  @override
  Widget build(BuildContext context) => Semantics(
    liveRegion: true,
    child: Material(
      color: note.bad ? Shade.red : Shade.ink,
      borderRadius: Shade.round(18),
      child: InkWell(
        borderRadius: Shade.round(18),
        onTap: voice.hush,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(
            spacing: 10,
            children: [
              UiIcon(note.bad ? 'circle-alert' : 'circle-check', size: 26, color: Shade.card),
              Expanded(child: Text(note.text, style: Letter.label.on(Shade.card))),
              if (note.link case (final label, final path))
                UiButton(
                  label,
                  size: ButtonSize.sm,
                  tone: ButtonTone.light,
                  onTap: () {
                    voice.hush();
                    context.kernel.navigation.open(path);
                  },
                ),
              if (note.undo != null)
                UiButton(
                  context.t('common.undo'),
                  icon: 'undo-2',
                  size: ButtonSize.sm,
                  tone: ButtonTone.light,
                  onTap: () {
                    voice.hush();
                    note.undo!();
                  },
                ),
            ],
          ),
        ),
      ),
    ),
  );
}
