import '../../../core/application/endpoint.dart';
import '../../../core/domain/json.dart';
import '../domain/community.dart';

abstract final class CommunityApi {
  static final feed = Endpoint.many('public/feed', Post.new);
  static final tags = Endpoint.many('public/post-tags', PostTag.new);
  static Endpoint<Post> post(String id) => Endpoint.one('public/posts/${segment(id)}', Post.new);
  static Endpoint<List<PostComment>> comments(String id) => Endpoint.many('public/posts/${segment(id)}/comments', PostComment.new);
  static final groups = Endpoint.many('public/groups', Group.new);
  static Endpoint<Group> group(String slug) => Endpoint.one('public/groups/${segment(slug)}', Group.new);
  static Endpoint<PersonProfile> person(String slug) => Endpoint.one('public/people/${segment(slug)}', PersonProfile.new);

  static final write = Endpoint.one('community/posts', Post.new);
  static final mine = Endpoint.many('community/posts/mine', Post.new);
  static Endpoint<Post> edit(String id) => Endpoint.one('community/posts/$id', Post.new);
  static Endpoint<Post> restore(String id) => Endpoint.one('community/posts/$id/restore', Post.new);
  static Endpoint<void> purge(String id) => Endpoint.none('community/posts/$id/purge');
  static Endpoint<Json> react(String id) => Endpoint.one('community/posts/$id/react', (row) => row);
  static Endpoint<Json> save(String id) => Endpoint.one('community/posts/$id/save', (row) => row);
  static Endpoint<void> hide(String id) => Endpoint.none('community/posts/$id/hide');
  static final seen = Endpoint.none('community/seen');
  static final people = Endpoint.many('community/people', PersonProfile.new);
  static Endpoint<PostComment> say(String post) => Endpoint.one('community/posts/$post/comments', PostComment.new);
  static Endpoint<void> comment(String id) => Endpoint.none('community/comments/$id');
  static final addGroup = Endpoint.one('community/groups', Group.new);
  static Endpoint<Json> join(String id) => Endpoint.one('community/groups/$id/join', (row) => row);
  static final report = Endpoint.none('community/reports');
}
