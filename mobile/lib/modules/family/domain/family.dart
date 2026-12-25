import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../pets/domain/pet.dart';

extension type const FamilyNode(Json raw) implements Named {
  /// Written by the owner, without a card of its own.
  bool get written => raw.flag('written');
  bool get mine => raw.flag('mine');
  String? get breed => raw.maybe('breed');
  String? get gender => raw.maybe('gender');
  int? get birthYear => raw.number('birth_year')?.toInt();
  Media? get photo => raw.one('photo', Media.new);
  String? get slug => raw.maybe('slug');
  String? get note => raw.maybe('note');
}

extension type const FamilyChart(Json raw) {
  /// "s" is the father, "d" the mother, "sd" the father's mother, and so on.
  Map<String, FamilyNode> get ancestors => {
    for (final MapEntry(:key, :value) in (raw.one('ancestors', (row) => row) ?? const {}).entries)
      if (value is Json) key: FamilyNode(value),
  };
  List<FamilyNode> get siblings => raw.many('siblings', FamilyNode.new);
  List<FamilyNode> get offspring => raw.many('offspring', FamilyNode.new);
  List<FamilyNode> get mates => raw.many('mates', FamilyNode.new);
  bool get isEmpty => ancestors.isEmpty && siblings.isEmpty && offspring.isEmpty && mates.isEmpty;
}

extension type const Litter(Json raw) {
  String get id => raw.text('id');
  String get bornOn => raw.text('born_on');
  int get count => raw.whole('count');
  bool get confirmed => raw.flag('confirmed');
  String? get mate => raw.maybe('mate');
  List<String> get names => raw.words('names');
}

/// Two pets that met or will meet. It stands in the tree of both once both keepers agree.
extension type const Mating(Json raw) {
  String get id => raw.text('id');
  PetSummary get male => raw.need('male', PetSummary.new);
  PetSummary get female => raw.need('female', PetSummary.new);
  Person get maleOwner => raw.need('male_owner', Person.new);
  Person get femaleOwner => raw.need('female_owner', Person.new);

  /// Who wrote it down.
  Person get person => raw.need('person', Person.new);
  String get status => raw.text('status');
  bool get isAgreed => status == 'accepted';
  bool get incoming => raw.flag('incoming');
  String? get metOn => raw.maybe('met_on');
  bool get planned => raw.flag('planned');
  String? get expectedOn => raw.maybe('expected_on');
  String? get note => raw.maybe('note');
  int get litters => raw.whole('litters');
}

extension type const Pedigree(Json raw) implements FamilyChart {
  List<String> get pending => raw.words('pending');
  List<Mating> get matings => raw.many('matings', Mating.new);
  List<Litter> get litters => raw.many('litters', Litter.new);
}

extension type const WrittenRelative(Json raw) implements Named {
  String get kind => raw.text('kind');
  String? get place => raw.maybe('place');
  String? get gender => raw.maybe('gender');
  Named? get breed => raw.one('breed', Named.new);
  Media? get photo => raw.one('photo', Media.new);
  int? get birthYear => raw.number('birth_year')?.toInt();
  String? get note => raw.maybe('note');
}
