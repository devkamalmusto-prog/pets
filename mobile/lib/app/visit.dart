import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';

import '../core/domain/shared.dart';

/// One opened address: its names and what comes after the question mark.
extension type const Visit(GoRouterState state) {
  /// A name in the address, such as the id of a pet.
  String operator [](String name) => state.pathParameters[name]!;

  /// Something the link asked for, such as a tab.
  String? ask(String name) => state.uri.queryParameters[name];
}

/// One page of the app: its address, what it shows and who may open it. The addresses are the web's own, so a shared link opens here too.
class Stop {
  const Stop(this.path, this.show, {this.signedIn = false, this.permission});

  final String path;
  final Widget Function(Visit at) show;
  final bool signedIn;
  final Permission? permission;

  bool get isOpen => !signedIn && permission == null;
}

/// Pages that all ask for the same thing.
List<Stop> guarded(List<Stop> stops, {Permission? permission}) => [for (final stop in stops) Stop(stop.path, stop.show, signedIn: true, permission: stop.permission ?? permission)];
