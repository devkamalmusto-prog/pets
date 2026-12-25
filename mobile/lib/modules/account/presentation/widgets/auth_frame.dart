import '../../../../core/application/kernel.dart';
import '../../../../core/presentation/ui.dart';

/// Opens the page someone came from, or the start of their own area.
void welcome(Kernel kernel, {String? next}) {
  // Only addresses inside this app; "//other.site" is not one of them.
  final inside = next != null && RegExp(r'^/(?![/\\])').hasMatch(next);
  kernel.navigation.go(inside ? next : kernel.session.me?.home ?? '/');
}

/// The same frame for signing in, joining and coming back.
class AuthFrame extends StatelessWidget {
  const AuthFrame({super.key, required this.title, required this.children, this.sub, this.picture = 'dog'});

  final String title;
  final String? sub;
  final String picture;
  final List<Widget> children;

  static const _picture = 128.0;

  @override
  Widget build(BuildContext context) => UiPage(
    children: [
      Center(
        child: ClipOval(
          child: UiBrand.photo(picture, width: _picture, height: _picture),
        ),
      ),
      Semantics(
        header: true,
        child: Text(title, textAlign: TextAlign.center, style: Letter.hero),
      ),
      if (sub != null) Text(sub!, textAlign: TextAlign.center, style: Letter.body.on(Shade.mute)),
      ...children,
    ],
  );
}
