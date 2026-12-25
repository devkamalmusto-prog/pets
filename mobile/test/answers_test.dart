import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:pety/core/application/answers.dart';
import 'package:pety/core/application/endpoint.dart';
import 'package:pety/core/domain/json.dart';
import 'package:pety/core/domain/setup.dart';

import 'fakes.dart';

void main() {
  late FakeGateway gateway;
  late FakeShelf shelf;
  late String locale;
  late Json rule;
  late Answers answers;
  final pet = Endpoint.one('pets/1', (row) => row.text('name'));

  setUp(() {
    gateway = FakeGateway()
      ..answer = (path, _) => {
        'data': {'name': 'Luna $path'},
        'meta': {'n': 1},
      };
    shelf = FakeShelf();
    locale = 'ar';
    rule = {'on': true, 'seconds': 60, 'stamp': 'a'};
    answers = Answers(gateway, shelf, () => locale, () => KeptRule(rule));
  });

  test('two askers of one thing share a request', () async {
    gateway.gate = Completer();
    final both = (answers.fetch(pet), answers.fetch(pet)).wait;
    gateway.gate!.complete();
    final (one, two) = await both;
    expect((one.data, two.data), ('Luna pets/1', 'Luna pets/1'));
    expect(gateway.reads, ['pets/1']);
  });

  test('an answer of this moment is enough, until something changes', () async {
    await answers.fetch(pet);
    await answers.fetch(pet);
    expect(gateway.reads.length, 1);
    answers.age();
    await answers.fetch(pet);
    expect(gateway.reads.length, 2);
    await answers.fetch(pet, const {}, true);
    expect(gateway.reads.length, 3);
  });

  test('a page opens at once with what was seen before, in its own language', () async {
    expect(answers.peek(pet), isNull);
    await answers.fetch(pet);
    expect(answers.peek(pet)?.data, 'Luna pets/1');
    locale = 'en';
    expect(answers.peek(pet), isNull);
  });

  test('the phone keeps answers as long as the team allows', () async {
    await answers.fetch(pet);
    expect((await answers.recall(pet))?.data, 'Luna pets/1');
    rule = {...rule, 'stamp': 'b'};
    expect(await answers.recall(pet), isNull, reason: 'the team emptied every phone');
    rule = {'on': false, 'stamp': 'a'};
    expect(await answers.recall(pet), isNull);
  });

  test('administration leaves nothing on the phone', () async {
    final people = Endpoint.one('admin/users/1', (row) => row.text('name'));
    await answers.fetch(people);
    expect(shelf.kept, isEmpty);
    expect(await answers.recall(people), isNull);
  });

  test('signing out forgets everything', () async {
    await answers.fetch(pet);
    await answers.forget();
    expect(answers.peek(pet), isNull);
    expect(shelf.kept, isEmpty);
  });

  test('empty filters are not sent', () {
    expect(Answers.clean({'q': '', 'city': null, 'open': true, 'closed': false, 'page': 2}), {'open': 1, 'page': 2});
  });
}
