import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import 'endpoint.dart';
import 'kernel.dart';

/// Whom the reader follows. One request serves every button on every page.
class Following extends ChangeNotifier {
  Following(this._kernel) {
    _kernel.session.addListener(_load);
  }

  final Kernel _kernel;
  Map<String, Set<String>>? _all;
  String? _of;

  bool has(String type, String id) => _all?[type]?.contains(id) ?? false;

  Future<void> _load() async {
    final me = _kernel.session.me?.id;
    if (me == _of) return;
    _of = me;
    _all = null;
    if (me != null) {
      final answer = await _kernel.answers.fetch(Endpoint.one('community/following', (row) => row)).then<Json?>((one) => one.data, onError: (_) => null);
      _all = {for (final type in answer?.keys ?? const <String>[]) type: answer!.words(type).toSet()};
    }
    notifyListeners();
  }

  Future<bool?> toggle(String type, String id) async {
    final answer = await _kernel.act(Verb.post, Endpoint.one('community/follow', (row) => row), body: {'type': type, 'id': id}, quiet: true);
    if (answer == null) return null;
    final following = answer.data.flag('following');
    final ids = (_all ??= {}).putIfAbsent(type, () => {});
    following ? ids.add(id) : ids.remove(id);
    notifyListeners();
    return following;
  }
}
