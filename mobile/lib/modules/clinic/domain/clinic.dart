import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';
import '../../care/domain/care.dart';
import '../../pets/domain/pet.dart';
import '../../ratings/domain/rating.dart';

/// The place that takes bookings: one clinic or one vet.
extension type const Practice(Json raw) implements Named {
  bool get isOrganization => raw.text('type') == 'organization';
  String get profileId => raw.text('profile_id');
  String get link => raw.text('link');
  String get icon => raw.maybe('icon') ?? 'hospital';
  Media? get picture => raw.one('picture', Media.new);
  String? get phone => raw.maybe('phone');
  Address? get address => raw.one('address', Address.new);
  Stars? get rating => raw.one('rating', Stars.new);
  bool get isOpen => raw.flag('is_open');
  bool get confirmsItself => raw.flag('confirms_itself');
  int get daysAhead => raw.whole('days_ahead');
  String? get note => raw.maybe('note');
}

extension type const Offer(Json raw) implements Named {
  String get kind => raw.text('kind');
  String get icon => raw.text('icon');
  int get minutes => raw.whole('minutes');
  double? get price => raw.number('price_syp');
  bool get isActive => raw.flag('is_active');
  String? get deletedAt => raw.maybe('deleted_at');
}

extension type const DoctorChoice(Json raw) {
  String get id => raw.text('id');
  String get slug => raw.text('slug');
  Person get person => raw.need('person', Person.new);
  String? get specialty => raw.maybe('specialty');
}

/// A practice as whoever books sees it.
extension type const OpenPractice(Json raw) implements Practice {
  List<Offer> get offers => raw.many('offers', Offer.new);
  List<DoctorChoice> get doctors => raw.many('doctors', DoctorChoice.new);
}

/// A practice as its team sees it.
extension type const Desk(Json raw) implements Practice {
  Json get hours => raw.need('hours', (row) => row);
  List<String> get daysOff => raw.words('days_off');
  int get slotMinutes => raw.whole('slot_minutes');
  int get capacity => raw.whole('capacity');
  int get noticeHours => raw.whole('notice_hours');

  /// What the reader may do here.
  List<String> get abilities => raw.words('abilities');
  bool may(String ability) => abilities.contains(ability);

  /// A vet's own desk writes as the vet, so there is no permission to ask.
  bool get mayWrite => !isOrganization || may('chat');
  int get waiting => raw.whole('waiting');
  List<DoctorChoice> get doctors => raw.many('doctors', DoctorChoice.new);
}

/// Someone the desk wrote down who has no account.
extension type const Guest(Json raw) {
  String get name => raw.text('name');
  String? get phone => raw.maybe('phone');
  String? get pet => raw.maybe('pet');
}

extension type const Client(Json raw) implements Person {
  String? get phone => raw.maybe('phone');
}

extension type const Booking(Json raw) {
  String get id => raw.text('id');
  String get practiceId => raw.text('practice_id');
  Practice? get practice => raw.one('practice', Practice.new);
  String? get offerId => raw.maybe('offer_id');
  DoctorChoice? get doctor => raw.one('doctor', DoctorChoice.new);
  PetSummary? get pet => raw.one('pet', PetSummary.new);
  Client? get client => raw.one('client', Client.new);
  Guest? get guest => raw.one('guest', Guest.new);
  String get icon => raw.text('icon');
  String get title => raw.text('title');
  double? get price => raw.number('price_syp');
  String get startsAt => raw.text('starts_at');
  String get endsAt => raw.text('ends_at');
  int get daysLeft => raw.whole('days_left');
  String get status => raw.text('status');

  /// Neither done nor called off yet.
  bool get isAhead => status == 'requested' || status == 'confirmed';

  /// What the desk may turn it into next.
  List<String> get next => raw.words('next');
  bool get opensFile => raw.flag('opens_file');
  String? get notes => raw.maybe('notes');
  String? get reply => raw.maybe('reply');
  Bill? get bill => raw.one('bill', Bill.new);
  Rating? get myRating => raw.one('my_rating', Rating.new);

  String? get clientName => client?.name ?? guest?.name;
  String? get clientPhone => client?.phone ?? guest?.phone;
  String? get petName => pet?.name ?? guest?.pet;
  String get visitor => petName ?? clientName ?? '';
}

extension type const BillLine(Json raw) {
  String get title => raw.text('title');
  int get quantity => raw.whole('quantity');
  double get price => raw.number('price') ?? 0;
  double get sum => quantity * price;
}

extension type const Receipt(Json raw) {
  double get amount => raw.number('amount') ?? 0;
  String get method => raw.text('method');
  String get receivedOn => raw.text('received_on');
}

extension type const Bill(Json raw) {
  String get id => raw.text('id');
  String get number => raw.text('number');
  Practice? get practice => raw.one('practice', Practice.new);
  PetSummary? get pet => raw.one('pet', PetSummary.new);
  String get client => raw.text('client_name');
  List<BillLine> get lines => raw.many('lines', BillLine.new);
  double get sum => lines.fold(0, (total, line) => total + line.sum);
  double get discount => raw.number('discount') ?? 0;
  double get total => raw.number('total') ?? 0;
  double get paid => raw.number('paid') ?? 0;
  double get left => total - paid;
  String get state => raw.text('state');
  bool get isVoid => state == 'void';

  /// Money already taken closes the bill to changes.
  bool get isOpenToEdit => !isVoid && paid == 0;
  String get issuedOn => raw.text('issued_on');
  String? get notes => raw.maybe('notes');
  List<Receipt> get receipts => raw.many('receipts', Receipt.new);
}

extension type const DeskDay(Json raw) {
  String? get opens => raw.maybe('opens');
  String? get closes => raw.maybe('closes');
  int get waiting => raw.whole('waiting');
  List<Booking> get bookings => raw.many('bookings', Booking.new);
}

extension type const DeskReport(Json raw) {
  Json _map(String key) => raw.one(key, (row) => row) ?? const {};

  Json get bookings => _map('bookings');
  int get visits => bookings.keys.fold(0, (sum, key) => sum + bookings.whole(key));
  int get clients => raw.whole('clients');
  double get billed => raw.number('billed') ?? 0;
  double get received => raw.number('received') ?? 0;
  double get owed => raw.number('owed') ?? 0;
  Json get byMethod => _map('by_method');
  Json get byDay => _map('by_day');
  List<Json> get top => raw.many('top', (row) => row);
}

/// A pet that visited the practice, with all that was done for it here.
extension type const Patient(Json raw) {
  PetSummary get pet => raw.need('pet', PetSummary.new);
  String get code => raw.text('code');
  Client? get client => raw.one('client', Client.new);
  List<Booking> get bookings => raw.many('bookings', Booking.new);
  List<MedicalRecord> get records => raw.many('records', MedicalRecord.new);
  List<Bill> get bills => raw.many('bills', Bill.new);
}
