import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:pety/core/application/designed.dart';
import 'package:pety/core/application/words.dart';
import 'package:pety/core/presentation/icons/shapes.dart';

Words read(String language) => Words.parse(language, File('assets/words/$language.json').readAsStringSync());

Iterable<String> sources() => Directory('lib').listSync(recursive: true).whereType<File>().where((file) => file.path.endsWith('.dart')).map((file) => file.readAsStringSync());

void main() {
  final ar = read('ar');
  final en = read('en');
  final holes = RegExp(r'\{(\w+)\}');

  test('both languages say the same things', () {
    expect(ar.all.keys.toSet().difference(en.all.keys.toSet()), isEmpty);
    expect(en.all.keys.toSet().difference(ar.all.keys.toSet()), isEmpty);
  });

  test('both languages leave the same places open', () {
    Set<String?> open(Words words, String key) => {for (final hole in holes.allMatches(words.all[key]!)) hole[1]}..remove('n');
    final wrong = [
      for (final key in ar.all.keys)
        if (!open(ar, key).containsAll(open(en, key)) || !open(en, key).containsAll(open(ar, key))) key,
    ];
    expect(wrong, isEmpty);
  });

  test('every key the code names exists', () {
    final named = RegExp(r"\bt\(\s*'([a-z][\w]*(?:\.\w+)+)'");
    final missing = {
      for (final text in sources())
        for (final match in named.allMatches(text))
          if (!ar.has(match[1]!)) match[1],
    };
    expect(missing, isEmpty);
  });

  test('every icon the code names is drawn', () {
    final named = RegExp(r"\b(?:icon|sendIcon|Icon): '([a-z0-9-]+)'|UiIcon\('([a-z0-9-]+)'|UiButton\.icon\(\s*'([a-z0-9-]+)'");
    final missing = {
      for (final text in sources())
        for (final match in named.allMatches(text))
          if (!iconShapes.containsKey(match[1] ?? match[2] ?? match[3])) match[0],
    };
    expect(missing, isEmpty);
  });

  test('every menu leads somewhere with a picture and a name', () {
    for (final places in [...menuLinks.values, doorLinks]) {
      for (final (to, icon) in places.values) {
        expect(to, startsWith('/'));
        expect(iconShapes, contains(icon));
      }
    }
  });

  test('Arabic counts in four ways, English in two', () {
    final arabic = Words('ar', const {'pets': 'حيوان واحد | حيوانان | {n} حيوانات | {n} حيواناً'});
    final english = Words('en', const {'pets': 'one pet | {n} pets'});
    String many(Words words, int count) => words('pets', const {}, count);
    expect(
      [
        for (final n in [1, 2, 3, 10, 11, 100, 103, 0]) many(arabic, n),
      ],
      ['حيوان واحد', 'حيوانان', '3 حيوانات', '10 حيوانات', '11 حيواناً', '100 حيواناً', '103 حيوانات', '0 حيواناً'],
    );
    expect(
      [
        for (final n in [1, 2, 0]) many(english, n),
      ],
      ['one pet', '2 pets', '0 pets'],
    );
  });

  test('a text the team rewrote replaces the original', () {
    final words = Words('en', const {'a.b': 'old {name}', 'c': 'same'}).over(const {'a.b': 'new {name}'});
    expect(words('a.b', {'name': 'Luna'}), 'new Luna');
    expect(words('c'), 'same');
    expect(words('not.there'), 'not.there');
  });
}
