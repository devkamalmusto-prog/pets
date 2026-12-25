import 'package:flutter_test/flutter_test.dart';
import 'package:pety/app/navigator.dart';
import 'package:pety/core/application/config.dart';

import 'dart:io';

void main() {
  test('a link of the site opens the same page of the app', () {
    String? plain(String link) => AppNavigation.plain(Uri.parse(link));
    expect(plain('https://pety.app/q/9VV4PCGK'), '/q/9VV4PCGK');
    expect(plain('https://pety.app/en/pets/luna?tab=family'), '/pets/luna?tab=family');
    expect(plain('https://pety.app/en'), '/');
    expect(plain('https://pety.app'), '/');
    expect(plain('/community#comments'), '/community');
  });

  test('an address of the app is left alone', () {
    for (final address in ['/', '/pets/luna?tab=family', '/directory/${Uri.encodeComponent('عيادة-الشام')}', '/entry']) {
      expect(AppNavigation.plain(Uri.parse(address)), isNull);
    }
  });

  test('the version the team can stop is the version that is built', () {
    expect(File('pubspec.yaml').readAsStringSync(), contains('version: ${Config.version}+'));
  });
}
