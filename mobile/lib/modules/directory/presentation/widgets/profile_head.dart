import '../../../../core/presentation/ui.dart';

/// Top of any public profile: picture, name, state and the ways to reach it.
class ProfileHead extends StatelessWidget {
  const ProfileHead({super.key, required this.name, required this.icon, this.sub, this.media, this.cover, this.tags = const [], this.actions = const []});

  final String name;
  final String icon;
  final String? sub;
  final Media? media;
  final Media? cover;
  final List<Widget> tags;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) => UiPanel(
    padding: 0,
    children: [
      if (cover != null) ClipRRect(borderRadius: Shade.round(24), child: UiPicture(cover!.url, height: 130)),
      Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          spacing: 14,
          children: [
            Row(
              spacing: 14,
              children: [
                media == null ? UiWell(icon, size: 84) : UiAvatar(media: media, size: 84, ring: Shade.mint, name: name),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    spacing: 4,
                    children: [
                      Semantics(header: true, child: Text(name, style: Letter.title)),
                      if (sub != null && sub!.isNotEmpty) Text(sub!, style: Letter.note),
                    ],
                  ),
                ),
              ],
            ),
            if (tags.isNotEmpty) UiWrap(tags),
            if (actions.isNotEmpty) UiWrap(actions),
          ],
        ),
      ),
    ],
  );
}
