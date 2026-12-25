import '../modules/account/presentation/pages/forgot_page.dart';
import '../modules/account/presentation/pages/login_page.dart';
import '../modules/account/presentation/pages/register_page.dart';
import '../modules/account/presentation/pages/verify_page.dart';
import '../modules/community/presentation/pages/feed_page.dart';
import '../modules/community/presentation/pages/group_pages.dart';
import '../modules/community/presentation/pages/person_page.dart';
import '../modules/community/presentation/pages/post_page.dart';
import '../modules/directory/presentation/pages/directory_page.dart';
import '../modules/directory/presentation/pages/profile_pages.dart';
import '../modules/directory/presentation/pages/search_page.dart';
import '../modules/lost/presentation/pages/alert_page.dart';
import '../modules/lost/presentation/pages/lost_page.dart';
import '../modules/occasions/presentation/pages/public_pages.dart';
import '../modules/pets/presentation/pages/adopt_page.dart';
import '../modules/pets/presentation/pages/card_page.dart';
import '../modules/pets/presentation/pages/care_page.dart';
import '../modules/pets/presentation/pages/scan_page.dart';
import '../modules/pets/presentation/pages/scan_place_page.dart';
import '../modules/site/presentation/pages/content_page.dart';
import '../modules/site/presentation/pages/home_page.dart';
import '../modules/site/presentation/pages/pricing_page.dart';
import 'missing_page.dart';
import 'visit.dart';

/// Every page of the app.
final stops = <Stop>[
  ..._open,
  ..._account,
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
