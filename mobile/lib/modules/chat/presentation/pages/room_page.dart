import '../../../../core/presentation/ui.dart';
import '../../application/chat_api.dart';
import '../../application/chat_room.dart';
import '../../domain/chat.dart';
import '../widgets/bubble.dart';
import '../widgets/composer.dart';

/// One conversation, from the head to the writing line.
class RoomPage extends StatelessWidget {
  const RoomPage(this.id, {super.key, this.base = '/chat'});

  final String id;
  final String base;

  @override
  Widget build(BuildContext context) => ColoredBox(
    color: Shade.page,
    child: Load(
      ChatApi.one(id),
      waiting: const Padding(padding: EdgeInsets.all(16), child: UiSkeleton(rows: 6)),
      builder: (context, conversation, _) => _Room(conversation, base: base),
    ),
  );
}

class _Room extends StatefulWidget {
  const _Room(this.conversation, {required this.base});

  final Conversation conversation;
  final String base;

  @override
  State<_Room> createState() => _RoomState();
}

class _RoomState extends State<_Room> {
  late final _room = ChatRoom(context.kernel, widget.conversation);
  Message? _answers;

  Conversation get _about => widget.conversation;

  @override
  void didUpdateWidget(_Room old) {
    super.didUpdateWidget(old);
    _room.follow(_about);
  }

  @override
  void dispose() {
    _room.dispose();
    super.dispose();
  }

  Future<void> _takeBack(Message message) async {
    final (kernel, t) = (context.kernel, context.t);
    final done = await kernel.act(
      Verb.delete,
      ChatApi.takeBack(message.id),
      ask: Question(t('chat.take_back_ask'), body: t('chat.take_back_body'), yes: t('chat.take_back'), icon: 'trash-2', tone: Tone.red),
    );
    if (done != null) _room.erase(message.id);
  }

  void _tools() => openSheet<void>(context, (sheet) {
    final (kernel, t) = (context.kernel, context.t);
    final way = _about.muted ? 'unmute' : 'mute';
    void choose(VoidCallback next) {
      Navigator.of(sheet).pop();
      next();
    }

    Future<void> leaveAfter(Verb verb, Endpoint<void> to, Question ask, [Json? body]) async {
      if (await kernel.act(verb, to, body: body, ask: ask) != null) kernel.navigation.leave(widget.base);
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 22, 16, 16),
      child: UiGrid(
        columns: 2,
        children: [
          UiDoor(
            icon: _about.muted ? 'bell-ring' : 'bell-off',
            label: t('chat.$way'),
            onTap: () => choose(
              () => kernel.act(
                Verb.put,
                ChatApi.one(_about.id),
                body: {'muted': !_about.muted},
                ask: Question(t('chat.${way}_ask'), body: t('chat.${way}_body'), yes: t('chat.$way'), icon: _about.muted ? 'bell-ring' : 'bell-off'),
              ),
            ),
          ),
          UiDoor(
            icon: 'trash-2',
            label: t('chat.hide'),
            onTap: () => choose(
              () => leaveAfter(
                Verb.delete,
                Endpoint.none(ChatApi.one(_about.id).path),
                Question(t('chat.hide_ask'), body: t('chat.hide_body'), yes: t('chat.hide'), icon: 'trash-2', tone: Tone.red),
              ),
            ),
          ),
          if (_about.personId case final person?) ...[
            UiDoor(
              icon: 'ban',
              label: t('chat.block'),
              ink: Shade.red,
              onTap: () => choose(
                () => leaveAfter(
                  Verb.post,
                  ChatApi.block,
                  Question(t('chat.block_ask', {'name': _about.name}), body: t('chat.block_body'), yes: t('chat.block'), icon: 'ban', tone: Tone.red),
                  {'person_id': person},
                ),
              ),
            ),
            UiDoor(icon: 'flag', label: t('social.report'), ink: Shade.red, onTap: () => choose(() => kernel.navigation.open('/app/report/user/$person'))),
          ],
        ],
      ),
    );
  });

  Widget _head(BuildContext context) {
    final t = context.t;
    final sub = _room.typing
        ? t('chat.typing')
        : _about.asPlace != null
        ? t('chat.as', {'name': _about.asPlace!.name})
        : _room.seenAt != null
        ? t('chat.last_here', {'when': context.show.ago(_room.seenAt!)})
        : null;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: Shade.card,
        border: Border(bottom: BorderSide(color: Shade.line)),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.all(8),
          child: Row(
            spacing: 6,
            children: [
              UiButton.icon('arrow-left', label: t('common.back'), onTap: () => context.kernel.navigation.back(widget.base)),
              Expanded(
                child: UiTap(
                  to: _about.to,
                  color: Shade.clear,
                  radius: 16,
                  child: Row(
                    spacing: 11,
                    children: [
                      UiAvatar(media: _about.picture, icon: _about.icon, size: 48, name: _about.name),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Semantics(
                              header: true,
                              child: Text(_about.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.strong),
                            ),
                            if (sub != null) Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.tiny),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              UiButton.icon('menu', label: t('chat.options'), onTap: _tools),
            ],
          ),
        ),
      ),
    );
  }

  Widget _messages(BuildContext context) {
    final (t, show) = (context.t, context.show);
    if (_room.failure != null && _room.rows.isEmpty) {
      return SingleChildScrollView(
        child: UiEmpty(
          icon: 'cloud-off',
          title: t('errors.load_title'),
          body: t('errors.load_body'),
          actions: [UiButton(t('common.retry'), icon: 'rotate-cw', tone: ButtonTone.soft, onTap: _room.open)],
        ),
      );
    }
    if (_room.loading && _room.rows.isEmpty) return const Padding(padding: EdgeInsets.all(16), child: UiSkeleton(rows: 6));
    if (_room.rows.isEmpty) {
      return Center(
        child: SingleChildScrollView(
          child: UiEmpty(icon: 'hand-heart', title: t('chat.first'), body: t('chat.first_body')),
        ),
      );
    }
    final rows = _room.rows.reversed.toList();
    final seen = _room.seenKey;
    // The newest message is the first of a list that grows upwards, so it stays in sight and older ones never push the page.
    return ListView.builder(
      reverse: true,
      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
      padding: const EdgeInsets.fromLTRB(12, 14, 12, 14),
      itemCount: rows.length + 1,
      itemBuilder: (context, at) {
        if (at == rows.length) {
          return _room.hasOlder
              ? Center(
                  child: UiButton(t('chat.older'), icon: 'history', size: ButtonSize.sm, tone: ButtonTone.soft, onTap: _room.more),
                )
              : const SizedBox.shrink();
        }
        final row = rows[at];
        final message = row.message;
        final day = Calendar.parse(message.createdAt);
        final before = at + 1 < rows.length ? Calendar.parse(rows[at + 1].message.createdAt) : null;
        final newDay = before == null || before.day != day.day || before.month != day.month || before.year != day.year;
        final mine = _room.isMine(message);
        return Column(
          key: ValueKey(message.key),
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (newDay)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 10),
                child: Center(child: UiTag(show.day(message.createdAt))),
              ),
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 3),
              child: Bubble(
                row,
                mine: mine,
                named: _about.asPlace != null && mine,
                seen: seen == message.key,
                onAnswer: () => setState(() => _answers = message),
                onRemove: () => _takeBack(message),
                onAgain: () => _room.deliver(message),
              ),
            ),
            if (at == 0 && _room.typing)
              Align(
                alignment: AlignmentDirectional.centerStart,
                child: Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: UiTag(t('chat.typing'), icon: 'message-circle'),
                ),
              ),
          ],
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: _room,
    builder: (context, _) => Column(
      children: [
        _head(context),
        Expanded(child: _messages(context)),
        Composer(_room, answers: _answers, onAnswered: () => setState(() => _answers = null)),
      ],
    ),
  );
}
