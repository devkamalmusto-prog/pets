import '../../../../core/presentation/ui.dart';

/// Someone or some place in one line, with the way to their page.
class PersonLine extends StatelessWidget {
  const PersonLine({super.key, required this.name, required this.to, this.avatar, this.sub, this.icon = 'user', this.action});

  PersonLine.of(Person person, {super.key, this.sub, this.action}) : name = person.name, to = '/people/${person.slug}', avatar = person.avatar, icon = 'user';

  final String name;
  final String to;
  final Media? avatar;
  final String? sub;
  final String icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Row(
    children: [
      Expanded(
        child: UiTap(
          to: to,
          color: Shade.clear,
          radius: 16,
          child: Row(
            spacing: 12,
            children: [
              UiAvatar(media: avatar, icon: icon, size: 50, name: name),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(name, style: Letter.strong),
                    if (sub != null && sub!.isNotEmpty) Text(sub!, style: Letter.tiny),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
      ?action,
    ],
  );
}
