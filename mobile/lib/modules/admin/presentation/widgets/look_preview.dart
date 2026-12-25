import 'dart:math';

import '../../../../core/presentation/ui.dart';

/// The colours on real parts, before they are saved, and a warning where words become hard to read.
class LookPreview extends StatefulWidget {
  const LookPreview(this.form, {super.key, required this.onChanged});

  final FormController form;

  /// The app puts the colours on and draws itself again.
  final VoidCallback onChanged;

  @override
  State<LookPreview> createState() => _LookPreviewState();
}

class _LookPreviewState extends State<LookPreview> {
  /// Words, and the ground they stand on.
  static const _pairs = [
    ('white', 'brand'),
    ('ink', 'page'),
    ('mute', 'card'),
    ('brand', 'well'),
    ('deep', 'mint'),
    ('mint_ink', 'mint_well'),
    ('white', 'red'),
    ('red', 'red_well'),
    ('amber_ink', 'amber_well'),
  ];

  /// What words need to be read by everyone.
  static const _least = 4.5;

  bool _waiting = false;

  /// The buttons are only looked at.
  static void _nothing() {}

  @override
  void initState() {
    super.initState();
    widget.form.addListener(_follow);
  }

  @override
  void dispose() {
    widget.form.removeListener(_follow);
    super.dispose();
  }

  /// One picture for all changes of a moment.
  void _follow() {
    if (_waiting) return;
    _waiting = true;
    WidgetsBinding.instance
      ..addPostFrameCallback((_) {
        _waiting = false;
        if (mounted) widget.onChanged();
      })
      ..ensureVisualUpdate();
  }

  double _contrast(String one, String other) {
    double light(String name) => (Shade.parse(widget.form.text(name)) ?? Shade.white).computeLuminance() + 0.05;
    final (first, second) = (light(one), light(other));
    return max(first, second) / min(first, second);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiPanel(
      color: Shade.page,
      children: [
        ExcludeSemantics(
          child: IgnorePointer(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 12,
              children: [
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(color: Shade.brand, borderRadius: Shade.round(18)),
                  child: Row(
                    spacing: 12,
                    children: [
                      UiIcon('paw-print', size: 38, color: Shade.white),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(t('home.sample.dog'), style: Letter.heading.on(Shade.white)),
                            Text(t('home.sample.dog_breed'), style: Letter.note.on(Shade.white)),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                UiWrap([
                  UiButton(t('common.save'), icon: 'check', size: ButtonSize.sm, onTap: _nothing),
                  UiButton(t('common.add'), icon: 'plus', size: ButtonSize.sm, tone: ButtonTone.mint, onTap: _nothing),
                  UiButton(t('common.edit'), icon: 'pencil', size: ButtonSize.sm, tone: ButtonTone.soft, onTap: _nothing),
                  UiButton(t('common.delete'), icon: 'trash-2', size: ButtonSize.sm, tone: ButtonTone.red, onTap: _nothing),
                ]),
                UiWrap([
                  UiTag(t('control.sample.plain')),
                  UiTag(t('control.sample.good'), icon: 'circle-check', tone: TagTone.mint),
                  UiTag(t('control.sample.soon'), icon: 'clock', tone: TagTone.amber),
                  UiTag(t('pet.status.lost'), icon: 'siren', tone: TagTone.red),
                ]),
              ],
            ),
          ),
        ),
        for (final (words, ground) in _pairs)
          if (_contrast(words, ground) < _least)
            Row(
              spacing: 8,
              children: [
                UiIcon('triangle-alert', color: Shade.red),
                Expanded(child: Text(t('control.weak', {'words': t('control.field.$words'), 'ground': t('control.field.$ground')}), style: Letter.label.on(Shade.red))),
              ],
            ),
      ],
    );
  }
}
