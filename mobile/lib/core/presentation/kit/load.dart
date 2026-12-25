import 'package:flutter/widgets.dart';

import '../../application/answers.dart';
import '../../application/endpoint.dart';
import '../../application/gateway.dart';
import '../../domain/json.dart';
import '../context.dart';
import 'ui_button.dart';
import 'ui_lines.dart';
import 'ui_page.dart';

/// Reads one address and draws it: at once when it was seen before, then again when a fresh answer or a change arrives.
class Load<T> extends StatefulWidget {
  const Load(
    this.to, {
    super.key,
    this.query = const {},
    required this.builder,
    this.waiting,
    this.extra = false,
    this.fresh = false,
    this.beside = const [],
    this.live = const [],
    this.shut,
  });

  final Endpoint<T> to;
  final Json query;
  final Widget Function(BuildContext context, T data, Json meta) builder;
  final Widget? waiting;

  /// The page does well without it: nothing shows while it loads, or when it cannot.
  final bool extra;

  /// Shows nothing older than this visit, for a form that edits what it reads.
  final bool fresh;

  /// What the builder reads next, asked for at the same moment.
  final List<Endpoint<Object?>> beside;

  /// News that makes the answer old, such as 'message'.
  final List<String> live;

  /// Said in place of the usual words when the API keeps this from the reader.
  final Widget? shut;

  @override
  State<Load<T>> createState() => _LoadState<T>();
}

class _LoadState<T> extends State<Load<T>> {
  late final Answers _answers = context.kernel.answers;
  late final _hearing = [for (final news in widget.live) context.kernel.live.on(news).listen((_) => _age(now: true))];

  Answer<T>? _answer;
  Failure? _failure;
  String _key = '';
  bool _stale = false;
  bool _shown = true;

  @override
  void initState() {
    super.initState();
    _answers.version.addListener(_age);
    _hearing;
    _open();
  }

  @override
  void didUpdateWidget(Load<T> old) {
    super.didUpdateWidget(old);
    if (_answers.keyOf(widget.to, widget.query) != _key) _open();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // A page under another one waits until it is seen again before it asks.
    _shown = ModalRoute.isCurrentOf(context) ?? true;
    if (_shown && _stale) _fetch();
  }

  @override
  void dispose() {
    _answers.version.removeListener(_age);
    for (final one in _hearing) {
      one.cancel().ignore();
    }
    super.dispose();
  }

  void _age({bool now = false}) {
    _stale = true;
    if (_shown && mounted) _fetch(now: now);
  }

  void _open() {
    _key = _answers.keyOf(widget.to, widget.query);
    _answer = widget.fresh ? null : _answers.peek(widget.to, widget.query);
    _failure = null;
    if (_answer == null && !widget.fresh) _recall();
    widget.beside.forEach(_answers.warm);
    _fetch();
  }

  Future<void> _recall() async {
    final key = _key;
    final kept = await _answers.recall(widget.to, widget.query);
    if (kept != null && mounted && key == _key && _answer == null) setState(() => _answer = kept);
  }

  Future<void> _fetch({bool now = false}) async {
    _stale = false;
    final key = _key;
    try {
      final fresh = await _answers.fetch(widget.to, widget.query, now);
      if (mounted && key == _key) {
        setState(() {
          _answer = fresh;
          _failure = null;
        });
      }
    } on Failure catch (failure) {
      if (mounted && key == _key) setState(() => _failure = failure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    if (_answer case final answer? when _failure?.status != 404) return widget.builder(context, answer.data, answer.meta);
    if (widget.extra) return const SizedBox.shrink();
    return switch (_failure) {
      null => widget.waiting ?? const UiSkeleton(),
      Failure(status: 403 || 404) when widget.shut != null => widget.shut!,
      Failure(status: 404) => UiEmpty(icon: 'search', title: t('errors.missing_title'), body: t('errors.missing_body')),
      Failure(status: 403) => UiEmpty(icon: 'lock', title: t('errors.load_title'), body: _failure!.message),
      _ => UiEmpty(
        icon: 'cloud-off',
        title: t('errors.load_title'),
        body: t('errors.load_body'),
        actions: [
          UiButton(
            t('common.retry'),
            icon: 'undo-2',
            tone: ButtonTone.soft,
            onTap: () {
              setState(() => _failure = null);
              _fetch();
            },
          ),
        ],
      ),
    };
  }
}

/// The same, with a whole page around it while it is on its way.
class LoadPage<T> extends StatelessWidget {
  const LoadPage(this.to, {super.key, required this.builder, this.query = const {}, this.fresh = false, this.beside = const [], this.live = const [], this.shut});

  final Endpoint<T> to;
  final Json query;
  final Widget Function(BuildContext context, T data) builder;
  final bool fresh;
  final List<Endpoint<Object?>> beside;
  final List<String> live;
  final Widget? shut;

  @override
  Widget build(BuildContext context) => Load(
    to,
    shut: shut == null ? null : UiPage(children: [shut!]),
    live: live,
    query: query,
    fresh: fresh,
    beside: beside,
    waiting: const UiPage(children: [UiSkeleton(rows: 1, tall: true), UiSkeleton(rows: 4)]),
    builder: (context, data, _) => builder(context, data),
  );
}

/// A list with previous and next pages. Works with the API's cursor lists and its page lists.
class Listing<T> extends StatefulWidget {
  const Listing(
    this.to, {
    super.key,
    this.query = const {},
    required this.builder,
    required this.empty,
    this.waiting,
    this.icon = 'paw-print',
    this.body,
    this.emptyActions = const [],
    this.onMeta,
    this.live = const [],
  });

  final Endpoint<List<T>> to;
  final Json query;
  final Widget Function(BuildContext context, List<T> rows) builder;

  /// Said when there is nothing.
  final String empty;
  final String? body;
  final String icon;
  final Widget? waiting;
  final List<Widget> emptyActions;

  /// Hears what comes beside the first page of rows, such as counts.
  final ValueChanged<Json>? onMeta;
  final List<String> live;

  @override
  State<Listing<T>> createState() => _ListingState<T>();
}

class _ListingState<T> extends State<Listing<T>> {
  Json _position = const {};

  @override
  void didUpdateWidget(Listing<T> old) {
    super.didUpdateWidget(old);
    final answers = context.kernel.answers;
    if (answers.keyOf(old.to, old.query) != answers.keyOf(widget.to, widget.query)) _position = const {};
  }

  void _go(Json to) {
    setState(() => _position = to);
    Scrollable.maybeOf(context)?.position.jumpTo(0);
  }

  static Json? _next(Json meta) => switch (meta) {
    {'next_cursor': final String cursor} => {'cursor': cursor},
    {'has_more': true} => {'page': (meta.number('page')?.toInt() ?? 1) + 1},
    _ => null,
  };

  static Json? _previous(Json meta) {
    if (meta['prev_cursor'] case final String cursor) return {'cursor': cursor};
    final page = meta.number('page')?.toInt() ?? 1;
    return page > 1 ? {'page': page - 1} : null;
  }

  @override
  Widget build(BuildContext context) => Load(
    widget.to,
    query: {...widget.query, ..._position},
    live: widget.live,
    waiting: widget.waiting,
    builder: (context, rows, meta) {
      if (widget.onMeta case final hear? when _position.isEmpty) WidgetsBinding.instance.addPostFrameCallback((_) => mounted ? hear(meta) : null);
      if (rows.isEmpty) return UiEmpty(icon: widget.icon, title: widget.empty, body: widget.body, actions: widget.emptyActions);
      final (previous, next) = (_previous(meta), _next(meta));
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        spacing: 16,
        children: [
          widget.builder(context, rows),
          if (previous != null || next != null)
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              spacing: 10,
              children: [
                UiButton(context.t('common.previous'), size: ButtonSize.sm, tone: ButtonTone.soft, icon: 'chevron-left', enabled: previous != null, onTap: () => _go(previous!)),
                UiButton(context.t('common.next'), size: ButtonSize.sm, tone: ButtonTone.soft, icon: 'chevron-right', enabled: next != null, onTap: () => _go(next!)),
              ],
            ),
        ],
      );
    },
  );
}

/// A list drawn as lines, the usual case.
Widget lines<T>(List<T> rows, Widget Function(T row) line) => UiRows([for (final row in rows) line(row)]);

/// A list drawn as cards under each other.
Widget cards<T>(List<T> rows, Widget Function(T row) card) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 12, children: [for (final row in rows) card(row)]);
