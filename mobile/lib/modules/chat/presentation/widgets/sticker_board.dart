import '../../../../core/presentation/ui.dart';
import '../../application/chat_api.dart';
import '../../domain/chat.dart';

/// The sticker packs the team prepared, one animal at a time.
class StickerBoard extends StatefulWidget {
  const StickerBoard({super.key, required this.onPick});

  final ValueChanged<Sticker> onPick;

  @override
  State<StickerBoard> createState() => _StickerBoardState();
}

class _StickerBoardState extends State<StickerBoard> {
  static const _height = 236.0;
  static const _columns = 4;

  String? _chosen;

  @override
  Widget build(BuildContext context) => SizedBox(
    height: _height,
    child: Load(
      ChatApi.stickers,
      waiting: const UiSkeleton(rows: 2),
      builder: (context, packs, _) {
        if (packs.isEmpty) return Center(child: Text(context.t('chat.no_stickers'), style: Letter.note));
        final open = packs.where((pack) => pack.id == _chosen).firstOrNull ?? packs.first;
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 8,
          children: [
            UiTabs(
              tabs: [for (final pack in packs) (key: pack.id, label: pack.name, icon: pack.icon, count: 0)],
              open: open.id,
              onOpen: (key) => setState(() => _chosen = key),
            ),
            Expanded(
              child: GridView.builder(
                key: ValueKey(open.id),
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: _columns, mainAxisSpacing: 6, crossAxisSpacing: 6),
                itemCount: open.stickers.length,
                itemBuilder: (context, at) {
                  final sticker = open.stickers[at];
                  return UiTap(
                    color: Shade.clear,
                    radius: 14,
                    label: sticker.name,
                    onTap: () => widget.onPick(sticker),
                    child: Padding(
                      padding: const EdgeInsets.all(6),
                      child: sticker.picture == null
                          ? const SizedBox.shrink()
                          : UiPicture(sticker.picture!.small, width: 90, height: 90, fit: BoxFit.contain, blank: const SizedBox.shrink()),
                    ),
                  );
                },
              ),
            ),
          ],
        );
      },
    ),
  );
}
