import 'package:flutter/foundation.dart';

import '../domain/json.dart';
import '../domain/shared.dart';
import 'answers.dart';
import 'endpoint.dart';
import 'following.dart';
import 'gateway.dart';
import 'live.dart';
import 'platform.dart';
import 'ports.dart';
import 'push.dart';
import 'session.dart';
import 'words.dart';

/// Everything a screen may ask for, put together once when the app starts.
class Kernel {
  Kernel({
    required this.gateway,
    required this.answers,
    required this.session,
    required this.device,
    required this.voice,
    required this.navigation,
    required this.push,
    required this.live,
    required this.platform,
    required this.words,
    required this.textsOf,
  }) {
    following = Following(this);
  }

  final Gateway gateway;
  final Answers answers;
  final Session session;
  final Device device;
  final Voice voice;
  final Navigation navigation;
  final Push push;
  final Live live;
  final Platform platform;
  late final Following following;

  /// What the person may do at each desk they opened. The menus follow it.
  final duties = ValueNotifier<Map<String, List<String>>>(const {});

  /// Follows the language of the person and the texts of the team.
  Words words;

  /// The texts the app came with, in any of its languages.
  final Future<Words> Function(String language) textsOf;

  /// Says what went wrong: the API's own words when it has some, ours when it could not be reached.
  void explain(Object error) {
    final failure = error is Failure ? error : Failure.offline;
    final known = 'errors.${failure.code}';
    final text = failure.first ?? (failure.message.isNotEmpty ? failure.message : words(words.has(known) ? known : 'errors.unknown'));
    // Some refusals only end with a larger plan, so the way there comes along.
    voice.say(text, bad: true, link: failure.status == 402 ? (words('price.see'), '/app/billing') : null);
  }

  /// One change: ask, send, say what happened. Null when nothing changed.
  Future<Answer<T>?> act<T>(Verb verb, Endpoint<T> to, {Object? body, Question? ask, Future<void> Function()? undo, bool quiet = false}) async {
    Answer<T>? answer;
    Future<void> run() async {
      try {
        answer = Answers.open(to, await gateway.send(verb, to.path, body));
        answers.age();
        if (!quiet) voice.say(answer!.message, undo: undo);
      } catch (error) {
        explain(error);
      }
    }

    await (ask == null ? run() : voice.ask(ask, run));
    return answer;
  }

  /// Sends a file at once. A form keeps only its id.
  Future<Media?> upload(FileToSend file, String collection) async {
    try {
      final envelope = await gateway.upload(session.signedIn ? 'media' : 'public/media', collection, file);
      return Media(envelope['data'] as Json);
    } catch (error) {
      explain(error);
      return null;
    }
  }

  final _lists = <String, Future<List<Option>>>{};

  /// Rows of a managed list. Each list travels once per visit and language.
  Future<List<Option>> options(String list, [String? parent]) {
    final key = '${words.locale}|$list|$parent';
    return _lists[key] ??= answers.fetch(Endpoint.many('public/options/$list', Option.new), {'parent': parent}).then((answer) => answer.data)
      ..onError((_, _) {
        _lists.remove(key);
        return const [];
      });
  }
}
