import '../../../core/domain/json.dart';
import '../../../core/domain/shared.dart';

extension type const Price(Json raw) {
  double get listUsd => raw.number('list_usd') ?? 0;
  double get usd => raw.number('usd') ?? 0;

  /// Null until an administrator writes the exchange rate.
  double? get listSyp => raw.number('list_syp');
  double? get syp => raw.number('syp');
  int get saving => raw.whole('saving');
  String? get offerEndsOn => raw.maybe('offer_ends_on');
}

extension type const Plan(Json raw) implements Named {
  String? get summary => raw.maybe('summary');
  List<String> get features => raw.words('features');

  /// Null means as many pets as the person has.
  int? get petLimit => raw.number('pet_limit')?.toInt();
  int get months => raw.whole('months');
  bool get isFree => raw.flag('is_free');
  bool get isFeatured => raw.flag('is_featured');
  Price get price => raw.need('price', Price.new);
}

extension type const Subscription(Json raw) implements Named {
  String get planId => raw.text('plan_id');
  int? get petLimit => raw.number('pet_limit')?.toInt();
  bool get isFree => raw.flag('is_free');
  String? get startsOn => raw.maybe('starts_on');
  String? get endsOn => raw.maybe('ends_on');
}

extension type const Buyer(Json raw) {
  String get name => raw.text('name');
  String? get email => raw.maybe('email');
  String? get phone => raw.maybe('phone');
}

extension type const Payment(Json raw) {
  String get id => raw.text('id');
  int get number => raw.whole('number');
  bool get isPrint => raw.text('kind') == 'print_order';
  String get title => raw.text('title');
  double get listUsd => raw.number('list_usd') ?? 0;
  double get usd => raw.number('amount_usd') ?? 0;
  double? get syp => raw.number('amount_syp');
  double? get rate => raw.number('rate');
  String get method => raw.text('method');
  String? get reference => raw.maybe('reference');
  String get status => raw.text('status');
  bool get isPending => status == 'pending';
  String? get note => raw.maybe('note');
  String get createdAt => raw.text('created_at');
  String? get decidedAt => raw.maybe('decided_at');
  Media? get receipt => raw.one('receipt', Media.new);
  Buyer? get buyer => raw.one('buyer', Buyer.new);
}

extension type const MySubscription(Json raw) {
  Subscription? get current => raw.one('current', Subscription.new);
  Payment? get waiting => raw.one('waiting', Payment.new);
  int get pets => raw.whole('pets_count');
  String? get paidUntil => raw.maybe('paid_until');
}

extension type const ExchangeRate(Json raw) {
  String get id => raw.text('id');
  double get rate => raw.number('rate') ?? 0;
  int get roundTo => raw.whole('round_to');
  String? get author => raw.maybe('author');
  String get createdAt => raw.text('created_at');
}
