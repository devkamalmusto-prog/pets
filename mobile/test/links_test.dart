import 'package:flutter_test/flutter_test.dart';
import 'package:pety/app/navigator.dart';
import 'package:pety/core/application/config.dart';

import 'package:pety/modules/pets/domain/seen_code.dart';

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

  test('a code the camera sees opens only what belongs to the platform', () {
    String? page(String text) => SeenCode.page(text, site: 'https://pety.app');
    expect(page('https://pety.app/q/9VV4PCGK'), '/q/9VV4PCGK');
    expect(page('https://pety.app/rx/K3M9?from=paper'), '/rx/K3M9?from=paper');
    expect(page(' 9vv4pcgk '), '/q/9VV4PCGK');
    for (final other in ['https://pety.app.evil.com/q/9VV4PCGK', 'https://example.com', 'tel:+963', 'WIFI:S:home;;', '9VV4', '']) {
      expect(page(other), isNull, reason: other);
    }
    expect(SeenCode.card('/en/q/9VV4PCGK'), '9VV4PCGK');
    expect(SeenCode.card('/rx/9VV4PCGK'), isNull);
  });

  test('the version the team can stop is the version that is built', () {
    expect(File('pubspec.yaml').readAsStringSync(), contains('version: ${Config.version}+'));
  });
}
