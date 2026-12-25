import 'dart:async';
import 'dart:math';

import 'package:flutter/foundation.dart';

import '../../../core/application/answers.dart';
import '../../../core/application/endpoint.dart';
import '../../../core/application/gateway.dart';
import '../../../core/application/kernel.dart';
import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../domain/chat.dart';
import 'chat_api.dart';

enum SendState { wait, failed }

/// A message on screen. Before the server has it, it waits or has failed.
class Shown {
  const Shown(this.message, [this.state]);

  final Message message;
  final SendState? state;
}

/// One open conversation: its messages, what arrives live, and what is on its way out.
class ChatRoom extends ChangeNotifier {
  ChatRoom(this._kernel, this._conversation) : seenAt = _conversation.seenAt {
    final live = _kernel.live;
    _hearing = [
      live.on('message').where(_isHere).listen((news) => _arrived(news.need('message', Message.new))),
      live.on('message_removed').where(_isHere).listen((news) => erase(news.text('id'))),
      live.on('read').where(_isHere).listen((news) {
        seenAt = news.text('at');
        notifyListeners();
      }),
      live.on('typing').where(_isHere).listen((_) => _hisPen()),
    ];
    live.isOpen.addListener(_lineChanged);
    // Without a line the page asks by itself.
    _poll = Timer.periodic(_askAgain, (_) => live.isOpen.value ? null : catchUp());
    open();
  }

  static const _page = 30;
  static const _askAgain = Duration(seconds: 5);
  static const _typingShown = Duration(seconds: 4);
  static const _typingSent = Duration(seconds: 3);
  static final _dice = Random.secure();

  final Kernel _kernel;
  Conversation _conversation;
  late final List<StreamSubscription<Json>> _hearing;
  late final Timer _poll;
  Timer? _hush;
  DateTime _told = DateTime(0);
  bool _over = false;

  final _rows = <String, Shown>{};
  List<Shown> rows = const [];
  String? _older;
  String? seenAt;
  bool typing = false;
  bool loading = true;
  Failure? failure;

  String get _id => _conversation.id;
  bool get hasOlder => _older != null;

  /// In the name of a place, colleagues write on the same side.
  bool isMine(Message message) => _conversation.asPlace != null ? message.forPlace : message.sender.id == _kernel.session.me?.id;

  /// The last of my messages, when the other side has read it.
  String? get seenKey {
    final last = rows.where((row) => row.state == null && isMine(row.message)).lastOrNull?.message;
    final at = seenAt;
    return last == null || at == null || DateTime.parse(at).isBefore(DateTime.parse(last.createdAt)) ? null : last.key;
  }

  void follow(Conversation now) {
    _conversation = now;
    seenAt = now.seenAt ?? seenAt;
  }

  bool _isHere(Json news) => news.text('conversation_id') == _id;

  @override
  void notifyListeners() {
    if (!_over) super.notifyListeners();
  }

  @override
  void dispose() {
    _over = true;
    for (final one in _hearing) {
      one.cancel().ignore();
    }
    _kernel.live.isOpen.removeListener(_lineChanged);
    _poll.cancel();
    _hush?.cancel();
    super.dispose();
  }

  void _lineChanged() => _kernel.live.isOpen.value ? catchUp() : null;

  /// Keeps one row per message, in the order it was written. Ids grow with time, and what is still on its way out stays at the end.
  void _put(Iterable<Shown> some) {
    for (final row in some) {
      _rows[row.message.key] = row;
    }
    rows = [..._rows.values]
      ..sort(
        (a, b) => a.state == null && b.state != null
            ? -1
            : a.state != null && b.state == null
            ? 1
            : a.message.id.compareTo(b.message.id),
      );
    notifyListeners();
  }

  Future<Answer<List<Message>>> _ask(Json query) async => Answers.open(ChatApi.messages(_id), await _kernel.gateway.read(ChatApi.messages(_id).path, query));

  Future<void> open() async {
    loading = true;
    failure = null;
    notifyListeners();
    try {
      final answer = await _ask(const {'per_page': _page});
      _older = answer.meta.maybe('next_cursor');
      loading = false;
      _put(answer.data.map(Shown.new));
      _read();
    } on Failure catch (refusal) {
      loading = false;
      failure = refusal;
      notifyListeners();
    }
  }

  Future<void> more() async {
    final cursor = _older;
    if (cursor == null) return;
    _older = null;
    try {
      final answer = await _ask({'per_page': _page, 'cursor': cursor});
      _older = answer.meta.maybe('next_cursor');
      _put(answer.data.map(Shown.new));
    } on Failure {
      _older = cursor;
    }
  }

  /// What was written while the line was down.
  Future<void> catchUp() async {
    final last = rows.where((row) => row.state == null).lastOrNull;
    if (last == null) return loading ? null : open();
    try {
      final answer = await _ask({'after': last.message.id});
      if (answer.data.isEmpty) return;
      _put(answer.data.map(Shown.new));
      _read();
    } on Failure {
      // The next round asks again.
    }
  }

  Future<void> _read() async {
    if (_over) return;
    await _kernel.gateway.send(Verb.post, ChatApi.read(_id).path).catchError((_) => <String, dynamic>{});
    _kernel.session.countChats().ignore();
  }

  void _arrived(Message message) {
    typing = false;
    _put([Shown(message)]);
    _read();
  }

  void _hisPen() {
    typing = true;
    _hush?.cancel();
    _hush = Timer(_typingShown, () {
      typing = false;
      notifyListeners();
    });
    notifyListeners();
  }

  /// Lets the other side know, at most once in a few seconds.
  void type() {
    final now = DateTime.now();
    if (now.difference(_told) < _typingSent) return;
    _told = now;
    _kernel.gateway.send(Verb.post, ChatApi.typing(_id).path).ignore();
  }

  Future<void> send({String? body, Sticker? sticker, List<Media> photos = const [], Message? answers}) => deliver(
    Message({
      'id': '~${DateTime.now().millisecondsSinceEpoch}',
      'key': _key(),
      'sender': _kernel.session.me,
      'for_place': _conversation.asPlace != null,
      'body': body?.trim(),
      'sticker': sticker,
      'photos': [for (final photo in photos) photo],
      'reply_to': answers == null ? null : {'id': answers.id, 'name': answers.sender.name, 'text': answers.body},
      'removed': false,
      'created_at': DateTime.now().toUtc().toIso8601String(),
    }),
  );

  /// Shows at once, and says so when it could not leave. Sent again it is still one message.
  Future<void> deliver(Message message) async {
    _put([Shown(message, SendState.wait)]);
    try {
      final envelope = await _kernel.gateway.send(Verb.post, ChatApi.send(_id).path, {
        'key': message.key,
        'body': message.body,
        'sticker_id': message.sticker?.id,
        'attachments': [for (final photo in message.photos) photo.id],
        'reply_to_id': message.raw.need('reply_to', (row) => row).maybe('id'),
      });
      _put([Shown(envelope.need('data', Message.new))]);
    } on Failure catch (refusal) {
      _put([Shown(message, SendState.failed)]);
      if (refusal.status != 0) _kernel.explain(refusal);
    }
  }

  void erase(String message) => _put([
    for (final row in rows)
      if (row.message.id == message) Shown(row.message.erased),
  ]);

  /// A random name in the form the API knows (UUID 4).
  static String _key() {
    final bytes = [for (var at = 0; at < 16; at++) _dice.nextInt(256)];
    bytes[6] = bytes[6] & 0x0F | 0x40;
    bytes[8] = bytes[8] & 0x3F | 0x80;
    final hex = [for (final byte in bytes) byte.toRadixString(16).padLeft(2, '0')].join();
    return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
  }
}
