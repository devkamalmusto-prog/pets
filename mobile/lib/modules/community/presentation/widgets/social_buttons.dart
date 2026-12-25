import '../../../../core/application/config.dart';
import '../../../../core/application/kernel.dart';
import '../../../../core/presentation/ui.dart';

/// Whether someone is signed in. If not, the way there opens, and back here after it.
bool signedInHere(Kernel kernel) {
  if (kernel.session.signedIn) return true;
  kernel.navigation.open('${Uri(path: '/login', queryParameters: {'next': kernel.navigation.here})}');
  return false;
}

/// Following is one tap. Leaving asks first.
class FollowButton extends StatefulWidget {
  const FollowButton({super.key, required this.type, required this.id, required this.name});

  final String type;
  final String id;
  final String name;

  @override
  State<FollowButton> createState() => _FollowButtonState();
}

class _FollowButtonState extends State<FollowButton> {
  bool _busy = false;

  Future<void> _press() async {
    final kernel = context.kernel;
    if (!signedInHere(kernel)) return;
    final t = kernel.words.call;
    Future<void> run() => kernel.following.toggle(widget.type, widget.id);
    if (kernel.following.has(widget.type, widget.id)) {
      await kernel.voice.ask(Question(t('social.unfollow_ask', {'name': widget.name}), yes: t('social.unfollow_yes'), icon: 'heart', tone: Tone.brand), run);
    } else {
      setState(() => _busy = true);
      await run();
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: context.kernel.following,
    builder: (context, _) {
      final on = context.kernel.following.has(widget.type, widget.id);
      return UiButton(
        context.t(on ? 'social.following' : 'social.follow'),
        icon: on ? 'check' : 'heart',
        tone: on ? ButtonTone.mint : ButtonTone.soft,
        busy: _busy,
        onTap: _press,
      );
    },
  );
}

/// The phone's own share sheet, with the public address of a page.
class ShareButton extends StatelessWidget {
  const ShareButton(this.path, {super.key, this.small = false});

  final String path;
  final bool small;

  @override
  Widget build(BuildContext context) {
    void share() => context.kernel.device.share(Config.link(path));
    final label = context.t('common.share');
    return small ? UiButton.icon('share-2', label: label, size: ButtonSize.sm, onTap: share) : UiButton(label, icon: 'share-2', tone: ButtonTone.line, onTap: share);
  }
}
