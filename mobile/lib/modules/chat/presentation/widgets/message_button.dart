import '../../../../core/presentation/ui.dart';
import '../../../community/presentation/widgets/social_buttons.dart';
import '../../application/chat_api.dart';

/// Opens the conversation with a person or an organization, new or old.
class MessageButton extends StatefulWidget {
  const MessageButton({super.key, this.person, this.organization, this.desk, required this.name, this.tone = ButtonTone.soft, this.small = false});

  final String? person;
  final String? organization;

  /// The desk that writes, in the name of the [organization] when there is one. The conversation opens there.
  final String? desk;
  final String name;
  final ButtonTone tone;

  /// Only the icon, for the end of a line.
  final bool small;

  @override
  State<MessageButton> createState() => _MessageButtonState();
}

class _MessageButtonState extends State<MessageButton> {
  bool _busy = false;

  Future<void> _open() async {
    final kernel = context.kernel;
    if (!signedInHere(kernel)) return;
    setState(() => _busy = true);
    final body = {'person_id': ?widget.person, 'organization_id': ?widget.organization, if (widget.desk != null && widget.organization != null) 'as_place': true};
    final answer = await kernel.act(Verb.post, ChatApi.open, body: body, quiet: true);
    if (mounted) setState(() => _busy = false);
    if (answer != null) kernel.navigation.open('${widget.desk == null ? '' : '/desk/${widget.desk}'}/chat/${answer.data.id}');
  }

  @override
  Widget build(BuildContext context) {
    final t = context.t;
    if (widget.person != null && widget.person == context.kernel.session.me?.id) return const SizedBox.shrink();
    return widget.small
        ? UiButton.icon('message-circle', label: t('social.message_to', {'name': widget.name}), size: ButtonSize.sm, busy: _busy, onTap: _open)
        : UiButton(t('social.message'), icon: 'message-circle', tone: widget.tone, busy: _busy, onTap: _open);
  }
}
