import 'package:material_ui/material_ui.dart';

import '../../../../core/presentation/ui.dart';
import '../../application/chat_room.dart';
import '../../domain/chat.dart';
import 'sticker_board.dart';

/// Where a message is written: words, photos and stickers, under the thumb.
class Composer extends StatefulWidget {
  const Composer(this.room, {super.key, required this.answers, required this.onAnswered});

  final ChatRoom room;

  /// The message this one replies to.
  final Message? answers;
  final VoidCallback onAnswered;

  @override
  State<Composer> createState() => _ComposerState();
}

class _ComposerState extends State<Composer> {
  static const _mostPhotos = 6;
  static const _length = 2000;

  final _text = TextEditingController();
  final _focus = FocusNode();
  List<Media> _photos = const [];
  bool _busy = false;
  bool _stickers = false;

  bool get _ready => !_busy && (_text.text.trim().isNotEmpty || _photos.isNotEmpty);

  @override
  void initState() {
    super.initState();
    _focus.addListener(() => _focus.hasFocus && _stickers ? setState(() => _stickers = false) : null);
  }

  @override
  void didUpdateWidget(Composer old) {
    super.didUpdateWidget(old);
    if (widget.answers != null && widget.answers != old.answers) _focus.requestFocus();
  }

  @override
  void dispose() {
    _text.dispose();
    _focus.dispose();
    super.dispose();
  }

  void _send() {
    if (!_ready) return;
    widget.room.send(body: _text.text, photos: _photos, answers: widget.answers);
    setState(() {
      _text.clear();
      _photos = const [];
    });
    widget.onAnswered();
  }

  void _stick(Sticker sticker) {
    widget.room.send(sticker: sticker, answers: widget.answers);
    setState(() => _stickers = false);
    widget.onAnswered();
  }

  Future<void> _choose() async {
    final kernel = context.kernel;
    final source = await askSource(context);
    if (source == null) return;
    final chosen = await kernel.device.pick(source, many: true);
    if (chosen.isEmpty || !mounted) return;
    setState(() => _busy = true);
    for (final file in chosen.take(_mostPhotos - _photos.length)) {
      final sent = await kernel.upload(file, 'chat');
      if (!mounted) return;
      if (sent != null) setState(() => _photos = [..._photos, sent]);
    }
    setState(() => _busy = false);
  }

  void _flipStickers() {
    if (!_stickers) _focus.unfocus();
    setState(() => _stickers = !_stickers);
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: Shade.card,
        border: Border(top: BorderSide(color: Shade.line)),
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 8, 8, 8),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 8,
            children: [
              if (_stickers) StickerBoard(onPick: _stick),
              if (widget.answers case final answers?)
                Container(
                  decoration: BoxDecoration(
                    color: Shade.well,
                    border: BorderDirectional(start: BorderSide(color: Shade.brand, width: 4)),
                  ),
                  padding: const EdgeInsetsDirectional.only(start: 12),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(answers.sender.name, style: Letter.tiny.bold.on(Shade.ink)),
                            Text(answers.inOneLine(t.call), maxLines: 1, overflow: TextOverflow.ellipsis, style: Letter.note),
                          ],
                        ),
                      ),
                      UiButton.icon('x', label: t('common.cancel'), size: ButtonSize.sm, onTap: widget.onAnswered),
                    ],
                  ),
                ),
              if (_photos.isNotEmpty || _busy)
                SizedBox(
                  height: 78,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    children: [
                      for (final photo in _photos)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(end: 8),
                          child: UiTap(
                            radius: 14,
                            label: t('form.remove_photo'),
                            onTap: () => setState(() => _photos = [..._photos]..remove(photo)),
                            child: Stack(
                              children: [
                                UiPicture(photo.small, width: 78, height: 78),
                                PositionedDirectional(
                                  top: 4,
                                  end: 4,
                                  child: DecoratedBox(
                                    decoration: BoxDecoration(color: Shade.card, shape: BoxShape.circle),
                                    child: Padding(
                                      padding: const EdgeInsets.all(4),
                                      child: UiIcon('x', size: 18, color: Shade.brand),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      if (_busy)
                        DecoratedBox(
                          decoration: BoxDecoration(color: Shade.well, borderRadius: Shade.round(14)),
                          child: SizedBox.square(
                            dimension: 78,
                            child: Center(child: UiIcon('loader-circle', size: 30, color: Shade.brand, spin: true)),
                          ),
                        ),
                    ],
                  ),
                ),
              Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                spacing: 2,
                children: [
                  UiButton.icon('sticker', label: t('chat.stickers'), tone: _stickers ? ButtonTone.soft : ButtonTone.ghost, onTap: _flipStickers),
                  UiButton.icon('image-plus', label: t('form.add_photo'), enabled: !_busy && _photos.length < _mostPhotos, onTap: _choose),
                  const SizedBox(width: 2),
                  Expanded(
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        color: Shade.page,
                        borderRadius: Shade.round(20),
                        border: Border.all(color: Shade.line),
                      ),
                      child: TextField(
                        controller: _text,
                        focusNode: _focus,
                        textDirection: UiWords.directionOf(_text.text),
                        textAlign: UiWords.alignOf(context, UiWords.directionOf(_text.text)),
                        minLines: 1,
                        maxLines: 5,
                        maxLength: _length,
                        keyboardType: TextInputType.multiline,
                        textInputAction: TextInputAction.newline,
                        onChanged: (_) {
                          widget.room.type();
                          setState(() {});
                        },
                        style: Letter.body,
                        decoration: InputDecoration(
                          hintText: t('chat.write'),
                          hintStyle: Letter.body.on(Shade.hint),
                          border: InputBorder.none,
                          isCollapsed: true,
                          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
                          counterText: '',
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 6),
                  UiButton.icon('send', label: t('common.send'), tone: ButtonTone.brand, enabled: _ready, onTap: _send),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
