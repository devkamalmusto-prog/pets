import 'package:flutter/widgets.dart';

import '../../application/form_controller.dart';
import '../../domain/json.dart';
import '../../domain/shared.dart';
import '../context.dart';
import '../kit/ui_button.dart';
import '../kit/ui_map.dart';
import '../theme/letter.dart';
import '../theme/shade.dart';
import 'field.dart';
import 'form.dart';
import 'ui_select.dart';
import 'ui_text.dart';

/// Address of anything on the platform, always asked the same way: governorate, city, district, street, spot.
class UiPlace extends StatefulWidget {
  const UiPlace({super.key, this.pin = false, this.street = true, this.pinLabel});

  final bool pin;
  final bool street;
  final String? pinLabel;

  @override
  State<UiPlace> createState() => _UiPlaceState();
}

class _UiPlaceState extends State<UiPlace> {
  GeoPoint? _governorate;
  GeoPoint? _city;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final form = FormScope.maybeOf(context)!.form;
    return ListenableBuilder(
      listenable: form.cell('governorate_id'),
      builder: (context, _) {
        final governorate = form.text('governorate_id');
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            UiSelect(
              name: 'governorate_id',
              list: 'governorates',
              icon: 'map',
              label: t('place.governorate'),
              // A city belongs to one governorate, so a new governorate empties it.
              onChanged: (_) => form['city_id'] == null ? null : form.change('city_id', null),
              onOption: (option) => setState(() {
                _governorate = option?.location;
                _city = null;
              }),
            ),
            UiSelect(
              name: 'city_id',
              list: 'cities',
              icon: 'building-2',
              parent: governorate,
              needsParent: true,
              label: t('place.city'),
              placeholder: governorate == null ? t('place.governorate_first') : null,
              onOption: (option) => setState(() => _city = option?.location),
            ),
            UiText(name: 'district', icon: 'map-pinned', label: t('place.district'), length: 80),
            if (widget.street) UiText(name: 'address', icon: 'navigation', label: t('place.street'), length: 200),
            if (widget.pin) UiPin(name: 'location', label: widget.pinLabel, center: _city ?? _governorate),
          ],
        );
      },
    );
  }
}

/// One spot on the map, by touch or from the phone.
class UiPin extends StatefulWidget {
  const UiPin({super.key, this.name, this.label, this.center, this.value, this.onChanged});

  final String? name;
  final String? label;
  final GeoPoint? center;
  final GeoPoint? value;
  final ValueChanged<GeoPoint?>? onChanged;

  @override
  State<UiPin> createState() => _UiPinState();
}

class _UiPinState extends State<UiPin> {
  bool _finding = false;

  Future<void> _here(FieldLink link) async {
    final kernel = context.kernel;
    setState(() => _finding = true);
    final found = await kernel.device.locate();
    if (!mounted) return;
    setState(() => _finding = false);
    found == null ? kernel.voice.say(kernel.words('errors.no_location'), bad: true) : link.change(found);
  }

  @override
  Widget build(BuildContext context) => FieldBinding(
    name: widget.name,
    value: widget.value,
    onChanged: (now) => widget.onChanged?.call(now as GeoPoint?),
    builder: (context, link) {
      final picked = link.value is Json ? GeoPoint(link.value! as Json) : null;
      final bad = link.status.state == FieldState.bad;
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 8,
        children: [
          Row(
            children: [
              Expanded(child: Text(widget.label ?? context.t('place.pin'), style: Letter.label)),
              UiButton(context.t('place.here'), icon: 'locate-fixed', size: ButtonSize.sm, tone: ButtonTone.soft, busy: _finding, onTap: () => _here(link)),
            ],
          ),
          UiMap(picked: picked, center: widget.center, onPick: link.change, height: 260),
          Text(
            link.status.message.isNotEmpty ? link.status.message : context.t(picked == null ? 'place.pin_hint' : 'place.pinned'),
            style: Letter.tiny.copyWith(color: bad ? Shade.red : Shade.mute, fontWeight: bad ? FontWeight.w700 : null),
          ),
        ],
      );
    },
  );
}
