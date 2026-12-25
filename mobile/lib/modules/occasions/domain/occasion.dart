import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';

extension type const OccasionGuest(Json raw) {
  String get id => raw.text('id');
  String get status => raw.text('status');

  /// The guest asked to come. Otherwise the host invited them.
  bool get asked => raw.flag('asked_to_join');
  bool get mine => raw.flag('mine');
  PetSummary get pet => raw.need('pet', PetSummary.new);
}

extension type const Occasion(Json raw) {
  String get id => raw.text('id');
  String get slug => raw.text('slug');
  String get kind => raw.text('kind');
  String get icon => raw.text('icon');
  String get title => raw.text('title');
  String? get about => raw.maybe('about');
  Media? get photo => raw.one('photo', Media.new);
  String get startsAt => raw.text('starts_at');
  Address get address => raw.need('address', Address.new);
  bool get isPublic => raw.flag('is_public');
  bool get isOpen => raw.flag('is_open');
  bool get cancelled => raw.flag('cancelled');
  int? get maxGuests => raw.number('max_guests')?.toInt();
  int get guestsCount => raw.whole('guests_count');
  PetSummary get host => raw.need('host', PetSummary.new);
  bool get hosting => raw.flag('hosting');
  List<OccasionGuest> get guests => raw.many('guests', OccasionGuest.new);
  Media? get picture => photo ?? host.photo;
}
