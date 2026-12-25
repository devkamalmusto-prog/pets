import '../../../../core/presentation/ui.dart';
import '../../../chat/presentation/widgets/chat_list.dart';
import '../widgets/desk_page.dart';

/// Conversations with the clients of a desk, answered by everyone who may write for it.
class DeskChatPage extends StatelessWidget {
  const DeskChatPage(this.id, {super.key});

  final String id;

  @override
  Widget build(BuildContext context) => DeskPage(
    id,
    title: context.t('nav.chat'),
    icon: 'message-circle',
    children: (_, desk) => [ChatList(base: '/desk/$id/chat', place: desk.isOrganization ? desk.profileId : null)],
  );
}
