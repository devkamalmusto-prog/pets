import 'package:flutter/widgets.dart';

import '../application/kernel.dart';
import '../application/words.dart';
import 'format.dart';

/// Hands the app's services to every screen below it.
class KernelScope extends InheritedWidget {
  const KernelScope({required this.kernel, required super.child, super.key});

  final Kernel kernel;

  static Kernel of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<KernelScope>()!.kernel;

  @override
  bool updateShouldNotify(KernelScope old) => old.kernel != kernel;
}

extension Services on BuildContext {
  /// Works inside initState too, where a widget may not start listening yet.
  Kernel get kernel => getInheritedWidgetOfExactType<KernelScope>()!.kernel;
  Words get t => KernelScope.of(this).words;
  Format get show => Format(t);
}
