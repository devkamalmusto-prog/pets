import 'package:flutter_test/flutter_test.dart';
import 'package:pety/core/application/endpoint.dart';
import 'package:pety/core/application/form_controller.dart';
import 'package:pety/core/application/gateway.dart';

import 'fakes.dart';

void main() {
  late FakeGateway gateway;
  late FormController form;

  setUp(() {
    gateway = FakeGateway();
    form = FormController(gateway: gateway, to: () => Endpoint.none('pets'), initial: const {'name': '', 'weight': '', 'tags': []}, required: const {'name'});
  });
  tearDown(() => form.dispose());

  testWidgets('a field asks about itself once the person stops typing', (tester) async {
    form.change('name', 'Lu');
    await tester.pump(const Duration(milliseconds: 300));
    form.change('name', 'Luna');
    await tester.pump(const Duration(milliseconds: 300));
    expect(gateway.checked, isEmpty);
    await tester.pump(const Duration(milliseconds: 500));
    expect(gateway.checked.single.$1, 'name');
    expect(gateway.checked.single.$2, {'name': 'Luna', 'weight': null, 'tags': []});
    expect(form.cell('name').status.state, FieldState.ok);
    await form.leave('name');
    expect(gateway.checked.length, 1, reason: 'nothing new to ask');
  });

  testWidgets('the message of the API stands on its own field', (tester) async {
    gateway.judge = (field, _) => Failure(
      422,
      errors: {
        field: ['Too short'],
      },
    );
    form.change('name', 'L');
    await form.leave('name');
    expect(form.cell('name').status.message, 'Too short');
    expect(form.ready, isFalse);
    gateway.judge = (_, _) => null;
    form.change('name', 'Luna');
    await form.leave('name');
    expect(form.ready, isTrue);
  });

  testWidgets('a field is not blamed for another one, nor for a lost connection', (tester) async {
    gateway.judge = (_, _) => const Failure(
      422,
      errors: {
        'weight': ['Wrong'],
      },
    );
    form.change('name', 'Luna');
    await form.leave('name');
    expect(form.cell('name').status.state, FieldState.ok);
    gateway.judge = (_, _) => Failure.offline;
    form.change('name', 'Luna 2');
    await form.leave('name');
    expect(form.cell('name').status.state, FieldState.idle);
    expect(form.ready, isTrue);
  });

  testWidgets('an optional empty field is never asked about, a required one keeps the form shut', (tester) async {
    await form.leave('weight');
    expect(gateway.checked, isEmpty);
    expect(form.ready, isFalse);
    expect(form.stepReady(const ['weight']), isTrue);
    expect(form.stepReady(const ['name']), isFalse);
  });

  testWidgets('a refusal marks every field it names', (tester) async {
    expect(
      form.refuse(
        const Failure(
          422,
          errors: {
            'tags.0': ['Unknown tag'],
            'weight': ['Too heavy'],
          },
        ),
      ),
      isTrue,
    );
    expect(form.cell('tags').status.message, 'Unknown tag');
    expect(form.cell('weight').status.message, 'Too heavy');
    expect(form.refuse(const Failure(403, message: 'No')), isFalse);
  });
}
