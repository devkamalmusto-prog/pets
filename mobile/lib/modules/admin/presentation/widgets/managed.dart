import 'dart:async';

import '../../../../core/presentation/ui.dart';

/// A list the team works through: words to look for, one state to keep, and what was deleted.
class Managed<T> extends StatefulWidget {
  const Managed(
    this.to, {
    super.key,
    required this.row,
    required this.icon,
    this.states = const [],
    this.start,
    this.empty,
    this.searches = true,
    this.bin = false,
    this.perPage = 12,
    this.actions = const [],
  });

  final Endpoint<List<T>> to;
  final Widget Function(T row) row;
  final String icon;

  /// The states a row can be in, and the one the list opens with.
  final List<Choice> states;
  final String? start;

  /// Said when nothing is left in the state the list opened with.
  final String? empty;
  final bool searches;

  /// Whether deleted rows can be looked at.
  final bool bin;
  final int perPage;
  final List<Widget> actions;

  @override
  State<Managed<T>> createState() => _ManagedState<T>();
}

class _ManagedState<T> extends State<Managed<T>> {
  static const _pause = Duration(milliseconds: 350);

  late String? _state = widget.start;
  String _term = '';
  bool _deleted = false;
  Timer? _timer;

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _type(String now) {
    _timer?.cancel();
    _timer = Timer(_pause, () => setState(() => _term = now.trim()));
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      spacing: 10,
      children: [
        if (widget.actions.isNotEmpty) UiWrap(widget.actions),
        if (widget.searches || widget.bin)
          Row(
            spacing: 8,
            children: [
              if (widget.searches)
                Expanded(
                  child: UiText(kind: TextKind.search, icon: 'search', placeholder: t('common.search'), onChanged: _type, value: _term),
                ),
              if (widget.bin)
                Semantics(
                  toggled: _deleted,
                  child: UiButton.icon(
                    'trash-2',
                    label: t('common.deleted'),
                    size: ButtonSize.lg,
                    tone: _deleted ? ButtonTone.brand : ButtonTone.soft,
                    onTap: () => setState(() => _deleted = !_deleted),
                  ),
                ),
            ],
          ),
        if (widget.states.isNotEmpty)
          UiSelect(
            icon: 'sliders-horizontal',
            placeholder: t('admin.status'),
            options: [for (final state in widget.states) Option.of(state.value, state.label, icon: state.icon)],
            value: _state,
            onChanged: (now) => setState(() => _state = now as String?),
          ),
        Listing(
          widget.to,
          query: {if (_term.isNotEmpty) 'q': _term, 'status': ?_state, if (_deleted) 'trashed': 1, 'per_page': widget.perPage},
          icon: widget.icon,
          empty: _state == widget.start && _term.isEmpty && !_deleted ? widget.empty ?? t('common.nothing') : t('common.nothing'),
          builder: (context, rows) => lines(rows, widget.row),
        ),
      ],
    );
  }
}

/// Buttons of a line that can be changed, deleted and brought back.
List<Widget> rowTools(
  BuildContext context, {
  required bool deleted,
  required Endpoint<Object?> row,
  required Endpoint<Object?> restore,
  Endpoint<Object?>? purge,
  String? edit,
  required String deleteAsk,
  String? deleteBody,
  required String restoreAsk,
  String? purgeAsk,
}) {
  final (t, kernel) = (context.t, context.kernel);
  return deleted
      ? [
          UiButton(
            t('common.restore'),
            icon: 'undo-2',
            tone: ButtonTone.soft,
            size: ButtonSize.sm,
            onTap: () => kernel.act(
              Verb.post,
              restore,
              ask: Question(restoreAsk, yes: t('common.yes_restore'), icon: 'undo-2'),
            ),
          ),
          if (purge != null)
            UiButton.icon(
              'trash-2',
              label: t('common.purge'),
              size: ButtonSize.sm,
              ink: Shade.red,
              onTap: () => kernel.act(
                Verb.delete,
                purge,
                ask: Question(purgeAsk!, body: t('admin.row_purge_body'), yes: t('common.purge'), icon: 'triangle-alert', tone: Tone.red),
              ),
            ),
        ]
      : [
          if (edit != null) UiButton(t('common.edit'), icon: 'pencil', tone: ButtonTone.soft, size: ButtonSize.sm, to: edit),
          UiButton.icon(
            'trash-2',
            label: t('common.delete'),
            size: ButtonSize.sm,
            ink: Shade.red,
            onTap: () => kernel.act(
              Verb.delete,
              row,
              ask: Question(deleteAsk, body: deleteBody, yes: t('common.yes_delete'), icon: 'trash-2', tone: Tone.red),
              undo: () => kernel.act(Verb.post, restore),
            ),
          ),
        ];
}

/// One of the two answers to something that waits for the team.
typedef Answering = ({String decision, String label, Question ask});

/// Accepts or refuses with a note. A refusal always says why.
class Verdict extends StatelessWidget {
  const Verdict({super.key, required this.to, required this.back, required this.hint, this.accept, this.refuse});

  final Endpoint<Object?> to;
  final String back;
  final String hint;
  final Answering? accept;
  final Answering? refuse;

  @override
  Widget build(BuildContext context) => UiForm(
    to: (_) => to,
    initial: {'decision': accept?.decision ?? refuse?.decision, 'note': ''},
    watch: const {'note'},
    ask: (form) => (form['decision'] == accept?.decision ? accept! : refuse!).ask,
    onSaved: (_, _) => context.leave(back),
    builder: (context, form) => [
      UiText(name: 'note', rows: 2, length: 300, label: context.t('admin.note'), placeholder: hint),
      Builder(
        builder: (context) {
          final state = FormScope.maybeOf(context)!;
          Widget answer(Answering one, ButtonTone tone, {bool enabled = true}) => Expanded(
            child: UiButton(
              one.label,
              icon: one.ask.icon,
              tone: tone,
              wide: true,
              size: ButtonSize.lg,
              enabled: enabled,
              onTap: () {
                form.change('decision', one.decision);
                state.submit();
              },
            ),
          );
          return Row(
            spacing: 10,
            children: [
              if (accept != null) answer(accept!, ButtonTone.mint),
              if (refuse != null) answer(refuse!, ButtonTone.line, enabled: form.text('note')?.trim().isNotEmpty ?? false),
            ],
          );
        },
      ),
    ],
  );
}
