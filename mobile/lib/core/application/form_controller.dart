import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import 'endpoint.dart';
import 'gateway.dart';

enum FieldState { idle, wait, ok, bad }

class FieldStatus {
  const FieldStatus(this.state, [this.message = '']);

  final FieldState state;
  final String message;

  static const idle = FieldStatus(FieldState.idle);
}

/// One input of a form: its value and what the API thinks of it. Only this input repaints when they change.
class FieldCell extends ChangeNotifier {
  FieldCell(this._value);

  Object? _value;
  FieldStatus _status = FieldStatus.idle;
  bool _required = false;

  Object? get value => _value;
  FieldStatus get status => _status;
  bool get isRequired => _required;

  void _set({Object? value, FieldStatus? status, bool? isRequired, bool hasValue = false}) {
    if (hasValue) _value = value;
    _status = status ?? _status;
    _required = isRequired ?? _required;
    notifyListeners();
  }
}

/// Forms of the whole app: each field is checked by its own request while the person fills it.
class FormController extends ChangeNotifier {
  FormController({required this._gateway, required this.to, required Json initial, this.verb = Verb.post, Set<String> required = const {}, this.shape}) {
    _fill(initial, required);
  }

  final Gateway _gateway;

  /// The address may depend on what is written, for example on the pet that was chosen.
  final Endpoint<Object?> Function() to;
  final Verb verb;

  /// Last change to what is sent.
  final Json Function(Json values)? shape;

  static const _typingPause = Duration(milliseconds: 700);

  final _cells = <String, FieldCell>{};
  final _checked = <String, String>{};
  final _timers = <String, Timer>{};

  bool busy = false;

  /// Why the last attempt failed, for screens that offer a way forward.
  Failure? refusal;

  void _fill(Json initial, Set<String> required) {
    for (final MapEntry(:key, :value) in initial.entries) {
      _cells[key] = FieldCell(value).._required = required.contains(key);
    }
  }

  static bool isEmpty(Object? value) => switch (value) {
    null => true,
    final String text => text.trim().isEmpty,
    final List list => list.isEmpty,
    _ => false,
  };

  FieldCell cell(String name) => _cells[name] ??= FieldCell(null);
  Object? operator [](String name) => _cells[name]?.value;
  String? text(String name) => switch (this[name]) {
    null || '' => null,
    final other => '$other',
  };
  Json get values => {for (final MapEntry(:key, :value) in _cells.entries) key: value.value};

  Json get body {
    final filled = {for (final MapEntry(:key, :value) in values.entries) key: isEmpty(value) && value is! List ? null : value};
    return shape?.call(filled) ?? filled;
  }

  bool get ready => _cells.values.every((cell) => cell._status.state != FieldState.bad && (!cell._required || !isEmpty(cell._value)));

  /// The same question for one step of a longer form.
  bool stepReady(Iterable<String> names) => names.map(cell).every((cell) => cell._status.state != FieldState.bad && (!cell._required || !isEmpty(cell._value)));

  void require(String name, {bool on = true}) {
    if (cell(name)._required == on) return;
    cell(name)._set(isRequired: on);
    notifyListeners();
  }

  void change(String name, Object? value) {
    final field = cell(name);
    _checked.remove(name);
    field._set(value: value, hasValue: true, status: field._status.state == FieldState.bad ? null : FieldStatus.idle);
    _timers[name]?.cancel();
    _timers[name] = Timer(_typingPause, () => leave(name));
    notifyListeners();
  }

  /// The person left the field, or stopped typing.
  Future<void> leave(String name) async {
    _timers.remove(name)?.cancel();
    final field = cell(name);
    final now = jsonEncode(field._value);
    if (_checked[name] == now) return;
    if (isEmpty(field._value) && !field._required) return _mark(name, FieldStatus.idle);
    _checked[name] = now;
    if (field._status.state != FieldState.bad) _mark(name, const FieldStatus(FieldState.wait));
    try {
      await _gateway.check(verb, to().path, body, name);
      if (_checked[name] == now) _mark(name, const FieldStatus(FieldState.ok));
    } on Failure catch (failure) {
      if (_checked[name] != now) return;
      final message = failure.of(name);
      // Another field failed, or the API could not be asked: this one is not to blame.
      _mark(name, message != null ? FieldStatus(FieldState.bad, message) : FieldStatus(failure.isRefused ? FieldState.ok : FieldState.idle));
    }
  }

  void _mark(String name, FieldStatus status) {
    if (_disposed) return;
    cell(name)._set(status: status);
    notifyListeners();
  }

  /// Marks what the API refused. False when the problem belongs to no field.
  bool refuse(Failure failure) {
    refusal = failure;
    final names = {for (final key in failure.errors.keys) key.split('.').first};
    for (final name in names) {
      _mark(name, FieldStatus(FieldState.bad, failure.of(name) ?? ''));
    }
    return names.isNotEmpty;
  }

  Future<Json> send() async {
    _busy(true);
    refusal = null;
    try {
      return await _gateway.send(verb, to().path, body);
    } on Failure catch (failure) {
      refuse(failure);
      rethrow;
    } finally {
      _busy(false);
    }
  }

  void _busy(bool now) {
    if (_disposed) return;
    busy = now;
    notifyListeners();
  }

  bool _disposed = false;

  @override
  void dispose() {
    _disposed = true;
    for (final timer in _timers.values) {
      timer.cancel();
    }
    super.dispose();
  }
}
