import 'dart:convert';

import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import '../domain/shared.dart';
import 'answers.dart';
import 'endpoint.dart';
import 'gateway.dart';
import 'ports.dart';

/// Who is using the app. A token in the phone's safe store is all that is kept.
class Session extends ChangeNotifier {
  Session(this._gateway, this._answers, this._vault);

  final Gateway _gateway;
  final Answers _answers;
  final Vault _vault;

  static final _me = Endpoint.one('me', Account.new);
  static const _tokenKey = 'token';
  static const _meKey = 'me';

  Account? me;
  String? token;
  final unread = ValueNotifier(0);

  /// Conversations that hold something new.
  final chats = ValueNotifier(0);

  /// Work to do when a person is known to be signed in, given by other parts of the app.
  final entered = <Future<void> Function()>[];

  bool get signedIn => me != null;
  bool can(Permission permission) => me?.can(permission) ?? false;

  /// Opens with the person of the last visit at once. The API confirms a moment later.
  Future<void> start() async {
    final (kept, person) = await (_vault.read(_tokenKey), _vault.read(_meKey)).wait;
    token = kept;
    if (kept == null) return;
    if (person != null) me = Account(jsonDecode(person) as Json);
    load().ignore();
  }

  /// Waits until it is known who holds the token.
  Future<void> settle() async {
    if (token != null && me == null) await load().catchError((_) {});
  }

  Future<void> load() async {
    try {
      final answer = await _answers.fetch(_me);
      update(answer.data);
      unread.value = answer.meta.whole('unread');
      _greet();
    } on Failure catch (failure) {
      // Only a refusal signs a person out. When the API cannot be reached they stay, and the next page asks again.
      if (failure.status == 401) await _forget();
      rethrow;
    }
  }

  Future<void> countChats() async {
    final envelope = can(Permission.write) ? await _gateway.read('chat/unread', const {}).onError<Failure>((_, _) => const {}) : const <String, dynamic>{};
    chats.value = envelope.need('data', (data) => data).whole('unread');
  }

  Future<void> enter(Json envelope) async {
    final data = envelope['data'] as Json;
    await _answers.forget();
    token = data.text('token');
    await _vault.write(_tokenKey, token);
    update(Account(data['user'] as Json));
    _greet();
  }

  /// The person changed something about themselves.
  void update(Account account) {
    me = account;
    _vault.write(_meKey, jsonEncode(account)).ignore();
    notifyListeners();
  }

  Future<void> leave() async {
    await _gateway.send(Verb.post, 'auth/logout').catchError((_) => <String, dynamic>{});
    await _forget();
  }

  /// The token is no longer good. True when someone was signed in.
  Future<bool> expire() async {
    if (token == null) return false;
    await _forget();
    return true;
  }

  Future<void> _forget() async {
    me = null;
    token = null;
    unread.value = 0;
    chats.value = 0;
    await (_vault.write(_tokenKey, null), _vault.write(_meKey, null)).wait;
    await _answers.forget();
    notifyListeners();
  }

  void _greet() {
    for (final work in entered) {
      work().ignore();
    }
  }
}
