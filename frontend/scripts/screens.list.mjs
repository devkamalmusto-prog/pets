/**
 * Every screen of the app, by area. `as` is the demo account that opens it, `tabs` also exports each tab of the page.
 * Ids and slugs are looked up while exporting, so the list survives a new database.
 *
 * @param {(as: string | null, path: string) => Promise<any>} get reads one endpoint as a demo account
 */
export async function screens(get) {
  const seg = encodeURIComponent
  const [pets, adoptable, clinics, vets, posts, groups, lost, mine, work, lists] = await Promise.all([
    get(null, 'public/pets'), get(null, 'public/pets?for_adoption=1'), get(null, 'public/organizations?kind=clinic'), get(null, 'public/vets'), get(null, 'public/feed'),
    get(null, 'public/groups'), get(null, 'public/lost-pets'), get('owner', 'owner/pets'), get('org', 'org'), get('admin', 'admin/reference'),
  ])
  const active = mine.find(pet => pet.status === 'active')
  const missing = mine.find(pet => pet.status === 'lost')
  const active_file = await get('owner', `owner/pets/${active.id}`)
  const shelter = work.map(item => item.organization ?? item).find(item => item.kind === 'shelter') ?? work[0]
  const available = adoptable.find(pet => pet.status === 'for_adoption') ?? pets[0]
  const code = new URL(active_file.qr.url).pathname.split('/').pop()

  return [
    {
      key: 'site', title: 'الموقع العام', screens: [
        { name: 'home', title: 'الصفحة الرئيسية', path: '/' },
        { name: 'pet-card', title: 'بطاقة الحيوان', path: `/pets/${seg(active.slug)}`, tabs: true },
        { name: 'qr-scan', title: 'صفحة مسح رمز QR', path: `/q/${code}` },
        { name: 'qr-scan-lost', title: 'مسح رمز حيوان مفقود', path: `/pets/${seg(missing.slug)}` },
        { name: 'adopt', title: 'التبني', path: '/adopt' },
        { name: 'adopt-pet', title: 'بطاقة حيوان للتبني', path: `/pets/${seg(available.slug)}` },
        { name: 'lost', title: 'المفقودات', path: '/lost' },
        { name: 'lost-pet', title: 'بلاغ فقدان', path: `/lost/${lost[0].id}` },
        { name: 'places', title: 'دليل الأماكن', path: '/directory' },
        { name: 'places-map', title: 'الأماكن على الخريطة', path: '/directory?view=map' },
        { name: 'place', title: 'صفحة منظمة', path: `/directory/${seg(clinics[0].slug)}`, tabs: true },
        { name: 'vets', title: 'الأطباء', path: '/vets' },
        { name: 'vet', title: 'صفحة طبيب', path: `/vets/${seg(vets[0].slug)}`, tabs: true },
        { name: 'community', title: 'المجتمع', path: '/community', tabs: true },
        { name: 'post', title: 'منشور', path: `/community/${posts[0].id}` },
        { name: 'groups', title: 'المجموعات', path: '/community/groups' },
        { name: 'group', title: 'مجموعة', path: `/community/groups/${seg(groups[0].slug)}` },
        { name: 'person', title: 'صفحة شخص', path: '/people/owner', tabs: true },
        { name: 'search', title: 'البحث الموسّع', path: `/search?q=${seg(active.name)}` },
        { name: 'not-found', title: 'صفحة غير موجودة', path: '/nothing-here' },
        { name: 'home-en', title: 'الصفحة الرئيسية بالإنكليزية', path: '/en' },
      ],
    },
    {
      key: 'auth', title: 'الدخول والتسجيل', screens: [
        { name: 'login', title: 'تسجيل الدخول', path: '/login' },
        { name: 'register', title: 'إنشاء حساب', path: '/register' },
        { name: 'forgot', title: 'استعادة كلمة المرور', path: '/forgot' },
      ],
    },
    {
      key: 'owner', title: 'لوحة صاحب الحيوان', as: 'owner', screens: [
        { name: 'home', title: 'الرئيسية', path: '/app' },
        { name: 'pets', title: 'حيواناتي', path: '/app/pets', tabs: true },
        { name: 'pet-new', title: 'إضافة حيوان', path: '/app/pets/new' },
        { name: 'pet', title: 'ملف الحيوان', path: `/app/pets/${active.id}`, tabs: true },
        { name: 'pet-edit', title: 'تعديل الحيوان', path: `/app/pets/${active.id}/edit` },
        { name: 'pet-lost', title: 'بلاغ فقدان', path: `/app/pets/${active.id}/lost` },
        { name: 'pet-print', title: 'طباعة البطاقة والجواز', path: `/app/pets/${active.id}/print`, tabs: true },
        { name: 'pet-missing', title: 'ملف حيوان مفقود', path: `/app/pets/${missing.id}` },
        { name: 'requests', title: 'الطلبات', path: '/app/requests', tabs: true },
        { name: 'notifications', title: 'الإشعارات', path: '/app/notifications' },
        { name: 'profile', title: 'حسابي', path: '/app/profile', tabs: true },
      ],
    },
    {
      key: 'vet', title: 'لوحة الطبيب', as: 'vet', screens: [
        { name: 'home', title: 'الرئيسية', path: '/vet', tabs: true },
        { name: 'open', title: 'فتح ملف حيوان', path: '/vet/open' },
      ],
    },
    {
      key: 'org', title: 'لوحة المنظمة', as: 'org', screens: [
        { name: 'work', title: 'منظماتي', path: '/app/work' },
        { name: 'new', title: 'تسجيل منظمة', path: '/org/new' },
        { name: 'manage', title: 'إدارة المنظمة', path: `/org/${shelter.id}`, tabs: true },
      ],
    },
    {
      key: 'admin', title: 'لوحة الإدارة', as: 'admin', screens: [
        { name: 'overview', title: 'نظرة عامة', path: '/admin', tabs: true },
        { name: 'reviews', title: 'المراجعات', path: '/admin/reviews', tabs: true },
        { name: 'moderation', title: 'الإشراف', path: '/admin/moderation', tabs: true },
        { name: 'users', title: 'المستخدمون', path: '/admin/users' },
        ...lists.map(list => ({ name: `list-${list.key}`, title: `قائمة: ${list.key}`, path: `/admin/lists?list=${list.key}` })),
      ],
    },
  ]
}
