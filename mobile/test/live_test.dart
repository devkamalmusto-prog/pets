import 'package:flutter_test/flutter_test.dart';
import 'package:pety/core/application/answers.dart';
import 'package:pety/core/application/live.dart';
import 'package:pety/core/application/platform.dart';
import 'package:pety/core/application/session.dart';
import 'package:pety/core/domain/setup.dart';

import 'fakes.dart';

void main() {
  late FakeGateway gateway;
  late Session session;
  late Live live;
  late List<(Uri, FakeWire)> lines;

  setUp(() => lines = []);

  /// Runs inside the test, so its clock moves the timers too.
  Future<void> start() async {
    final shelf = FakeShelf()
      ..kept['en|setup'] = {
        'live': {'key': 'pety-key', 'port': 8080},
      };
    gateway = FakeGateway()
      ..answer = ((path, _) => {
        'data': path == 'public/setup' ? shelf.kept['en|setup'] : {'id': '7', 'name': 'Sara'},
      })
      ..reply = (_, _) => {'auth': 'proof'};
    final answers = Answers(gateway, shelf, () => 'en', () => const KeptRule({}));
    session = Session(gateway, answers, FakeVault()..kept['token'] = 't');
    final platform = Platform(gateway, shelf, () => 'en');
    live = Live(session, platform, gateway, (address) async {
      final wire = FakeWire();
      lines.add((address, wire));
      return wire;
    }, Uri.parse('http://pety.test/api/v1'));
    await platform.start();
    await session.start();
  }

  Future<FakeWire> joined(WidgetTester tester) async {
    if (lines.isEmpty) await start();
    await tester.pump();
    final wire = lines.last.$2..hear('pusher:connection_established', {'socket_id': '1.2'});
    await tester.pump();
    wire.hear('pusher_internal:subscription_succeeded');
    await tester.pump();
    return wire;
  }

  testWidgets('whoever signs in hears their own news only', (tester) async {
    final heard = <String>[];
    final wire = await joined(tester);
    live.on('notice').listen((news) => heard.add('${news['text']}'));
    expect(lines.single.$1.toString(), startsWith('ws://pety.test:8080/app/pety-key?'));
    expect(gateway.sent.single.$3, {'socket_id': '1.2', 'channel_name': 'private-person.7'});
    expect(wire.said.last['data'], {'auth': 'proof', 'channel': 'private-person.7'});
    expect(live.isOpen.value, isTrue);
    wire.hear('notice', {'text': 'Omar liked your post'});
    await tester.pump();
    expect(heard, ['Omar liked your post']);
    live.rest();
  });

  testWidgets('a line that falls is opened again', (tester) async {
    (await joined(tester)).drop();
    await tester.pump();
    expect(live.isOpen.value, isFalse);
    await tester.pump(const Duration(seconds: 2));
    expect(lines.length, 2);
    await joined(tester);
    expect(live.isOpen.value, isTrue);
    live.rest();
  });

  testWidgets('a silent line is asked, then given up', (tester) async {
    final wire = await joined(tester);
    await tester.pump(const Duration(seconds: 41));
    expect(wire.said.last['event'], 'pusher:ping');
    await tester.pump(const Duration(seconds: 11));
    expect(live.isOpen.value, isFalse);
    expect(wire.closed, isTrue);
    live.rest();
  });

  testWidgets('signing out closes the line', (tester) async {
    final wire = await joined(tester);
    await session.leave();
    expect(wire.closed, isTrue);
    expect(live.isOpen.value, isFalse);
  });
}
