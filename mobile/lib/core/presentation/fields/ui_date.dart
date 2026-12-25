import 'package:flutter/widgets.dart';

import '../../domain/calendar.dart';
import '../context.dart';
import '../kit/ui_button.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import '../voice.dart';
import 'field.dart';

enum DateKind { day, minute, time }

/// A day, a day with its hour, or an hour alone, chosen on wheels with the month names people here use.
class UiDate extends StatelessWidget {
  const UiDate({super.key, this.name, this.label, this.icon = 'calendar-days', this.hint, this.kind = DateKind.day, this.min, this.max, this.value, this.onChanged});

  final String? name;
  final String? label;
  final String icon;
  final String? hint;
  final DateKind kind;

  /// The first and last day that make sense, written like the value.
  final String? min;
  final String? max;
  final String? value;
  final ValueChanged<String?>? onChanged;

  String _text(BuildContext context, String value) {
    final show = context.show;
    if (kind == DateKind.time) return show.clockOf(DateTime.parse('2000-01-01T$value'));
    final day = show.date(value.substring(0, 10));
    return kind == DateKind.day ? day : '$day${context.t('common.comma')}${show.clockOf(DateTime.parse(value))}';
  }

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: name,
    value: value,
    onChanged: (now) => onChanged?.call(now as String?),
    builder: (context, link) => FieldFrame(
      link: link,
      label: label,
      icon: icon,
      hint: hint,
      child: Semantics(
        button: true,
        label: label,
        child: GestureDetector(
          behavior: HitTestBehavior.opaque,
          onTap: () async {
            FocusManager.instance.primaryFocus?.unfocus();
            final picked = await openSheet<String>(
              context,
              (_) => _Wheels(kind: kind, value: link.text, min: min, max: max, clearable: !link.isRequired && link.text.isNotEmpty, title: label ?? ''),
            );
            picked == null ? link.leave?.call() : link.change(picked.isEmpty ? null : picked);
          },
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 13),
            child: Text(link.text.isEmpty ? context.t('form.choose') : _text(context, link.text), style: Letter.body.on(link.text.isEmpty ? Shade.hint : Shade.ink)),
          ),
        ),
      ),
    ),
  );
}

class _Wheels extends StatefulWidget {
  const _Wheels({required this.kind, required this.value, required this.title, required this.clearable, this.min, this.max});

  final DateKind kind;
  final String value;
  final String title;
  final bool clearable;
  final String? min;
  final String? max;

  @override
  State<_Wheels> createState() => _WheelsState();
}

class _WheelsState extends State<_Wheels> {
  static const _yearsBack = 40;
  static const _yearsAhead = 6;
  static const _minuteStep = 5;

  late DateTime _now;
  late final int _firstYear = widget.min == null ? Calendar.now.year - _yearsBack : int.parse(widget.min!.substring(0, 4));
  late final int _lastYear = widget.max == null ? Calendar.now.year + _yearsAhead : int.parse(widget.max!.substring(0, 4));

  @override
  void initState() {
    super.initState();
    final start = widget.value.isNotEmpty
        ? widget.value
        : widget.kind == DateKind.time
        ? '09:00'
        : widget.max != null && widget.max!.compareTo(Calendar.minute()) < 0
        ? widget.max!
        : widget.kind == DateKind.day
        ? Calendar.day()
        : '${Calendar.day(1)}T10:00';
    _now = DateTime.parse(switch (widget.kind) {
      DateKind.time => '2000-01-01T${start.substring(0, 5)}Z',
      DateKind.day => '${start.substring(0, 10)}T12:00Z',
      DateKind.minute => '${start.substring(0, 16)}Z',
    });
  }

  int get _days => DateTime.utc(_now.year, _now.month + 1, 0).day;

  void _set({int? year, int? month, int? day, int? hour, int? minute}) {
    final (y, m) = (year ?? _now.year, month ?? _now.month);
    final last = DateTime.utc(y, m + 1, 0).day;
    final d = day ?? _now.day;
    setState(() => _now = DateTime.utc(y, m, d > last ? last : d, hour ?? _now.hour, minute ?? _now.minute));
  }

  String get _written {
    final text = _now.toIso8601String();
    return switch (widget.kind) {
      DateKind.day => text.substring(0, 10),
      DateKind.minute => text.substring(0, 16),
      DateKind.time => text.substring(11, 16),
    };
  }

  bool get _allowed => widget.kind == DateKind.time || (widget.min == null || _written.compareTo(widget.min!) >= 0) && (widget.max == null || _written.compareTo(widget.max!) <= 0);

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final show = context.show;
    final hours = widget.kind != DateKind.day;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 12,
        children: [
          Text(widget.title, style: Letter.heading),
          if (widget.kind != DateKind.time) Text('${show.weekday(_now)}${t('common.comma')}${_now.day} ${show.month(_now.month)} ${_now.year}', style: Letter.note),
          SizedBox(
            height: 190,
            child: Row(
              spacing: 6,
              children: [
                if (widget.kind != DateKind.time) ...[
                  _Wheel(
                    label: t('calendar.day'),
                    count: _days,
                    at: _now.day - 1,
                    text: (at) => '${at + 1}',
                    onAt: (at) => _set(day: at + 1),
                  ),
                  _Wheel(
                    flex: 2,
                    label: t('calendar.month'),
                    count: 12,
                    at: _now.month - 1,
                    text: (at) => show.month(at + 1),
                    onAt: (at) => _set(month: at + 1),
                  ),
                  _Wheel(
                    label: t('calendar.year'),
                    count: _lastYear - _firstYear + 1,
                    at: _now.year - _firstYear,
                    text: (at) => '${_firstYear + at}',
                    onAt: (at) => _set(year: _firstYear + at),
                  ),
                ],
                if (hours) ...[
                  _Wheel(
                    flex: 2,
                    label: t('calendar.hour'),
                    count: 24,
                    at: _now.hour,
                    text: (at) => show.clockOf(DateTime.utc(2000, 1, 1, at)).replaceFirst(':00', ''),
                    onAt: (at) => _set(hour: at),
                  ),
                  _Wheel(
                    label: t('calendar.minute'),
                    count: 60 ~/ _minuteStep,
                    at: _now.minute ~/ _minuteStep,
                    text: (at) => '${at * _minuteStep}'.padLeft(2, '0'),
                    onAt: (at) => _set(minute: at * _minuteStep),
                  ),
                ],
              ],
            ),
          ),
          Row(
            spacing: 10,
            children: [
              Expanded(
                flex: 3,
                child: UiButton(t('phone.choose'), icon: 'check', size: ButtonSize.lg, wide: true, enabled: _allowed, onTap: () => Navigator.of(context).pop(_written)),
              ),
              if (widget.clearable)
                Expanded(
                  flex: 2,
                  child: UiButton(t('common.clear'), size: ButtonSize.lg, wide: true, tone: ButtonTone.soft, onTap: () => Navigator.of(context).pop('')),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Wheel extends StatefulWidget {
  const _Wheel({required this.label, required this.count, required this.at, required this.text, required this.onAt, this.flex = 1});

  final String label;
  final int count;
  final int at;
  final String Function(int at) text;
  final ValueChanged<int> onAt;
  final int flex;

  @override
  State<_Wheel> createState() => _WheelState();
}

class _WheelState extends State<_Wheel> {
  late final _scroll = FixedExtentScrollController(initialItem: widget.at.clamp(0, widget.count - 1));

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Expanded(
    flex: widget.flex,
    child: Semantics(
      label: widget.label,
      value: widget.text(widget.at.clamp(0, widget.count - 1)),
      child: Stack(
        alignment: Alignment.center,
        children: [
          Container(
            height: 44,
            decoration: BoxDecoration(color: Shade.well, borderRadius: Shade.round(12)),
          ),
          ListWheelScrollView.useDelegate(
            controller: _scroll,
            itemExtent: 44,
            diameterRatio: 1.6,
            physics: const FixedExtentScrollPhysics(),
            onSelectedItemChanged: widget.onAt,
            childDelegate: ListWheelChildBuilderDelegate(
              childCount: widget.count,
              builder: (_, at) => Center(child: Text(widget.text(at), maxLines: 1, style: at == widget.at ? Letter.strong.on(Shade.brand) : Letter.label.on(Shade.mute))),
            ),
          ),
        ],
      ),
    ),
  );
}
