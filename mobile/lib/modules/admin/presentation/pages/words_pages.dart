import '../../../../core/application/words.dart';
import '../../../../core/presentation/ui.dart';
import '../../application/control_api.dart';
import '../../application/phrases.dart';
import '../../domain/control.dart';
import '../widgets/described_fields.dart';

/// Reads every text of the platform once, and again after one was rewritten.
class _Phrases extends StatefulWidget {
  const _Phrases(this.wording, {required this.builder});

  final Wording wording;
  final Widget Function(BuildContext context, List<Phrase> all) builder;

  @override
  State<_Phrases> createState() => _PhrasesState();
}

class _PhrasesState extends State<_Phrases> {
  late Future<List<Phrase>> _all = allPhrases(context.kernel, widget.wording);

  @override
  void didUpdateWidget(_Phrases old) {
    super.didUpdateWidget(old);
    if (old.wording != widget.wording) _all = allPhrases(context.kernel, widget.wording);
  }

  @override
  Widget build(BuildContext context) => FutureBuilder(future: _all, builder: (context, now) => now.hasData ? widget.builder(context, now.data!) : const UiSkeleton(rows: 6));
}

/// Every text of the site, the app and the messages. Search for the words you see on a screen, and rewrite them.
class WordsPage extends StatelessWidget {
  const WordsPage({super.key});

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiSheet(
      title: t('control.group.words'),
      sub: t('control.about.words'),
      icon: 'type',
      back: '/admin/control?part=words',
      children: [Load(ControlApi.words, builder: (_, wording, _) => _Phrases(wording, builder: (_, all) => _Finder(all)))],
    );
  }
}

class _Finder extends StatefulWidget {
  const _Finder(this.all);

  final List<Phrase> all;

  @override
  State<_Finder> createState() => _FinderState();
}

class _FinderState extends State<_Finder> {
  static const _tabs = {'ui': 'monitor-smartphone', 'api': 'mail', 'edited': 'pencil'};
  static const _page = 20;

  String _tab = _tabs.keys.first;
  String _term = '';
  int _shown = _page;

  /// Another question starts from the top.
  void _look({String? tab, String? term}) => setState(() {
    _tab = tab ?? _tab;
    _term = term ?? _term;
    _shown = _page;
  });

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final wanted = Phrase.plain(_term.trim());
    final edited = widget.all.where((phrase) => phrase.edit != null).length;
    final found = [
      for (final phrase in widget.all)
        if ((_tab == 'edited' ? phrase.edit != null : phrase.scope == _tab) && (wanted.isEmpty || phrase.says(wanted))) phrase,
    ];
    final [first, second] = t.isArabic ? Words.languages : Words.languages.reversed.toList();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 12,
      children: [
        UiTabs(
          open: _tab,
          onOpen: (key) => _look(tab: key),
          tabs: [for (final MapEntry(:key, value: icon) in _tabs.entries) (key: key, label: t('control.words.$key'), icon: icon, count: key == 'edited' ? edited : 0)],
        ),
        UiText(
          kind: TextKind.search,
          icon: 'search',
          placeholder: t('common.search'),
          value: _term,
          onChanged: (now) => _look(term: now),
        ),
        if (found.isEmpty)
          UiEmpty(icon: 'type', title: t('common.nothing'))
        else
          lines(
            found.take(_shown).toList(),
            (phrase) => UiRow(
              title: phrase.now(first),
              sub: phrase.now(second),
              state: phrase.edit == null ? null : UiTag(t('control.words.rewritten'), tone: TagTone.mint),
              trailing: UiIcon('pencil', size: 22, color: Shade.brand),
              to: '/admin/control/words/edit?scope=${phrase.scope}&key=${Uri.encodeQueryComponent(phrase.key)}',
            ),
          ),
        if (found.length > _shown)
          UiButton(
            t('control.words.more', {'n': show.number(found.length - _shown)}),
            icon: 'chevron-down',
            tone: ButtonTone.soft,
            wide: true,
            onTap: () => setState(() => _shown += _page),
          ),
      ],
    );
  }
}

/// One text in both languages, beside the original it started as.
class WordPage extends StatelessWidget {
  const WordPage(this.scope, this.word, {super.key});

  final String scope;
  final String word;

  static const _back = '/admin/control/words';

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return UiSheet(
      title: t('control.words.edit'),
      icon: 'type',
      back: _back,
      children: [
        Load(
          ControlApi.words,
          fresh: true,
          builder: (_, wording, _) => _Phrases(
            wording,
            builder: (context, all) {
              final phrase = all.where((one) => one.scope == scope && one.key == word).firstOrNull;
              return phrase == null ? UiEmpty(icon: 'type', title: t('common.nothing')) : _WordForm(phrase, onSaved: () => context.leave(_back));
            },
          ),
        ),
      ],
    );
  }
}

class _WordForm extends StatelessWidget {
  const _WordForm(this.phrase, {required this.onSaved});

  final Phrase phrase;
  final VoidCallback onSaved;

  /// A text left as it was, or emptied, is no change of its own.
  Json _changes(Json texts) => {
    for (final language in Words.languages) language: texts.text(language).trim().isEmpty || texts[language] == phrase.original[language] ? null : texts[language],
  };

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final places = Phrase.placesIn(phrase.original.values);
    Set<String> strange(Object? texts) => Phrase.placesIn((texts! as Json).values).difference(places);
    return UiForm(
      to: (_) => ControlApi.words,
      verb: Verb.put,
      initial: {
        'value': {for (final language in Words.languages) language: phrase.now(language)},
      },
      watch: const {'value'},
      shape: (values) => {'scope': phrase.scope, 'key': phrase.key, 'value': _changes(values.need('value', (texts) => texts))},
      accepts: (form) => strange(form['value']).isEmpty,
      ask: (_) => Question(t('control.words.save_ask'), body: t('control.save_body'), yes: t('common.yes_save'), icon: 'type'),
      send: t('common.save'),
      sendIcon: 'check',
      onSaved: (_, _) {
        context.kernel.platform.load().ignore();
        onSaved();
      },
      builder: (context, form) {
        final texts = form['value']! as Json;
        final unknown = strange(texts);
        final refused = form.cell('value').status;
        return [
          SpokenInputs(
            texts,
            length: 2000,
            onChanged: (now) => form.change('value', now),
            below: (language) => texts[language] == phrase.original[language]
                ? null
                : UiButton(
                    t('control.words.restore'),
                    icon: 'undo-2',
                    tone: ButtonTone.ghost,
                    size: ButtonSize.sm,
                    onTap: () => form.change('value', {...texts, language: phrase.original.text(language)}),
                  ),
          ),
          if (unknown.isNotEmpty || refused.state == FieldState.bad)
            Text(unknown.isEmpty ? refused.message : '${t('control.words.strange')} ${Format.ltr(unknown.join(' '))}', style: Letter.label.on(Shade.red)),
          if (places.isNotEmpty) ...[
            Text(t('control.words.places'), style: Letter.note),
            UiWrap([for (final place in places) UiTag(Format.ltr(place))]),
          ],
          if (phrase.isCounted) UiHint(t('control.words.counted'), icon: 'circle-help'),
        ];
      },
    );
  }
}
