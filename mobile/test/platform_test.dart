import 'package:flutter_test/flutter_test.dart';
import 'package:pety/core/application/designed.dart';
import 'package:pety/core/application/gateway.dart';
import 'package:pety/core/application/platform.dart';
import 'package:pety/core/domain/json.dart';

import 'fakes.dart';

void main() {
  late FakeGateway gateway;
  late Platform platform;
  late Json setup;

  setUp(() {
    setup = {};
    gateway = FakeGateway()..answer = (_, _) => {'data': setup};
    platform = Platform(gateway, FakeShelf(), () => 'ar');
  });

  test('what the team did not change stays as designed', () async {
    setup = {
      'settings': {
        'brand': {'name': 'Pety Plus'},
      },
    };
    await platform.load();
    expect(platform.name, 'Pety Plus');
    for (final name in menuLinks.keys) {
      expect(platform.menu(name), isNotEmpty);
    }
    expect(platform.sections, isNotEmpty);
  });

  test('a stopped version opens for nobody, and says why', () async {
    setup = {
      'app': {'state': 'stopped', 'latest': '2.0.0', 'notes': 'Please update', 'link': 'https://pety.test/app'},
    };
    await platform.load();
    expect((platform.gate, platform.reason, platform.link), (Gate.stopped, 'Please update', 'https://pety.test/app'));
    setup = {
      'app': {'state': 'update', 'latest': '2.0.0'},
    };
    await platform.load();
    expect(platform.gate, Gate.open);
    expect(platform.setup.release?.hasNewer, isTrue);
  });

  test('any refused request may shut the app at once', () {
    platform.refuse(const Failure(403, message: 'No', meta: {'code': 'forbidden'}));
    expect(platform.gate, Gate.open);
    platform.refuse(const Failure(503, message: 'Back at nine', meta: {'code': 'closed'}));
    expect((platform.gate, platform.reason), (Gate.closed, 'Back at nine'));
    platform.refuse(const Failure(426, message: 'Update first', meta: {'code': 'update_required', 'link': 'https://pety.test/app'}));
    expect((platform.gate, platform.link), (Gate.stopped, 'https://pety.test/app'));
  });
}
