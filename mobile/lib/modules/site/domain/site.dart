import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';

extension type const Site(Json raw) {
  Json get texts => raw.one('texts', (row) => row) ?? const {};
  List<SiteBlock> get blocks => raw.many('blocks', SiteBlock.new);
  List<Faq> get faqs => raw.many('faqs', Faq.new);
  List<PageLink> get pages => raw.many('pages', PageLink.new);
  Json get totals => raw.one('totals', (row) => row) ?? const {};
}

/// A section the team wrote for the first page.
extension type const SiteBlock(Json raw) {
  String get title => raw.text('title');
  String? get body => raw.maybe('body');
  String? get icon => raw.maybe('icon');
  Media? get picture => raw.one('picture', Media.new);
  String? get button => raw.maybe('button');
  String? get link => raw.maybe('link');
}

extension type const Faq(Json raw) {
  String get question => raw.text('question');
  String get answer => raw.text('answer');
}

extension type const PageLink(Json raw) {
  String get slug => raw.text('slug');
  String get title => raw.text('title');
}

extension type const ContentPage(Json raw) implements PageLink {
  String? get summary => raw.maybe('summary');
  String get body => raw.text('body');
  String get updatedAt => raw.text('updated_at');
}
