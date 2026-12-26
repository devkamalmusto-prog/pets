import 'dart:async';

import 'package:flutter/widgets.dart';

import '../../domain/json.dart';
import '../../domain/shared.dart';
import '../context.dart';
import '../kit/ui_basics.dart';
import '../kit/ui_button.dart';
import '../looks.dart';
import 'ui_select.dart';
import 'ui_text.dart';

/// One filter bar for every list. The words are always in sight, the rest opens in place.
/// [filters] holds every filter the list knows, with an empty value when it is not used.
class UiFilters extends StatefulWidget {
  const UiFilters({super.key, required this.filters, required this.onChanged, this.placeholder, this.sorts = const [], this.marks = const {}});

  final Json filters;
  final ValueChanged<Json> onChanged;
  final String? placeholder;
  final List<String> sorts;
  final Map<String, String> marks;

  @override
  State<UiFilters> createState() => _UiFiltersState();
}

class _UiFiltersState extends State<UiFilters> {
  static const _pause = Duration(milliseconds: 350);
  static const _flags = {
    'emergency': 'ambulance',
    'open_now': 'clock',
    'bookable': 'calendar-check',
    'verified': 'badge-check',
    'photos': 'camera',
    'seeks_mate': 'heart',
    'free': 'hand-heart',
  };

  /// Choices with a few fixed answers. Their words are in the language files under the same names.
  static const _fixed = <String, (String icon, Map<String, String> answers)>{
    'gender': ('venus', Looks.genders),
    'age': ('cake', {'young': 'cake', 'adult': 'cake', 'senior': 'cake'}),
    'comfort': ('house-heart', Looks.comforts),
    'rating': ('star', {'4': 'star', '3': 'star', '2': 'star'}),
    'period': ('calendar-days', {'day': 'calendar-days', 'week': 'calendar-days', 'month': 'calendar-days', 'year': 'calendar-days'}),
  };

  /// A new choice empties what stood under the old one.
  static const _under = {'governorate_id': 'city_id', 'species_id': 'breed_id'};

  bool _open = false;
  bool _finding = false;
  Timer? _timer;
  late String _term = _at('q');

  String _at(String name) => '${widget.filters[name] ?? ''}';
  bool _has(String name) => widget.filters.containsKey(name);
  bool get _near => _at('lat').isNotEmpty;

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _set(Json now) => widget.onChanged({
    ...widget.filters,
    for (final name in now.keys)
      if (_under[name] case final below? when _has(below)) below: '',
    ...now,
  });

  void _type(String now) {
    _term = now;
    _timer?.cancel();
    _timer = Timer(_pause, () => _set({'q': now.trim()}));
  }

  Future<void> _nearMe() async {
    if (_near) return _set({'lat': '', 'lng': '', 'km': '', if (_at('sort') == 'nearest') 'sort': ''});
    setState(() => _finding = true);
    final kernel = context.kernel;
    final at = await kernel.device.locate();
    if (!mounted) return;
    setState(() => _finding = false);
    if (at == null) return kernel.voice.say(kernel.words('errors.no_location'), bad: true);
    _set({'lat': at.lat, 'lng': at.lng, 'km': 30});
  }

  void _clear() {
    _timer?.cancel();
    setState(() => _term = '');
    widget.onChanged({for (final name in widget.filters.keys) name: ''});
  }

  Widget _select(String name, String icon, String label, {String? list, List<Option>? options, String? under}) => UiSelect(
    key: ValueKey(name),
    list: list,
    options: options,
    icon: icon,
    parent: under == null ? null : _at(under),
    needsParent: under != null,
    placeholder: label,
    value: _at(name),
    onChanged: (value) => _set({name: value ?? ''}),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final searches = _has('q');
    final active = widget.filters.values.any((value) => value != null && value != '');
    final choices = [
      if (_has('governorate_id')) _select('governorate_id', 'map', t('place.governorate'), list: 'governorates'),
      if (_has('city_id')) _select('city_id', 'building-2', t('place.town'), list: 'cities', under: 'governorate_id'),
      if (_has('species_id')) _select('species_id', 'paw-print', t('filters.species'), list: 'species'),
      if (_has('breed_id')) _select('breed_id', 'dna', t('filters.breed'), list: 'breeds', under: 'species_id'),
      if (_has('service_id')) _select('service_id', 'list-checks', t('filters.service'), list: 'services'),
      if (_has('specialty_id')) _select('specialty_id', 'stethoscope', t('filters.specialty'), list: 'specialties'),
      if (_has('mark') && widget.marks.isNotEmpty)
        _select('mark', 'tag', t('filters.mark'), options: [for (final MapEntry(:key, :value) in widget.marks.entries) Option.of(key, t('mark.$key'), icon: value)]),
      for (final MapEntry(key: name, value: (icon, answers)) in _fixed.entries)
        if (_has(name))
          _select(
            name,
            icon,
            t('filters.$name'),
            options: [for (final MapEntry(:key, :value) in answers.entries) Option.of(key, t(name == 'comfort' ? 'mark.$key' : 'filters.${name}_of.$key'), icon: value)],
          ),
      if (_has('sort') && widget.sorts.isNotEmpty)
        _select(
          'sort',
          'arrow-down-wide-narrow',
          t('filters.sort'),
          options: [
            for (final sort in widget.sorts)
              if (sort != 'nearest' || _near) Option.of(sort, t('filters.sort_of.$sort'), icon: Looks.sorts[sort]),
          ],
        ),
      for (final MapEntry(:key, :value) in _flags.entries)
        if (_has(key))
          UiButton(
            t('filters.$key'),
            key: ValueKey(key),
            icon: value,
            size: ButtonSize.lg,
            wide: true,
            tone: _at(key).isEmpty ? ButtonTone.line : ButtonTone.mint,
            onTap: () => _set({key: _at(key).isEmpty ? '1' : ''}),
          ),
    ];
    final more = searches
        ? UiButton.icon('sliders-horizontal', label: t('common.filters'), size: ButtonSize.lg, tone: ButtonTone.soft, onTap: () => setState(() => _open = !_open))
        : Expanded(
            child: UiButton(t('common.filters'), icon: 'sliders-horizontal', size: ButtonSize.lg, wide: true, tone: ButtonTone.soft, onTap: () => setState(() => _open = !_open)),
          );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        Row(
          spacing: 8,
          children: [
            if (searches)
              Expanded(
                child: UiText(kind: TextKind.search, icon: 'search', placeholder: widget.placeholder ?? t('common.search'), value: _term, onChanged: _type),
              ),
            if (_has('lat'))
              UiButton.icon('locate-fixed', label: t('common.near_me'), size: ButtonSize.lg, tone: _near ? ButtonTone.mint : ButtonTone.soft, busy: _finding, onTap: _nearMe),
            if (choices.isNotEmpty) more,
            if (active) UiButton.icon('x', label: t('common.clear_filters'), size: ButtonSize.lg, onTap: _clear),
          ],
        ),
        if (_open && choices.isNotEmpty) UiPanel(padding: 12, spacing: 10, children: choices),
      ],
    );
  }
}
