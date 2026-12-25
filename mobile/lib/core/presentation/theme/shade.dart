import 'package:flutter/widgets.dart';

import '../../application/ports.dart';
import '../../domain/json.dart';

/// The colours and roundness of the platform, the same on every screen and on the web. The team may change each one, so
/// nothing keeps a copy: a widget reads them while it is drawn.
abstract final class Shade {
  static Color brand = const Color(0xFF3E0A69);
  static Color brandLight = const Color(0xFF5C1A8C);
  static Color deep = const Color(0xFF17042B);
  static Color white = const Color(0xFFFFFFFF);
  static Color ink = const Color(0xFF2A0B45);
  static Color mute = const Color(0xFF66547A);
  static Color page = const Color(0xFFF8F4FF);
  static Color card = const Color(0xFFFFFFFF);
  static Color well = const Color(0xFFEFE3FA);
  static Color wellDark = const Color(0xFFE2CFF4);
  static Color line = const Color(0xFFE3D6F0);
  static Color edge = const Color(0xFFA893BD);
  static Color mint = const Color(0xFF4DC09C);
  static Color mintInk = const Color(0xFF0B5F47);
  static Color mintWell = const Color(0xFFDCF4EC);
  static Color red = const Color(0xFFC4204A);
  static Color redWell = const Color(0xFFFDE6EC);
  static Color amber = const Color(0xFFF0A23C);
  static Color amberInk = const Color(0xFF7D4300);
  static Color amberWell = const Color(0xFFFFEED6);
  static Color male = const Color(0xFF7FC4FF);
  static Color female = const Color(0xFFFF9DC2);

  // Mixed from the ones above.
  static Color hint = const Color(0xFF7A698C);
  static Color good = const Color(0xFF1D8F6D);
  static Color off = const Color(0xFFECE6F2);
  static Color veil = const Color(0x992A0B45);

  static const clear = Color(0x00FFFFFF);

  static double _corners = 1;
  static double icons = 1;
  static double letters = 1;
  static double spacing = 1;

  /// Rounded corners, as round as the team likes them.
  static BorderRadius round(double radius) => BorderRadius.circular(radius * _corners);

  /// Puts the team's colours and sizes over the designed ones.
  static void paint(Json look) {
    Color or(String key, Color designed) => parse(look.maybe(key)) ?? designed;
    double part(String key) => (look.number(key) ?? 100) / 100;
    brand = or('brand', const Color(0xFF3E0A69));
    brandLight = or('brand_2', const Color(0xFF5C1A8C));
    deep = or('deep', const Color(0xFF17042B));
    white = or('white', const Color(0xFFFFFFFF));
    ink = or('ink', const Color(0xFF2A0B45));
    mute = or('mute', const Color(0xFF66547A));
    page = or('page', const Color(0xFFF8F4FF));
    card = or('card', const Color(0xFFFFFFFF));
    well = or('well', const Color(0xFFEFE3FA));
    wellDark = or('well_2', const Color(0xFFE2CFF4));
    line = or('line', const Color(0xFFE3D6F0));
    edge = or('edge', const Color(0xFFA893BD));
    mint = or('mint', const Color(0xFF4DC09C));
    mintInk = or('mint_ink', const Color(0xFF0B5F47));
    mintWell = or('mint_well', const Color(0xFFDCF4EC));
    red = or('red', const Color(0xFFC4204A));
    redWell = or('red_well', const Color(0xFFFDE6EC));
    amber = or('amber', const Color(0xFFF0A23C));
    amberInk = or('amber_ink', const Color(0xFF7D4300));
    amberWell = or('amber_well', const Color(0xFFFFEED6));
    male = or('male', const Color(0xFF7FC4FF));
    female = or('female', const Color(0xFFFF9DC2));
    hint = Color.lerp(card, mute, 0.86)!;
    good = Color.lerp(mint, mintInk, 0.62)!;
    off = Color.lerp(line, well, 0.7)!;
    veil = ink.withValues(alpha: 0.6);
    _corners = part('corners');
    icons = part('icons');
    letters = part('letters');
    spacing = part('spacing');
  }

  /// Background and ink of each tone.
  static (Color, Color) of(Tone tone) => switch (tone) {
    Tone.brand => (well, brand),
    Tone.mint => (mintWell, mintInk),
    Tone.red => (redWell, red),
    Tone.amber => (amberWell, amberInk),
  };

  static final _hex = RegExp(r'^#[0-9a-fA-F]{6}$');

  /// A colour written as #rrggbb.
  static Color? parse(String? hex) => hex == null || !_hex.hasMatch(hex) ? null : Color(0xFF000000 | int.parse(hex.substring(1), radix: 16));

  static String hexOf(Color color) => '#${(color.toARGB32() & 0xFFFFFF).toRadixString(16).padLeft(6, '0')}';
}
