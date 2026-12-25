import 'package:flutter/widgets.dart';

import 'shade.dart';

/// Every size and weight of text. Latin letters and digits come from Jakarta, Arabic from Tajawal.
abstract final class Letter {
  static const family = 'Jakarta';
  static const fallback = ['Tajawal'];

  static const _base = TextStyle(fontFamily: family, fontFamilyFallback: fallback, height: 1.45, fontWeight: FontWeight.w500, leadingDistribution: TextLeadingDistribution.even);

  static final _hero = _base.copyWith(fontSize: 31, fontWeight: FontWeight.w800, height: 1.25);
  static final _title = _base.copyWith(fontSize: 24, fontWeight: FontWeight.w800, height: 1.3);
  static final _heading = _base.copyWith(fontSize: 20, fontWeight: FontWeight.w800, height: 1.35);
  static final _strong = _base.copyWith(fontSize: 17, fontWeight: FontWeight.w700, height: 1.35);
  static final _body = _base.copyWith(fontSize: 17);
  static final _label = _base.copyWith(fontSize: 15.5, fontWeight: FontWeight.w700);
  static final _note = _base.copyWith(fontSize: 14.5);
  static final _tiny = _base.copyWith(fontSize: 13.5);

  static TextStyle get hero => _hero.on(Shade.ink);
  static TextStyle get title => _title.on(Shade.ink);
  static TextStyle get heading => _heading.on(Shade.ink);
  static TextStyle get strong => _strong.on(Shade.ink);
  static TextStyle get body => _body.on(Shade.ink);
  static TextStyle get label => _label.on(Shade.ink);
  static TextStyle get note => _note.on(Shade.mute);
  static TextStyle get tiny => _tiny.on(Shade.mute);
}

extension Tint on TextStyle {
  TextStyle on(Color color) => copyWith(color: color);
  TextStyle get bold => copyWith(fontWeight: FontWeight.w700);
}
