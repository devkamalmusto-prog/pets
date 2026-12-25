import '../modules/account/presentation/pages/forgot_page.dart';
import '../modules/account/presentation/pages/login_page.dart';
import '../modules/account/presentation/pages/notices_page.dart';
import '../modules/account/presentation/pages/register_page.dart';
import '../modules/account/presentation/pages/verify_page.dart';
import '../modules/billing/presentation/pages/billing_pages.dart';
import '../modules/care/presentation/pages/agenda_page.dart';
import '../modules/care/presentation/pages/care_forms.dart';
import '../modules/care/presentation/pages/pin_page.dart';
import '../modules/care/presentation/pages/record_pages.dart';
import '../modules/community/presentation/pages/feed_page.dart';
import '../modules/community/presentation/pages/group_pages.dart';
import '../modules/community/presentation/pages/person_page.dart';
import '../modules/community/presentation/pages/post_page.dart';
import '../modules/directory/presentation/pages/directory_page.dart';
import '../modules/directory/presentation/pages/profile_pages.dart';
import '../modules/directory/presentation/pages/search_page.dart';
import '../modules/family/presentation/pages/family_forms.dart';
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
final stops = <Stop>[
  ..._open,
  ..._account,
  ..._owner,
  Stop(missingPath, (_) => const MissingPage()),
];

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
  Stop('/adopt', (at) => AdoptPage(start: at.ask)),
  Stop('/pets/:slug', (at) => CardPage(at['slug'], tab: at.ask('tab'))),
  Stop('/q/:code', (at) => ScanPage(at['code'])),
  Stop('/q/:code/place', (at) => ScanPlacePage(at['code'])),
  Stop('/care/:token', (at) => CarePage(at['token'])),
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

/// The person's own area: their pets, and everything around them.
final _owner = guarded([
  Stop('/app', (at) => OwnerHomePage(pet: at.ask('pet'))),
  Stop('/app/agenda', (at) => AgendaPage(tab: at.ask('tab'))),
  Stop('/app/notifications', (_) => const NoticesPage()),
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
  Stop('/app/pets/:id/family/litter', (at) => LitterPage(at['id'])),
  Stop('/app/pets/:id/family/parent', (at) => ParentPage(at['id'], mother: at.ask('role') == 'dam')),
  Stop('/app/pets/:id/family/relatives/:relative', (at) => RelativePage(at['id'], at['relative'], place: at.ask('place'), kind: at.ask('kind'))),
  Stop('/app/pets/:id/qr', (at) => DesignsPage(at['id'])),
  Stop('/app/pets/:id/qr/order', (at) => OrderPage(at['id'])),
  Stop('/app/pets/:id/qr/:design', (at) => StudioPage(at['id'], at['design'])),
]);
