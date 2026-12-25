import '../../../core/application/kernel.dart';
import '../../../core/application/words.dart';
import '../../../core/domain/json.dart';
import '../domain/control.dart';

/// Every text of the platform in one list, with what the team made of it.
Future<List<Phrase>> allPhrases(Kernel kernel, Wording wording) async {
  final [arabic, english] = await Future.wait(Words.languages.map(kernel.textsOf));
  final (screens, messages) = (wording.edits('ui'), wording.edits('api'));
  return [
    for (final key in arabic.all.keys.toList()..sort())
      Phrase(scope: 'ui', key: key, original: {'ar': arabic.all[key], 'en': english.all[key]}, edit: screens.one(key, (row) => row)),
    for (final key in wording.originals.keys.toList()..sort())
      Phrase(scope: 'api', key: key, original: wording.originals.need(key, (row) => row), edit: messages.one(key, (row) => row)),
  ];
}
