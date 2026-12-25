import 'package:flutter/widgets.dart';

import 'app.dart';

/// Hands the app itself to its bars: where it is, and the change of language.
class AppScope extends InheritedWidget {
  const AppScope({super.key, required this.app, required super.child});

  final PetyApp app;

  static PetyApp of(BuildContext context) => context.getInheritedWidgetOfExactType<AppScope>()!.app;

  @override
  bool updateShouldNotify(AppScope old) => false;
}
