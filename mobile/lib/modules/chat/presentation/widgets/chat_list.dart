import '../../../../core/presentation/ui.dart';
import '../../application/chat_api.dart';
import '../../domain/chat.dart';

/// The conversations of a person, or of a [place] for its desk. New messages move theirs to the top at once.
class ChatList extends StatelessWidget {
  const ChatList({super.key, this.base = '/chat', this.place});

  /// Where a conversation opens.
  final String base;
  final String? place;

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return Kinds(
      kinds: [(key: 'all', label: t('chat.all'), icon: 'messages-square', count: 0), (key: 'unread', label: t('chat.unread'), icon: 'message-circle-heart', count: 0)],
      builder: (context, tabs, kind) => Filtered(
        const ['q'],
        above: tabs,
        placeholder: t('chat.search'),
        builder: (context, query) => Listing(
          ChatApi.all,
          query: {...query, 'status': ?kind, 'place': ?place, 'per_page': 20},
          live: const ['message', 'message_removed', 'read'],
          icon: 'message-circle',
          empty: t(kind == null ? 'chat.none' : 'chat.none_unread'),
          body: t(kind == null ? 'chat.none_body' : 'chat.none_unread_body'),
          waiting: const UiSkeleton(rows: 6),
          builder: (context, rows) => Column(
            spacing: 8,
            children: [for (final row in rows) _Line(row, to: '$base/${row.id}', plain: place != null)],
          ),
        ),
      ),
    );
  }
}

class _Line extends StatelessWidget {
  const _Line(this.row, {required this.to, required this.plain});

  final Conversation row;
  final String to;

  /// In a desk every conversation is the place's own, so that is not said again.
  final bool plain;

  @override
  Widget build(BuildContext context) {
    final (t, show) = (context.t, context.show);
    final last = row.last;
    final words = last == null ? '' : last.inOneLine(t.call);
    final fresh = row.unread > 0;
    return UiTap(
      to: to,
      warm: ChatApi.one(row.id),
      border: true,
      child: Padding(
        padding: const EdgeInsets.all(13),
        child: Row(
          spacing: 12,
          children: [
            UiAvatar(media: row.picture, icon: row.icon, size: 56, name: row.name),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                spacing: 2,
                children: [
                  Row(
                    spacing: 8,
                    children: [
                      Expanded(
                        child: Text(row.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.strong),
                      ),
                      if (row.lastAt != null) Text(show.ago(row.lastAt!), style: Letter.tiny),
                    ],
                  ),
                  Row(
                    spacing: 7,
                    children: [
                      Expanded(
                        child: Text(
                          last?.sender.id == context.kernel.session.me?.id && last != null ? t('chat.you', {'text': words}) : words,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: fresh ? Letter.note.bold.on(Shade.ink) : Letter.note,
                        ),
                      ),
                      if (row.muted) UiIcon('bell-off', size: 18, color: Shade.hint),
                      if (fresh)
                        Container(
                          constraints: const BoxConstraints(minWidth: 25),
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                          decoration: BoxDecoration(color: Shade.red, borderRadius: Shade.round(13)),
                          child: Text('${row.unread}', textAlign: TextAlign.center, style: Letter.tiny.bold.on(Shade.white)),
                        ),
                    ],
                  ),
                  if (row.asPlace != null && !plain) Text(t('chat.as', {'name': row.asPlace!.name}), style: Letter.tiny.on(Shade.brandLight)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
