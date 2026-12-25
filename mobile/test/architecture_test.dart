import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:pety/app/stops.dart';

/// Where a file stands: which part of the app, and which layer of it.
typedef Place = ({String part, String layer});

Place placeOf(String path) {
  final steps = path.split('/');
  return switch (steps) {
    ['modules', final name, final layer, ...] => (part: name, layer: layer),
    ['core', final layer, ...] => (part: 'core', layer: layer),
    _ => (part: 'app', layer: 'app'),
  };
}

final _import = RegExp(r"^(?:import|export) '([^']+)'", multiLine: true);

final files = [
  for (final file in Directory('lib').listSync(recursive: true))
    if (file is File && file.path.endsWith('.dart')) (path: file.path.substring(4), text: file.readAsStringSync()),
];

/// What each layer may know. Inner layers know nothing of the outer ones.
const known = {
  'domain': {'domain'},
  'application': {'domain', 'application'},
  'infrastructure': {'domain', 'application', 'infrastructure'},
  'presentation': {'domain', 'application', 'presentation'},
};

void main() {
  test('a layer knows only the layers inside it', () {
    final wrong = <String>[];
    for (final (:path, :text) in files) {
      final here = placeOf(path);
      if (here.part == 'app') continue;
      for (final match in _import.allMatches(text)) {
        final target = match[1]!;
        if (target.contains(':')) continue;
        final there = placeOf(Uri.parse(path).resolve(target).path);
        final fine = known[here.layer]!.contains(there.layer) && !(here.part == 'core' && there.part != 'core');
        if (!fine) wrong.add('$path → $target');
      }
    }
    expect(wrong, isEmpty);
  });

  test('rules and entities know nothing of Flutter', () {
    final wrong = [
      for (final (:path, :text) in files)
        for (final match in _import.allMatches(text))
          if (match[1]!.startsWith('package:'))
            if (placeOf(path).layer == 'domain' || placeOf(path).layer == 'application' && match[1] != 'package:flutter/foundation.dart') '$path → ${match[1]}',
    ];
    expect(wrong, isEmpty);
  });

  test('no text is written in the code', () {
    final arabic = RegExp('[\u0600-\u06FF]');
    final wrong = [
      for (final (:path, :text) in files)
        if (arabic.hasMatch(text)) path,
    ];
    expect(wrong, isEmpty);
  });

  test('every page of the web is on the phone too', () {
    final phone = {for (final stop in stops) stop.path.replaceAll(RegExp(r':\w+'), ':x')};
    final web = <String>{};
    for (final layer in Directory('../frontend/layers').listSync().whereType<Directory>()) {
      final pages = Directory('${layer.path}/app/pages');
      if (!pages.existsSync()) continue;
      for (final file in pages.listSync(recursive: true).whereType<File>()) {
        final path = file.path.substring(pages.path.length).replaceFirst('.vue', '').replaceFirst(RegExp(r'/index$'), '');
        web.add(path.isEmpty ? '/' : path.replaceAll(RegExp(r'\[+[^\]]+\]+'), ':x'));
      }
    }
    expect(web, isNotEmpty);
    expect(web.difference(phone), isEmpty);
  });

  test('no address belongs to two pages', () {
    final paths = [for (final stop in stops) stop.path.replaceAll(RegExp(r':\w+'), ':x')];
    expect(paths.toSet().length, paths.length);
  });

  test('only what is public opens for a guest', () {
    final open = [
      for (final stop in stops)
        if (stop.isOpen && RegExp('^/(app|vet/|org/|desk|admin|chat)').hasMatch('${stop.path}/')) stop.path,
    ];
    expect(open.where((path) => !path.startsWith('/vets')), isEmpty);
  });
}
