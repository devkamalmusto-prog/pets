import '../../../../core/presentation/ui.dart';
import '../../domain/requests.dart';

/// Where a request about a pet stands.
class RequestTag extends StatelessWidget {
  const RequestTag(this.status, {super.key});

  final String status;

  @override
  Widget build(BuildContext context) => UiTag.look(context.t('requests.status.$status'), Looks.request[status]!);
}

/// One request about a pet, whatever it asks for.
class RequestLine extends StatelessWidget {
  const RequestLine(this.request, {super.key, required this.title, this.sub, this.to, this.warm, this.actions = const []});

  final PetRequest request;
  final String title;
  final String? sub;
  final String? to;
  final Endpoint<Object?>? warm;

  /// Only while it waits for an answer.
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) => UiRow(
    lead: UiAvatar(media: request.pet.photo, icon: request.pet.species.icon, size: 56),
    title: title,
    sub: sub,
    when: context.show.ago(request.createdAt),
    to: to,
    warm: warm,
    state: UiWrap([
      RequestTag(request.status),
      UiTag(context.t(request.incoming ? 'requests.incoming' : 'requests.outgoing'), icon: request.incoming ? 'inbox' : 'send'),
    ]),
    actions: request.isPending ? actions : const [],
  );
}

/// Yes and no to a request, small in a list and large on its own page.
List<Widget> answerButtons(BuildContext context, void Function({required bool yes}) answer, {ButtonSize size = ButtonSize.sm}) => [
  UiButton(context.t('requests.accept'), icon: 'check', tone: ButtonTone.mint, size: size, onTap: () => answer(yes: true)),
  UiButton(context.t('requests.decline'), icon: 'x', tone: ButtonTone.line, size: size, onTap: () => answer(yes: false)),
];
