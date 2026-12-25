import '../core/domain/shared.dart';
import '../modules/account/presentation/pages/contact_page.dart';
import '../modules/account/presentation/pages/forgot_page.dart';
import '../modules/account/presentation/pages/login_page.dart';
import '../modules/account/presentation/pages/notices_page.dart';
import '../modules/account/presentation/pages/profile_page.dart';
import '../modules/account/presentation/pages/register_page.dart';
import '../modules/account/presentation/pages/verify_page.dart';
import '../modules/admin/presentation/pages/control_pages.dart';
import '../modules/admin/presentation/pages/lists_pages.dart';
import '../modules/admin/presentation/pages/messaging_pages.dart';
import '../modules/admin/presentation/pages/moderation_page.dart';
import '../modules/admin/presentation/pages/orders_pages.dart';
import '../modules/admin/presentation/pages/overview_page.dart';
import '../modules/admin/presentation/pages/payments_pages.dart';
import '../modules/admin/presentation/pages/releases_pages.dart';
import '../modules/admin/presentation/pages/reviews_pages.dart';
import '../modules/admin/presentation/pages/users_pages.dart';
import '../modules/admin/presentation/pages/words_pages.dart';
import '../modules/billing/presentation/pages/billing_pages.dart';
import '../modules/care/presentation/pages/agenda_page.dart';
import '../modules/care/presentation/pages/care_forms.dart';
import '../modules/care/presentation/pages/pin_page.dart';
import '../modules/care/presentation/pages/record_pages.dart';
import '../modules/care/presentation/pages/rx_page.dart';
import '../modules/care/presentation/pages/vet_pages.dart';
import '../modules/chat/presentation/pages/chats_page.dart';
import '../modules/chat/presentation/pages/room_page.dart';
import '../modules/clinic/presentation/pages/book_page.dart';
import '../modules/clinic/presentation/pages/bookings_pages.dart';
import '../modules/clinic/presentation/pages/desk_bills_pages.dart';
import '../modules/clinic/presentation/pages/desk_bookings_pages.dart';
import '../modules/clinic/presentation/pages/desk_chat_page.dart';
import '../modules/clinic/presentation/pages/desk_day_page.dart';
import '../modules/clinic/presentation/pages/desk_patients_pages.dart';
import '../modules/clinic/presentation/pages/desk_report_page.dart';
import '../modules/clinic/presentation/pages/desk_services_pages.dart';
import '../modules/clinic/presentation/pages/desk_settings_page.dart';
import '../modules/clinic/presentation/pages/desks_page.dart';
import '../modules/community/presentation/pages/feed_page.dart';
import '../modules/community/presentation/pages/group_pages.dart';
import '../modules/community/presentation/pages/people_page.dart';
import '../modules/community/presentation/pages/person_page.dart';
import '../modules/community/presentation/pages/post_page.dart';
import '../modules/community/presentation/pages/write_pages.dart';
import '../modules/directory/presentation/pages/directory_page.dart';
import '../modules/directory/presentation/pages/org_pages.dart';
import '../modules/directory/presentation/pages/profile_pages.dart';
import '../modules/directory/presentation/pages/search_page.dart';
import '../modules/family/presentation/pages/family_forms.dart';
import '../modules/family/presentation/pages/mating_page.dart';
import '../modules/hosting/presentation/pages/hosts_pages.dart';
import '../modules/hosting/presentation/pages/stays_pages.dart';
import '../modules/lost/presentation/pages/alert_page.dart';
import '../modules/lost/presentation/pages/lost_page.dart';
import '../modules/lost/presentation/pages/report_page.dart';
import '../modules/occasions/presentation/pages/my_occasions_pages.dart';
import '../modules/occasions/presentation/pages/public_pages.dart';
import '../modules/pets/presentation/pages/adopt_page.dart';
import '../modules/pets/presentation/pages/card_page.dart';
import '../modules/pets/presentation/pages/care_page.dart';
import '../modules/pets/presentation/pages/my_pets_pages.dart';
import '../modules/pets/presentation/pages/pet_form_pages.dart';
import '../modules/pets/presentation/pages/requests_pages.dart';
import '../modules/pets/presentation/pages/scan_page.dart';
import '../modules/pets/presentation/pages/scan_place_page.dart';
import '../modules/pets/presentation/pages/transfer_page.dart';
import '../modules/site/presentation/pages/content_page.dart';
import '../modules/site/presentation/pages/home_page.dart';
import '../modules/site/presentation/pages/pricing_page.dart';
import '../modules/tags/presentation/pages/designs_page.dart';
import '../modules/tags/presentation/pages/order_pages.dart';
import '../modules/tags/presentation/pages/print_page.dart';
import '../modules/tags/presentation/pages/studio_page.dart';
import 'missing_page.dart';
import 'visit.dart';

/// Every page of the app.
final stops = <Stop>[..._open, ..._account, ..._owner, ..._chat, ..._desk, ..._vet, ..._admin, Stop(missingPath, (_) => const MissingPage())];

/// What a visitor sees without an account.
final _open = <Stop>[
  Stop('/', (_) => const HomePage()),
  Stop('/search', (at) => SearchPage(start: at.ask)),
  Stop('/pricing', (_) => const PricingPage()),
  Stop('/pages/:slug', (at) => ContentPageView(at['slug'])),
  Stop('/directory', (at) => DirectoryPage(start: at.ask)),
  Stop('/directory/:slug', (at) => OrganizationPage(at['slug'], tab: at.ask('tab'))),
  Stop('/vets', (at) => VetsPage(start: at.ask)),
  Stop('/vets/:slug', (at) => VetPage(at['slug'], tab: at.ask('tab'))),
  Stop('/hosts', (at) => HostsPage(start: at.ask)),
  Stop('/hosts/:slug', (at) => HostPage(at['slug'], tab: at.ask('tab'))),
  Stop('/adopt', (at) => AdoptPage(start: at.ask)),
  Stop('/pets/:slug', (at) => CardPage(at['slug'], tab: at.ask('tab'))),
  Stop('/q/:code', (at) => ScanPage(at['code'])),
  Stop('/q/:code/place', (at) => ScanPlacePage(at['code'])),
  Stop('/care/:token', (at) => CarePage(at['token'])),
  Stop('/rx/:code', (at) => RxPage(at['code'])),
  Stop('/lost', (at) => LostPage(start: at.ask)),
  Stop('/lost/:id', (at) => AlertPage(at['id'])),
  Stop('/lost/:id/seen', (at) => SightingPage(at['id'])),
  Stop('/occasions', (at) => OccasionsPage(start: at.ask)),
  Stop('/occasions/:slug', (at) => OccasionPage(at['slug'])),
  Stop('/community', (at) => FeedPage(start: at.ask)),
  Stop('/community/groups', (at) => GroupsPage(start: at.ask)),
  Stop('/community/groups/:slug', (at) => GroupPage(at['slug'])),
  Stop('/community/:id', (at) => PostPage(at['id'])),
  Stop('/people/:slug', (at) => PersonPage(at['slug'], tab: at.ask('tab'))),
];

final _account = <Stop>[
  Stop('/login', (at) => LoginPage(next: at.ask('next'))),
  Stop('/register', (at) => RegisterPage(next: at.ask('next'))),
  Stop('/forgot', (_) => const ForgotPage()),
  Stop('/verify', (at) => VerifyPage(next: at.ask('next')), signedIn: true),
];

final _chat = guarded([Stop('/chat', (_) => const ChatsPage()), Stop('/chat/:id', (at) => RoomPage(at['id']))], permission: Permission.write);

/// Reception of a clinic or a vet. What each member may open is decided by the desk itself.
final _desk = guarded([
  Stop('/desk', (_) => const DesksPage()),
  Stop('/desk/:desk', (at) => DeskDayPage(at['desk'])),
  Stop('/desk/:desk/bookings', (at) => DeskBookingsPage(at['desk'], status: at.ask('status'))),
  Stop('/desk/:desk/bookings/new', (at) => DeskWritePage(at['desk'], code: at.ask('code'), date: at.ask('date'))),
  Stop('/desk/:desk/bookings/:booking', (at) => DeskBookingPage(at['desk'], at['booking'])),
  Stop('/desk/:desk/bookings/:booking/move', (at) => DeskMovePage(at['desk'], at['booking'])),
  Stop('/desk/:desk/patients', (at) => DeskPatientsPage(at['desk'])),
  Stop('/desk/:desk/patients/:pet', (at) => DeskPatientPage(at['desk'], at['pet'], tab: at.ask('tab'))),
  Stop('/desk/:desk/bills', (at) => DeskBillsPage(at['desk'], status: at.ask('status'))),
  Stop('/desk/:desk/bills/new', (at) => DeskBillFormPage(at['desk'], booking: at.ask('booking'))),
  Stop('/desk/:desk/bills/:bill', (at) => DeskBillPage(at['desk'], at['bill'])),
  Stop('/desk/:desk/bills/:bill/edit', (at) => DeskBillFormPage(at['desk'], bill: at['bill'])),
  Stop('/desk/:desk/chat', (at) => DeskChatPage(at['desk'])),
  Stop('/desk/:desk/chat/:id', (at) => RoomPage(at['id'], base: '/desk/${at['desk']}/chat')),
  Stop('/desk/:desk/services', (at) => DeskServicesPage(at['desk'])),
  Stop('/desk/:desk/services/new', (at) => DeskServicePage(at['desk'])),
  Stop('/desk/:desk/services/:offer', (at) => DeskServicePage(at['desk'], offer: at['offer'])),
  Stop('/desk/:desk/report', (at) => DeskReportPage(at['desk'])),
  Stop('/desk/:desk/settings', (at) => DeskSettingsPage(at['desk'])),
]);

/// The person's own area: their pets, and everything around them.
final _owner = guarded([
  Stop('/app', (at) => OwnerHomePage(pet: at.ask('pet'))),
  Stop('/app/agenda', (at) => AgendaPage(tab: at.ask('tab'))),
  Stop('/app/notifications', (_) => const NoticesPage()),
  Stop('/app/book/:type/:slug', (at) => BookPage(at['type'], at['slug'], pet: at.ask('pet'))),
  Stop('/app/bookings', (at) => BookingsPage(tab: at.ask('tab'))),
  Stop('/app/bookings/:id', (at) => BookingPage(at['id'])),
  Stop('/app/bookings/move/:id', (at) => MoveBookingPage(at['id'])),
  Stop('/app/bills/:id', (at) => BillPage(at['id'])),
  Stop('/app/stays', (at) => StaysPage(tab: at.ask('tab'))),
  Stop('/app/stays/new', (at) => NewStayPage(host: at.ask('host'), pet: at.ask('pet'))),
  Stop('/app/stays/home', (_) => const MyHomePage()),
  Stop('/app/stays/:id', (at) => StayDetailsPage(at['id'])),
  Stop('/app/profile', (at) => ProfilePage(tab: at.ask('tab'))),
  Stop('/app/profile/contact', (at) => ContactPage(phone: at.ask('kind') == 'phone')),
  Stop('/app/posts/new', (at) => NewPostPage(group: at.ask('group'), organization: at.ask('organization'))),
  Stop('/app/posts/:id', (at) => EditPostPage(at['id'])),
  Stop('/app/groups/new', (_) => const NewGroupPage()),
  Stop('/app/report/:type/:id', (at) => ReportContentPage(at['type'], at['id'], post: at.ask('post'))),
  Stop('/app/work', (_) => const WorkPage()),
  Stop('/org/new', (_) => const NewOrgPage()),
  Stop('/org/:id', (at) => OrgPage(at['id'], tab: at.ask('tab'))),
  Stop('/org/:id/branches/new', (at) => BranchPage(at['id'], null)),
  Stop('/org/:id/branches/:branch', (at) => BranchPage(at['id'], at['branch'])),
  Stop('/org/:id/team/invite', (at) => InviteMemberPage(at['id'])),
  Stop('/org/:id/team/:member', (at) => MemberPage(at['id'], at['member'])),
  Stop('/app/people', (at) => PeoplePage(tab: at.ask('list'))),
  Stop('/app/requests', (at) => RequestsPage(tab: at.ask('tab'))),
  Stop('/app/requests/:id', (at) => AdoptionPage(at['id'])),
  Stop('/app/adopt/:slug', (at) => AskAdoptionPage(at['slug'])),
  Stop('/app/billing', (at) => BillingPage(tab: at.ask('tab'))),
  Stop('/app/billing/:plan', (at) => PayPage(at['plan'])),
  Stop('/app/orders', (_) => const OrdersPage()),
  Stop('/app/occasions', (_) => const MyOccasionsPage()),
  Stop('/app/occasions/new', (_) => const NewOccasionPage()),
  Stop('/app/occasions/:id', (at) => MyOccasionPage(at['id'])),
  Stop('/app/occasions/:id/edit', (at) => EditOccasionPage(at['id'])),
  Stop('/app/occasions/:id/invite', (at) => InvitePage(at['id'])),
  Stop('/app/occasions/:id/join', (at) => JoinPage(at['id'])),
  Stop('/app/pets', (at) => MyPetsPage(start: at.ask)),
  Stop('/app/pets/new', (at) => NewPetPage(organizationId: at.ask('organization'))),
  Stop('/app/pets/:id', (at) => PetPage(at['id'], tab: at.ask('tab'))),
  Stop('/app/pets/:id/edit', (at) => EditPetPage(at['id'])),
  Stop('/app/pets/:id/lost', (at) => ReportPage(at['id'])),
  Stop('/app/pets/:id/pin', (at) => PinPage(at['id'])),
  Stop('/app/pets/:id/transfer', (at) => TransferPage(at['id'])),
  Stop('/app/pets/:id/print', (at) => PrintPage(at['id'], design: at.ask('design'), tab: at.ask('tab'))),
  Stop('/app/pets/:id/care/new', (at) => StayPage(at['id'])),
  Stop('/app/pets/:id/doctors/:doctor', (at) => DoctorPage(at['id'], at['doctor'])),
  Stop('/app/pets/:id/medicines/:medicine', (at) => MedicinePage(at['id'], at['medicine'])),
  Stop('/app/pets/:id/visits/:visit', (at) => VisitPage(at['id'], at['visit'])),
  Stop('/app/pets/:id/records/new', (at) => NewRecordPage(at['id'], ask: at.ask)),
  Stop('/app/pets/:id/records/:record', (at) => RecordPage(at['id'], at['record'])),
  Stop('/app/pets/:id/records/:record/edit', (at) => EditRecordPage(at['id'], at['record'])),
  Stop('/app/pets/:id/family/litter', (at) => LitterPage(at['id'], mating: at.ask('mating'))),
  Stop('/app/pets/:id/family/child', (at) => ChildPage(at['id'])),
  Stop('/app/pets/:id/family/mating', (at) => MatingPage(at['id'], mating: at.ask('id'))),
  Stop('/app/pets/:id/family/parent', (at) => ParentPage(at['id'], mother: at.ask('role') == 'dam')),
  Stop('/app/pets/:id/family/relatives/:relative', (at) => RelativePage(at['id'], at['relative'], place: at.ask('place'), kind: at.ask('kind'))),
  Stop('/app/pets/:id/qr', (at) => DesignsPage(at['id'])),
  Stop('/app/pets/:id/qr/order', (at) => OrderPage(at['id'])),
  Stop('/app/pets/:id/qr/:design', (at) => StudioPage(at['id'], at['design'])),
]);

/// What a verified vet does with a pet whose owner opened its file.
final _vet = guarded([
  Stop('/vet', (at) => VetHomePage(tab: at.ask('tab'))),
  Stop('/vet/open', (at) => VetOpenPage(code: at.ask('code'))),
  Stop('/vet/pets/:id', (at) => VetPetPage(at['id'], tab: at.ask('tab'))),
  Stop('/vet/pets/:id/age', (at) => VetAgePage(at['id'])),
  Stop('/vet/pets/:id/records/new', (at) => VetNewRecordPage(at['id'], visit: at.ask('visit'), amends: at.ask('amends'))),
  Stop('/vet/pets/:id/records/:record', (at) => VetRecordPage(at['id'], at['record'])),
  Stop('/vet/pets/:id/medicines/:medicine', (at) => VetMedicinePage(at['id'], at['medicine'])),
  Stop('/vet/pets/:id/visits/:visit', (at) => VetVisitPage(at['id'], at['visit'])),
], permission: Permission.sign);

final _admin = [
  ...guarded([
    Stop('/admin', (at) => OverviewPage(tab: at.ask('tab'))),
    Stop('/admin/moderation', (at) => ModerationPage(tab: at.ask('tab'))),
    Stop('/admin/lists', (at) => ListsPage(list: at.ask('list'))),
    Stop('/admin/lists/:list/new', (at) => ListRowPage(at['list'])),
    Stop('/admin/lists/:list/:row', (at) => ListRowPage(at['list'], row: at['row'])),
  ], permission: Permission.admin),
  ...guarded([
    Stop('/admin/reviews', (at) => ReviewsPage(tab: at.ask('tab'))),
    Stop('/admin/reviews/:kind/:id', (at) => ReviewPage(at['kind'], at['id'])),
  ], permission: Permission.directory),
  ...guarded([
    Stop('/admin/payments', (at) => PaymentsPage(tab: at.ask('tab'))),
    Stop('/admin/payments/:id', (at) => PaymentPage(at['id'])),
    Stop('/admin/orders', (_) => const PrintOrdersPage()),
    Stop('/admin/orders/:id', (at) => PrintOrderPage(at['id'])),
  ], permission: Permission.billing),
  ...guarded([Stop('/admin/users', (at) => UsersPage(tab: at.ask('tab'))), Stop('/admin/users/:id', (at) => UserPage(at['id']))], permission: Permission.users),
  ...guarded([Stop('/admin/messaging', (at) => MessagingPage(tab: at.ask('tab'))), Stop('/admin/messaging/new', (_) => const BroadcastPage())], permission: Permission.messaging),
  ...guarded([
    Stop('/admin/control', (at) => ControlPage(part: at.ask('part'))),
    Stop('/admin/control/caches', (_) => const CachesPage()),
    Stop('/admin/control/words', (_) => const WordsPage()),
    Stop('/admin/control/words/edit', (at) => WordPage(at.ask('scope') ?? 'ui', at.ask('key') ?? '')),
    Stop('/admin/control/releases', (at) => ReleasesPage(tab: at.ask('tab'))),
    Stop('/admin/control/releases/new', (at) => ReleasePage(system: at.ask('platform'))),
    Stop('/admin/control/releases/:id', (at) => ReleasePage(id: at['id'])),
    Stop('/admin/control/:group', (at) => SettingPage(at['group'], tab: at.ask('tab'))),
  ], permission: Permission.platform),
];
