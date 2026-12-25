import '../../../core/application/endpoint.dart';
import '../domain/directory.dart';

abstract final class DirectoryApi {
  static final organizations = Endpoint.many('public/organizations', Organization.new);
  static Endpoint<Organization> organization(String slug) => Endpoint.one('public/organizations/${segment(slug)}', Organization.new);
  static final vets = Endpoint.many('public/vets', Vet.new);
  static Endpoint<Vet> vet(String slug) => Endpoint.one('public/vets/${segment(slug)}', Vet.new);
  static final search = Endpoint.many('public/search', SearchHit.new);
}

/// What managers do with their organizations.
abstract final class OrgApi {
  static final mine = Endpoint.many('org', Membership.new);
  static final create = Endpoint.one('org', Organization.new);
  static Endpoint<Organization> one(String id) => Endpoint.one('org/$id', Organization.new);
  static Endpoint<Branch> branches(String id) => Endpoint.one('org/$id/branches', Branch.new);
  static Endpoint<Branch> branch(String id, String branch) => Endpoint.one('org/$id/branches/$branch', Branch.new);
  static Endpoint<List<Member>> members(String id) => Endpoint.many('org/$id/members', Member.new);
  static Endpoint<Member> invite(String id) => Endpoint.one('org/$id/members', Member.new);
  static Endpoint<Member> change(String id, String member) => Endpoint.one('org/$id/members/$member', Member.new);
  static Endpoint<void> member(String id) => Endpoint.none('org/members/$id');
  static Endpoint<void> accept(String id) => Endpoint.none('org/members/$id/accept');
}
