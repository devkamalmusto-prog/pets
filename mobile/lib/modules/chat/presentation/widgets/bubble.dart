import '../../../../core/presentation/ui.dart';
import '../../application/chat_room.dart';
import '../../domain/chat.dart';

/// One message: its text, sticker, photos or card, with its time. Holding it opens what can be done with it.
class Bubble extends StatelessWidget {
  const Bubble(this.row, {super.key, required this.mine, this.named = false, this.seen = false, required this.onAnswer, required this.onRemove, required this.onAgain});

  final Shown row;
  final bool mine;

  /// Says which colleague wrote it.
  final bool named;
  final bool seen;
  final VoidCallback onAnswer;
  final VoidCallback onRemove;
  final VoidCallback onAgain;

  static const _share = 0.78;
  static const _sticker = 140.0;

  Message get _message => row.message;

  void _tools(BuildContext context) => openSheet<void>(context, (context) {
    final t = context.t;
    void choose(VoidCallback next) {
      Navigator.of(context).pop();
      next();
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 22, 16, 16),
      child: UiGrid(
        columns: 2,
        children: [
          UiDoor(icon: 'reply', label: t('chat.reply'), onTap: () => choose(onAnswer)),
          if (_message.sender.id == context.kernel.session.me?.id) UiDoor(icon: 'trash-2', label: t('chat.take_back'), ink: Shade.red, onTap: () => choose(onRemove)),
        ],
      ),
    );
  });

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    final plain = _message.sticker != null && !_message.removed;
    final ink = mine && !plain ? Shade.white : Shade.ink;
    final quiet = mine && !plain ? Shade.white.withValues(alpha: 0.82) : Shade.mute;
    final low = Radius.circular(mine ? 20 : 6), own = Radius.circular(mine ? 6 : 20);
    final inside = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      spacing: 5,
      children: [
        if (named) Text(_message.sender.name, style: Letter.tiny.bold.on(quiet)),
        if (_message.removed)
          Row(
            mainAxisSize: MainAxisSize.min,
            spacing: 7,
            children: [
              UiIcon('ban', size: 19, color: quiet),
              Flexible(child: Text(t('chat.removed'), style: Letter.note.on(quiet))),
            ],
          )
        else ...[
          if (_message.answers case final quote?) _QuoteBox(quote, light: mine && !plain),
          if (_message.sticker?.picture case final picture?)
            UiPicture(picture.url, width: _sticker, height: _sticker, fit: BoxFit.contain, label: _message.sticker!.name, blank: const SizedBox.shrink()),
          if (_message.photos.isNotEmpty) _photos(context),
          if (_message.body case final body?) Text(body, style: Letter.body.on(ink)),
          if (_message.link case final link?)
            UiTap(
              to: link.to,
              color: Shade.well,
              radius: 14,
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Row(
                  spacing: 10,
                  children: [
                    UiIcon('link-2', size: 28, color: Shade.brand),
                    Expanded(child: Text(link.title, style: Letter.label.on(Shade.brand))),
                  ],
                ),
              ),
            ),
        ],
        Row(
          mainAxisSize: MainAxisSize.min,
          spacing: 4,
          children: [
            Text(context.show.clock(_message.createdAt), style: Letter.tiny.on(quiet).copyWith(fontSize: 12.5)),
            if (mine && !_message.removed)
              UiIcon(
                switch (row.state) {
                  SendState.wait => 'clock',
                  SendState.failed => 'circle-alert',
                  null => seen ? 'check-check' : 'check',
                },
                size: 17,
                color: quiet,
                label: t('chat.state.${row.state?.name ?? (seen ? 'seen' : 'sent')}'),
              ),
          ],
        ),
      ],
    );
    return Align(
      alignment: mine ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (row.state == SendState.failed) UiButton.icon('rotate-cw', label: t('common.retry'), size: ButtonSize.sm, ink: Shade.red, onTap: onAgain),
          ConstrainedBox(
            constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * _share),
            child: GestureDetector(
              onLongPress: _message.removed || row.state != null ? null : () => _tools(context),
              child: plain
                  ? inside
                  : DecoratedBox(
                      decoration: BoxDecoration(
                        color: mine ? Shade.brand : Shade.card,
                        border: mine ? null : Border.all(color: Shade.line),
                        borderRadius: BorderRadiusDirectional.only(topStart: const Radius.circular(20), topEnd: const Radius.circular(20), bottomStart: low, bottomEnd: own),
                      ),
                      child: Padding(padding: const EdgeInsets.fromLTRB(14, 9, 14, 8), child: inside),
                    ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _photos(BuildContext context) {
    final photos = _message.photos;
    final side = photos.length == 1 ? 220.0 : 118.0;
    return Wrap(
      spacing: 5,
      runSpacing: 5,
      children: [
        for (final photo in photos)
          UiTap(
            radius: 14,
            label: context.t('social.photo_of', {'name': _message.sender.name}),
            onTap: () => context.kernel.device.open(photo.url),
            child: UiPicture(photo.small, width: side, height: side),
          ),
      ],
    );
  }
}

class _QuoteBox extends StatelessWidget {
  const _QuoteBox(this.quote, {required this.light});

  final Quote quote;
  final bool light;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
    decoration: BoxDecoration(
      color: light ? Shade.white.withValues(alpha: 0.13) : Shade.well,
      border: BorderDirectional(start: BorderSide(color: light ? Shade.mint : Shade.brand, width: 4)),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(quote.name, style: Letter.tiny.bold.on(light ? Shade.white : Shade.ink)),
        Text(quote.text ?? context.t('chat.a_photo'), maxLines: 2, overflow: TextOverflow.ellipsis, style: Letter.note.on(light ? Shade.white : Shade.mute)),
      ],
    ),
  );
}
