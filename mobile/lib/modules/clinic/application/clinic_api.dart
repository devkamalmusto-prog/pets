import '../../../core/application/endpoint.dart';
import '../../../core/domain/json.dart';
import '../../pets/domain/pet.dart';
import '../../ratings/domain/rating.dart';
import '../domain/clinic.dart';

/// Booking a visit and following it, as the pet's keeper does.
abstract final class BookingApi {
  /// [type] is vets or organizations.
  static Endpoint<OpenPractice?> place(String type, String slug) => Endpoint.maybe('public/practices/${segment(type)}/${segment(slug)}', OpenPractice.new);

  /// Days with their free times.
  static Endpoint<Json> times(String practice) => Endpoint.one('public/practices/$practice/times', (row) => row);
  static final all = Endpoint.many('owner/bookings', Booking.new);
  static final book = Endpoint.one('owner/bookings', Booking.new);
  static Endpoint<Booking> one(String id) => Endpoint.one('owner/bookings/$id', Booking.new);
  static Endpoint<Booking> cancel(String id) => Endpoint.one('owner/bookings/$id/cancel', Booking.new);
  static Endpoint<Rating> rate(String id) => Endpoint.one('owner/bookings/$id/rating', Rating.new);
  static final bills = Endpoint.many('owner/bills', Bill.new);
  static Endpoint<Bill> bill(String id) => Endpoint.one('owner/bills/$id', Bill.new);
}

/// Running a practice from its desk.
class DeskApi {
  const DeskApi(this.id);

  final String id;

  static final mine = Endpoint.many('desk', Desk.new);

  Endpoint<Desk> get one => Endpoint.one('desk/$id', Desk.new);
  Endpoint<DeskDay> get day => Endpoint.one('desk/$id/day', DeskDay.new);
  Endpoint<DeskReport> get report => Endpoint.one('desk/$id/report', DeskReport.new);
  Endpoint<List<PetSummary>> get patients => Endpoint.many('desk/$id/patients', PetSummary.new);
  Endpoint<Patient> patient(String pet) => Endpoint.one('desk/$id/patients/$pet', Patient.new);

  Endpoint<List<Booking>> get bookings => Endpoint.many('desk/$id/bookings', Booking.new);
  Endpoint<Booking> get write => Endpoint.one('desk/$id/bookings', Booking.new);
  Endpoint<Booking> booking(String booking) => Endpoint.one('desk/$id/bookings/$booking', Booking.new);
  Endpoint<Booking> step(String booking) => Endpoint.one('desk/$id/bookings/$booking/step', Booking.new);

  /// Opens the medical file the client shared with the visit.
  Endpoint<Json> file(String booking) => Endpoint.one('desk/$id/bookings/$booking/file', (row) => row);

  Endpoint<List<Offer>> get offers => Endpoint.many('desk/$id/offers', Offer.new);
  Endpoint<Offer> get addOffer => Endpoint.one('desk/$id/offers', Offer.new);
  Endpoint<Offer> offer(String offer) => Endpoint.one('desk/$id/offers/$offer', Offer.new);
  Endpoint<Offer> restoreOffer(String offer) => Endpoint.one('desk/$id/offers/$offer/restore', Offer.new);

  Endpoint<List<Bill>> get bills => Endpoint.many('desk/$id/bills', Bill.new);
  Endpoint<Bill> get addBill => Endpoint.one('desk/$id/bills', Bill.new);
  Endpoint<Bill> bill(String bill) => Endpoint.one('desk/$id/bills/$bill', Bill.new);
  Endpoint<Bill> take(String bill) => Endpoint.one('desk/$id/bills/$bill/receipts', Bill.new);
  Endpoint<Bill> cancel(String bill) => Endpoint.one('desk/$id/bills/$bill/void', Bill.new);
}
