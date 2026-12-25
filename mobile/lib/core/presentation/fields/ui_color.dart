import 'package:material_ui/material_ui.dart';

import '../context.dart';
import '../icons/ui_icon.dart';
import '../kit/ui_button.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import '../voice.dart';
import 'field.dart';

/// One colour: a swatch that opens three sliders. With [none] it may also be left out, and says what happens then.
class UiColor extends StatelessWidget {
  const UiColor({
    super.key,
    required this.name,
    this.label,
    this.none,
    this.onChanged,
  });

  final String name;
  final String? label;
  final String? none;
  final ValueChanged<String?>? onChanged;

  static String _hex(Color color) => '#${(color.toARGB32() & 0xFFFFFF).toRadixString(16).padLeft(6, '0')}';

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    onChanged: (now) => onChanged?.call(now as String?),
    builder: (context, link) {
      final chosen = Shade.parse(link.text);
      final now = chosen ?? Shade.brand;
      return FieldFrame(
        link: link,
        label: label,
        child: Semantics(
          button: true,
          label: label,
          child: GestureDetector(
            behavior: HitTestBehavior.opaque,
            onTap: () async {
              final picked = await openSheet<Color>(
                context,
                (_) => _ColorSheet(now, title: label ?? ''),
              );
              if (picked != null) link.change(_hex(picked));
            },
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 9),
              child: Row(
                spacing: 8,
                children: [
                  Container(
                    width: 36,
                    height: 36,
                    decoration: BoxDecoration(
                      color: chosen,
                      borderRadius: Shade.round(10),
                      border: Border.all(color: Shade.line),
                    ),
                    child: chosen == null
                        ? Center(
                            child: UiIcon('plus', size: 22, color: Shade.brand),
                          )
                        : null,
                  ),
                  Expanded(
                    child: chosen == null
                        ? Text(
                            none ?? '',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: Letter.note,
                          )
                        : Text(
                            link.text,
                            maxLines: 1,
                            textDirection: TextDirection.ltr,
                            style: Letter.note.on(Shade.ink),
                          ),
                  ),
                  if (none != null && chosen != null)
                    GestureDetector(
                      behavior: HitTestBehavior.opaque,
                      onTap: () => link.change(null),
                      child: Semantics(
                        button: true,
                        label: context.t('common.clear'),
                        child: SizedBox.square(
                          dimension: 36,
                          child: Center(
                            child: UiIcon('x', size: 20, color: Shade.mute),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),
      );
    },
  );
}

class _ColorSheet extends StatefulWidget {
  const _ColorSheet(this.start, {required this.title});

  final Color start;
  final String title;

  @override
  State<_ColorSheet> createState() => _ColorSheetState();
}

class _ColorSheetState extends State<_ColorSheet> {
  late HSVColor _now = HSVColor.fromColor(widget.start);

  Widget _slider(
    String word,
    double value,
    double most,
    ValueChanged<double> move,
  ) => Row(
    children: [
      SizedBox(
        width: 64,
        child: Text(context.t('phone.$word'), style: Letter.label),
      ),
      Expanded(
        child: Slider(
          value: value,
          max: most,
          activeColor: Shade.brand,
          inactiveColor: Shade.well,
          onChanged: (now) => setState(() => move(now)),
        ),
      ),
    ],
  );

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(20),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        Text(widget.title, style: Letter.heading),
        Container(
          height: 72,
          decoration: BoxDecoration(
            color: _now.toColor(),
            borderRadius: Shade.round(18),
            border: Border.all(color: Shade.line),
          ),
        ),
        _slider('hue', _now.hue, 359, (value) => _now = _now.withHue(value)),
        _slider(
          'strength',
          _now.saturation,
          1,
          (value) => _now = _now.withSaturation(value),
        ),
        _slider(
          'light',
          _now.value,
          1,
          (value) => _now = _now.withValue(value),
        ),
        UiButton(
          context.t('phone.choose'),
          icon: 'check',
          size: ButtonSize.lg,
          wide: true,
          onTap: () => Navigator.of(context).pop(_now.toColor()),
        ),
      ],
    ),
  );
}
