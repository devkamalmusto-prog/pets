import 'package:material_ui/material_ui.dart';

import 'letter.dart';
import 'shade.dart';

ThemeData petyTheme() => ThemeData(
  useMaterial3: true,
  scaffoldBackgroundColor: Shade.page,
  splashFactory: InkSparkle.splashFactory,
  splashColor: Shade.brand.withValues(alpha: 0.08),
  highlightColor: Shade.brand.withValues(alpha: 0.05),
  fontFamily: Letter.family,
  fontFamilyFallback: Letter.fallback,
  colorScheme: ColorScheme.fromSeed(seedColor: Shade.brand, primary: Shade.brand, secondary: Shade.mint, error: Shade.red, surface: Shade.card, onSurface: Shade.ink),
  textTheme: TextTheme(bodyMedium: Letter.body),
  textSelectionTheme: TextSelectionThemeData(cursorColor: Shade.brand, selectionColor: Shade.wellDark, selectionHandleColor: Shade.brand),
  progressIndicatorTheme: ProgressIndicatorThemeData(color: Shade.brand),
);
