import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';

extension type const Sticker(Json raw) implements Named {
  Media? get picture => raw.one('picture', Media.new);
}

extension type const StickerPack(Json raw) implements Named {
  String get icon => raw.text('icon');
  List<Sticker> get stickers => raw.many('stickers', Sticker.new);
}

/// A page of the platform sent as a card inside a message.
extension type const MessageLink(Json raw) {
  String get to => raw.text('to');
  String get title => raw.text('title');
}

extension type const Quote(Json raw) {
  String get name => raw.text('name');
  String? get text => raw.maybe('text');
}

extension type const Message(Json raw) {
  String get id => raw.text('id');

  /// Made by the sender's device, so a message sent twice is kept once.
  String get key => raw.text('key');
  Person get sender => raw.need('sender', Person.new);
  bool get forPlace => raw.flag('for_place');
  String? get body => raw.maybe('body');
  Sticker? get sticker => raw.one('sticker', Sticker.new);
  List<Media> get photos => raw.many('photos', Media.new);
  MessageLink? get link => raw.one('link', MessageLink.new);
  Quote? get answers => raw.one('reply_to', Quote.new);
  bool get removed => raw.flag('removed');
  String get createdAt => raw.text('created_at');

  /// What it says in one line: its text, or the name of what it carries.
  String inOneLine(String Function(String key) t) => removed
      ? t('chat.removed')
      : sticker != null
      ? t('chat.a_sticker')
      : body ?? link?.title ?? t('chat.a_photo');

  /// Nothing of it is left but the place where it stood.
  Message get erased => Message({...raw, 'body': null, 'sticker': null, 'photos': const [], 'link': null, 'reply_to': null, 'removed': true});
}

extension type const Conversation(Json raw) implements Named {
  Media? get picture => raw.one('picture', Media.new);
  String get icon => raw.text('icon');
  String get to => raw.text('to');
  String? get personId => raw.maybe('person_id');

  /// Set when the reader answers in the name of an organization.
  Named? get asPlace => raw.one('as_place', Named.new);
  Message? get last => raw.one('last', Message.new);
  String? get lastAt => raw.maybe('last_at');
  int get unread => raw.whole('unread');
  bool get muted => raw.flag('muted');
  String? get seenAt => raw.maybe('seen_at');
}
