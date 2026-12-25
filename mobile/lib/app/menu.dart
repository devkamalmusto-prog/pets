import '../core/application/designed.dart';
import '../core/application/kernel.dart';
import '../core/domain/shared.dart';

/// The four parts of the app. Each has its own links and its own first page.
enum Area {
  site('/'),
  owner('/app'),
  vet('/vet'),
  admin('/admin');

  const Area(this.home);
  final String home;

  static Area of(String path) => _inside(path, '/admin') ? admin : _inside(path, '/vet') ? vet : _inside(path, '/app') || _inside(path, '/org') ? owner : site;
}

/// A link of a bar. [holds] are other parts it leads to: it stays marked while one of them is open.
typedef NavItem = ({String to, String icon, String label, List<String> holds});

bool _inside(String path, String root) => path == root || path.startsWith('$root/');

const _adminRoots = {'/admin', '/admin/reviews', '/admin/payments', '/admin/orders', '/admin/moderation', '/admin/users', '/admin/control', '/admin/messaging', '/admin/lists'};

/// The first page of every link a menu may show.
final _roots = {'/', ..._adminRoots, for (final places in menuLinks.values) for (final (to, _) in places.values) to};

bool isRoot(String path) => _roots.contains(path);

bool isMarked(NavItem item, String path) => Area.values.any((area) => area.home == item.to) ? path == item.to : [item.to, ...item.holds].any((root) => _inside(path, root));

/// The links of an area, as the team ordered them, for what this person may do.
List<NavItem> linksOf(Area area, Kernel kernel) {
  final (t, can) = (kernel.words.call, kernel.session.can);
  NavItem item(String to, String icon, String key, [List<String> holds = const []]) => (to: to, icon: icon, label: t('nav.$key'), holds: holds);
  if (area != Area.admin) return [for (final place in kernel.platform.menu(area.name)) item(place.to, place.icon, place.key)];
  return [
    item('/admin', 'layout-dashboard', 'overview'),
    if (can(Permission.directory)) item('/admin/reviews', 'badge-check', 'reviews'),
    if (can(Permission.billing)) ...[item('/admin/payments', 'credit-card', 'payments'), item('/admin/orders', 'printer', 'printing')],
    if (can(Permission.moderate) || can(Permission.emergency)) item('/admin/moderation', 'flag', 'moderation'),
    if (can(Permission.users)) item('/admin/users', 'users', 'users'),
    // The control center opens messages and lists too, so they need links of their own only without it.
    if (can(Permission.platform))
      item('/admin/control', 'sliders-horizontal', 'control', const ['/admin/messaging', '/admin/lists'])
    else ...[
      if (can(Permission.messaging)) item('/admin/messaging', 'bell', 'messaging'),
      if (can(Permission.reference) || can(Permission.content) || can(Permission.roles)) item('/admin/lists', 'list-checks', 'lists'),
    ],
  ];
}

/// The raised button in the middle of the bar: the one thing people come for.
NavItem? mainOf(Area area, Kernel kernel) {
  final t = kernel.words.call;
  return switch (area) {
    Area.site => (to: '/search', icon: 'search', label: t('nav.search'), holds: const []),
    Area.owner => (to: '/app/pets/new', icon: 'plus', label: t('nav.add'), holds: const []),
    Area.vet => (to: '/vet/open', icon: 'key-round', label: t('nav.open_visit'), holds: const []),
    Area.admin => null,
  };
}

/// Four links fit beside the raised button, five without it.
List<NavItem> barOf(Area area, Kernel kernel) {
  final main = mainOf(area, kernel);
  return linksOf(area, kernel).where((item) => item.to != main?.to).take(main == null ? 5 : 4).toList();
}

/// Everything a person may open. Tiles they have no right to never appear.
List<NavItem> tilesOf(Area area, Kernel kernel) {
  final (t, can) = (kernel.words.call, kernel.session.can);
  NavItem item(String to, String icon, String key) => (to: to, icon: icon, label: t('nav.$key'), holds: const []);
  final tiles = [
    if (can(Permission.pets)) ...[
      item('/app', 'paw-print', 'my_pets'),
      item('/app/agenda', 'calendar-days', 'agenda'),
      item('/app/occasions', 'party-popper', 'occasions'),
      item('/app/requests', 'inbox', 'requests'),
      item('/app/billing', 'badge-percent', 'billing'),
      item('/app/orders', 'package', 'orders'),
    ],
    if (can(Permission.sign)) item('/vet', 'stethoscope', 'vet_area'),
    item('/app/work', 'building-2', 'work'),
    if (can(Permission.admin)) item('/admin', 'layout-dashboard', 'admin_area'),
    item('/app/profile', 'settings', 'account'),
    item('/', 'globe', 'back_to_site'),
  ];
  final shown = {for (final item in [...barOf(area, kernel), ?mainOf(area, kernel), ...tiles]) item.to};
  return [...linksOf(area, kernel).where((item) => !shown.contains(item.to)), ...tiles];
}
