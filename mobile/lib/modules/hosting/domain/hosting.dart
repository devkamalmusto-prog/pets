import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';
import '../../ratings/domain/rating.dart';

/// Someone who takes pets in at home for some days.
extension type const Host(Json raw) {
  String get id => raw.text('id');
  Person get person => raw.need('person', Person.new);
  bool get isOpen => raw.flag('is_open');
  String? get about => raw.maybe('about');

  /// The kinds they take, by id. An empty list takes any.
  List<String> get species => raw.words('species');
  List<String> get comforts => raw.words('comforts');
  int get mostPets => raw.whole('max_pets');

  /// Null when they ask for nothing.
  double? get price => raw.number('price_per_day');
  Address get address => raw.need('address', Address.new);
  List<Media> get photos => raw.many('photos', Media.new);
  Stars? get rating => raw.one('rating', Stars.new);
  bool get takesMessages => raw.flag('takes_messages');
  double? get distance => raw.number('distance_km');
}

/// The phone shows only once both sides agreed.
extension type const Reachable(Json raw) implements Person {
  String? get phone => raw.maybe('phone');
}

/// Days a pet spends at someone's home, from the first request to its return.
extension type const Stay(Json raw) {
  String get id => raw.text('id');
  PetSummary get pet => raw.need('pet', PetSummary.new);
  Reachable get owner => raw.need('owner', Reachable.new);
  Reachable? get host => raw.one('host', Reachable.new);

  /// Who the reader is in it. Neither, for an open call.
  bool get isOwner => raw.text('side') == 'owner';
  bool get isHost => raw.text('side') == 'host';
  bool get isStranger => !isOwner && !isHost;
  Reachable? get other => isHost ? owner : host;

  String get status => raw.text('status');
  bool get myTurn => raw.flag('my_turn');
  bool get canCancel => !isStranger && !myTurn && const {'open', 'asked', 'offered', 'accepted'}.contains(status);
  String get startsOn => raw.text('starts_on');
  String get endsOn => raw.text('ends_on');
  int get days => raw.whole('days');
  String? get message => raw.maybe('message');
  double? get price => raw.number('price_per_day');
  double? get total => raw.number('total');
  String get area => raw.text('area');
  String? get conversationId => raw.maybe('conversation_id');

  /// The care page of the pet, for the days it is there.
  String? get guide => switch (raw.maybe('guide')) {
    final String url => Uri.parse(url).path,
    _ => null,
  };

  /// How many people offered to take it in.
  int get offers => raw.whole('offers');
  List<Stay> get answers => raw.many('answers', Stay.new);
  Rating? get rating => raw.one('rating', Rating.new);
}
