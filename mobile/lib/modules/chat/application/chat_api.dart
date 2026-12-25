import '../../../core/application/endpoint.dart';
import '../../../core/domain/shared.dart';
import '../domain/chat.dart';

/// Conversations between people, and between people and organizations.
abstract final class ChatApi {
  static final stickers = Endpoint.many('public/stickers', StickerPack.new);
  static final all = Endpoint.many('chat', Conversation.new);
  static final open = Endpoint.one('chat', Conversation.new);
  static Endpoint<Conversation> one(String id) => Endpoint.one('chat/${segment(id)}', Conversation.new);
  static Endpoint<List<Message>> messages(String id) => Endpoint.many('chat/${segment(id)}/messages', Message.new);
  static Endpoint<Message> send(String id) => Endpoint.one('chat/${segment(id)}/messages', Message.new);
  static Endpoint<void> takeBack(String message) => Endpoint.none('chat/messages/$message');
  static Endpoint<void> read(String id) => Endpoint.none('chat/${segment(id)}/read');
  static Endpoint<void> typing(String id) => Endpoint.none('chat/${segment(id)}/typing');
  static final blocks = Endpoint.many('me/blocks', Person.new);
  static final block = Endpoint.none('me/blocks');
  static Endpoint<void> unblock(String person) => Endpoint.none('me/blocks/$person');
}
