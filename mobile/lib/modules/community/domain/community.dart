import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';

extension type const PostPlace(Json raw) implements Named {
  String get slug => raw.text('slug');
  Media? get logo => raw.one('logo', Media.new);
}

extension type const Post(Json raw) {
  String get id => raw.text('id');
  String get body => raw.text('body');
  String get visibility => raw.text('visibility');
  Person get author => raw.need('author', Person.new);
  PostPlace? get organization => raw.one('organization', PostPlace.new);
  PostPlace? get group => raw.one('group', PostPlace.new);
  List<PetSummary> get pets => raw.many('pets', PetSummary.new);
  List<Media> get photos => raw.many('photos', Media.new);
  int get reactions => raw.whole('reactions_count');
  int get comments => raw.whole('comments_count');
  bool get reacted => raw.flag('reacted');
  bool get saved => raw.flag('saved');
  List<String> get tags => raw.words('tags');
  bool get mine => raw.flag('mine');
  String get createdAt => raw.text('created_at');
  String? get deletedAt => raw.maybe('deleted_at');
}

extension type const PostComment(Json raw) {
  String get id => raw.text('id');
  String get body => raw.text('body');
  Person get person => raw.need('person', Person.new);
  List<PostComment> get replies => raw.many('replies', PostComment.new);
  bool get mine => raw.flag('mine');
  String get createdAt => raw.text('created_at');
}

/// A word people put after a hash sign, with how often it was used lately.
extension type const PostTag(Json raw) {
  String get tag => raw.text('tag');
  int get posts => raw.whole('posts');
}

extension type const Group(Json raw) implements Named {
  String get slug => raw.text('slug');
  String? get about => raw.maybe('about');
  Species? get species => raw.one('species', Species.new);
  String? get governorate => raw.maybe('governorate');
  Media? get cover => raw.one('cover', Media.new);
  int get members => raw.whole('members_count');
  bool get joined => raw.flag('joined');
}

extension type const PersonProfile(Json raw) implements Person {
  String? get bio => raw.maybe('bio');
  String? get governorate => raw.maybe('governorate');
  int get followers => raw.whole('followers_count');
  bool get takesMessages => raw.flag('takes_messages');
  String get joinedAt => raw.text('joined_at');
}
