import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';

extension type const Sighting(Json raw) {
  String get id => raw.text('id');
  String get source => raw.text('source');
  String? get phone => raw.maybe('phone');
  String? get note => raw.maybe('note');
  GeoPoint get location => raw.need('location', GeoPoint.new);
  String get seenAt => raw.text('seen_at');
  List<Media> get photos => raw.many('photos', Media.new);
}

extension type const LostAlert(Json raw) {
  String get id => raw.text('id');
  PetSummary get pet => raw.need('pet', PetSummary.new);
  String get lastSeenAt => raw.text('last_seen_at');
  String? get notes => raw.maybe('notes');
  String? get reward => raw.maybe('reward');
  String get status => raw.text('status');
  Address get address => raw.need('address', Address.new);
  int get radius => raw.whole('radius_km');
  int get notified => raw.whole('notified_count');
  int get sightingsCount => raw.whole('sightings_count');
  double? get distance => raw.number('distance_km');
  String get createdAt => raw.text('created_at');

  /// Only on the alert's own page.
  PetCard get card => raw.need('card', PetCard.new);

  /// Only for the owner.
  List<Sighting> get sightings => raw.many('sightings', Sighting.new);
}
