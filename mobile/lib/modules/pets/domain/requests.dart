import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import 'pet.dart';

extension type const PetRequest(Json raw) {
  String get id => raw.text('id');
  PetSummary get pet => raw.need('pet', PetSummary.new);
  String get status => raw.text('status');
  bool get incoming => raw.flag('incoming');
  bool get isPending => status == 'pending';
  String get createdAt => raw.text('created_at');
}

extension type const Transfer(Json raw) implements PetRequest {
  Person get from => raw.need('from', Person.new);
  Person get to => raw.need('to', Person.new);
  String? get message => raw.maybe('message');
}

extension type const AdoptionRequest(Json raw) implements PetRequest {
  Person get person => raw.need('person', Person.new);
  String? get phone => raw.maybe('phone');
  String get message => raw.text('message');
}

extension type const PedigreeClaim(Json raw) implements PetRequest {
  String get role => raw.text('role');
  int get newborns => raw.whole('newborns');
  PetSummary get parent => raw.need('parent', PetSummary.new);
  Person get person => raw.need('person', Person.new);
}
