import '../../../core/application/endpoint.dart';
import '../../../core/domain/json.dart';
import '../../family/domain/family.dart';
import '../domain/pet.dart';
import '../domain/requests.dart';

/// Pets, for their owners and for everyone.
abstract final class PetsApi {
  static String at(String id) => 'owner/pets/$id';

  static final all = Endpoint.many('public/pets', PetSummary.new);
  static Endpoint<PetCard> card(String slug) => Endpoint.one('public/pets/${segment(slug)}', PetCard.new);
  static Endpoint<PetCard> scan(String code) => Endpoint.one('public/qr/${segment(code)}', PetCard.new);
  static Endpoint<void> ping(String code) => Endpoint.none('public/qr/${segment(code)}/gps-ping');
  static Endpoint<PetCard> care(String token) => Endpoint.one('public/care/${segment(token)}', PetCard.new);

  static final mine = Endpoint.many('owner/pets', PetSummary.new);
  static final create = Endpoint.one('owner/pets', Pet.new);
  static Endpoint<Pet> one(String id) => Endpoint.one(at(id), Pet.new);
  static Endpoint<Pet> restore(String id) => Endpoint.one('${at(id)}/restore', Pet.new);
  static Endpoint<void> purge(String id) => Endpoint.none('${at(id)}/purge');
  static Endpoint<Pet> status(String id) => Endpoint.one('${at(id)}/status', Pet.new);
  static Endpoint<Json> privacy(String id) => Endpoint.one('${at(id)}/privacy', (row) => row);

  static Endpoint<Transfer> transfer(String id) => Endpoint.one('${at(id)}/transfer', Transfer.new);
  static final transfers = Endpoint.many('owner/transfers', Transfer.new);
  static Endpoint<Json> answerTransfer(String id, String answer) => Endpoint.one('owner/transfers/$id/$answer', (row) => row);

  static Endpoint<AdoptionRequest> adopt(String slug) => Endpoint.one('owner/adopt/${segment(slug)}', AdoptionRequest.new);
  static final adoptions = Endpoint.many('owner/adoption-requests', AdoptionRequest.new);
  static Endpoint<AdoptionRequest> adoption(String id) => Endpoint.one('owner/adoption-requests/$id', AdoptionRequest.new);
  static Endpoint<void> answerAdoption(String id, String answer) => Endpoint.none('owner/adoption-requests/$id/$answer');
}

abstract final class FamilyApi {
  static Endpoint<Pedigree> pedigree(String id) => Endpoint.one('${PetsApi.at(id)}/pedigree', Pedigree.new);
  static Endpoint<void> parents(String id) => Endpoint.none('${PetsApi.at(id)}/parents');
  static Endpoint<void> parent(String id, String role) => Endpoint.none('${PetsApi.at(id)}/parents/$role');
  static Endpoint<WrittenRelative> relatives(String id) => Endpoint.one('${PetsApi.at(id)}/relatives', WrittenRelative.new);
  static Endpoint<WrittenRelative> relative(String id, String relative) => Endpoint.one('${PetsApi.at(id)}/relatives/$relative', WrittenRelative.new);
  static Endpoint<void> litters(String id) => Endpoint.none('${PetsApi.at(id)}/litters');
  static Endpoint<void> children(String id) => Endpoint.none('${PetsApi.at(id)}/children');
  static Endpoint<void> child(String id, String child) => Endpoint.none('${PetsApi.at(id)}/children/$child');
  static final matings = Endpoint.many('owner/matings', Mating.new);
  static Endpoint<Mating> addMating(String id) => Endpoint.one('${PetsApi.at(id)}/matings', Mating.new);
  static Endpoint<Mating> mating(String id) => Endpoint.one('owner/matings/$id', Mating.new);
  static Endpoint<Mating> answerMating(String id) => Endpoint.one('owner/matings/$id/respond', Mating.new);
  static final claims = Endpoint.many('owner/pedigree-verifications', PedigreeClaim.new);
  static Endpoint<void> answerClaim(String id) => Endpoint.none('owner/pedigree-verifications/$id/respond');
}
