import '../../../../core/presentation/ui.dart';
import '../widgets/chat_list.dart';

/// The conversations of the reader.
class ChatsPage extends StatelessWidget {
  const ChatsPage({super.key});

  @override
  Widget build(BuildContext context) => UiPage(
    children: [
      UiHead(
        context.t('chat.title'),
        icon: 'messages-square',
        actions: [UiButton(context.t('chat.new'), icon: 'user-plus', tone: ButtonTone.soft, to: '/app/people')],
      ),
      const ChatList(),
    ],
  );
}
