/**
 * Every screen of the app, by area. `as` is the demo account that opens it, `tabs` also exports each tab of the page.
 * A screen's number is its place in its area: 1xx is the public site, 2xx sign-in, and so on. Add new screens at the
 * end of an area, so the numbers people already use stay the same.
 *
 * Ids and slugs are looked up while exporting, so the list survives a new database.
 *
 * @param {(as: string | null, path: string) => Promise<any>} get reads one endpoint as a demo account
 * @param {(as: string, path: string, body?: object) => Promise<any>} post writes to one endpoint as a demo account
 */
export async function screens(get, post) {
  const seg = encodeURIComponent
  const open = path => get(null, `public/${path}`)
  const [pets, adoptable, clinics, vets, posts, groups, lost, plans, occasions, mine, work, lists] = await Promise.all([
    open('pets'), open('pets?status=for_adoption'), open('organizations?kind=clinic'), open('vets'), open('feed'), open('groups'), open('lost-pets'), open('plans'), open('occasions'),
    get('owner', 'owner/pets'), get('org', 'org'), get('admin', 'admin/reference'),
  ])
  const active = mine.find(pet => pet.status !== 'lost')
  const missing = mine.find(pet => pet.status === 'lost')
  const shelter = work.map(item => item.organization ?? item).find(item => item.kind === 'shelter') ?? work[0]
  const available = adoptable[0] ?? pets[0]
  const own = `owner/pets/${active.id}`
  const [file, chart, designs, visits, medicines, records, doctors, stays, parties, requests, feed, payments, orders, people, waiting, rows] = await Promise.all([
    get('owner', own), get('owner', `${own}/pedigree`), get('owner', `${own}/designs`), get('owner', `${own}/appointments`), get('owner', `${own}/medicines`), get('owner', `${own}/records`),
    get('owner', `${own}/doctors`), get('owner', `${own}/care`), get('owner', 'owner/occasions'), get('owner', 'owner/adoption-requests'), get('owner', 'public/feed'),
    get('admin', 'admin/payments'), get('admin', 'admin/print-orders'), get('admin', 'admin/users'), get('admin', 'admin/reviews/organizations'), get('admin', 'admin/reference/plans'),
  ])
  const code = url => new URL(url).pathname.split('/').pop()
  const tag = code(file.qr.url)
  const relative = Object.values(chart.ancestors).find(node => node.written)
  const party = parties.find(one => one.host.id === active.id) ?? parties[0]
  const ownPost = feed.find(one => one.mine) ?? posts[0]
  const sealed = records.find(one => one.sealed) ?? records[0]
  const written_record = records.find(one => !one.sealed) ?? records[0]
  const pet = `/app/pets/${active.id}`

  // A vet opens the file the way it happens at a visit: the owner issues a number for it.
  const pin = await post('owner', `${own}/vet-pin`)
  await post('vet', 'vet/access-pet', { code: tag, pin: pin.pin })
  const patient = `/vet/pets/${active.id}`

  return [
    {
      key: 'site', title: 'الموقع العام', from: 101, screens: [
        { name: 'home', title: 'الصفحة الرئيسية', path: '/' },
        { name: 'pet-card', title: 'بطاقة الحيوان', path: `/pets/${seg(active.slug)}`, tabs: true },
        { name: 'qr-scan', title: 'صفحة مسح رمز QR', path: `/q/${tag}`, tabs: true },
        { name: 'qr-scan-lost', title: 'بطاقة حيوان مفقود', path: `/pets/${seg(missing.slug)}` },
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
        { name: 'not-found', title: 'صفحة غير موجودة', path: '/nothing-here', missing: true },
        { name: 'home-en', title: 'الصفحة الرئيسية بالإنكليزية', path: '/en' },
        { name: 'pricing', title: 'الباقات والأسعار', path: '/pricing' },
        { name: 'occasions', title: 'المناسبات', path: '/occasions' },
        { name: 'occasion', title: 'صفحة مناسبة', path: `/occasions/${seg(occasions[0].slug)}` },
        { name: 'qr-place', title: 'إرسال موقع حيوان وُجد', path: `/q/${tag}/place` },
        { name: 'lost-seen', title: 'الإبلاغ عن مشاهدة', path: `/lost/${lost[0].id}/seen` },
        { name: 'care', title: 'بطاقة الراعي المؤقت', path: new URL(stays[0].url).pathname },
        { name: 'page', title: 'صفحة محتوى', path: '/pages/privacy' },
        { name: 'qr-found-lost', title: 'مسح رمز حيوان مفقود', path: `/q/${code((await get('owner', `owner/pets/${missing.id}`)).qr.url)}`, tabs: true },
      ],
    },
    {
      key: 'auth', title: 'الدخول والتسجيل', from: 201, screens: [
        { name: 'login', title: 'تسجيل الدخول', path: '/login' },
        { name: 'register', title: 'إنشاء حساب', path: '/register' },
        { name: 'forgot', title: 'استعادة كلمة المرور', path: '/forgot' },
        { name: 'verify', title: 'تأكيد البريد أو الهاتف', path: '/verify' },
      ],
    },
    {
      key: 'owner', title: 'لوحة صاحب الحيوان', as: 'owner', from: 301, screens: [
        { name: 'home', title: 'الرئيسية', path: '/app' },
        { name: 'pets', title: 'حيواناتي', path: '/app/pets', tabs: true },
        { name: 'pet-new', title: 'إضافة حيوان', path: '/app/pets/new' },
        { name: 'pet', title: 'ملف الحيوان', path: pet, tabs: true },
        { name: 'pet-edit', title: 'تعديل الحيوان', path: `${pet}/edit` },
        { name: 'pet-lost', title: 'بلاغ فقدان', path: `${pet}/lost` },
        { name: 'pet-print', title: 'طباعة البطاقة والجواز', path: `${pet}/print`, tabs: true },
        { name: 'pet-missing', title: 'ملف حيوان مفقود', path: `/app/pets/${missing.id}` },
        { name: 'requests', title: 'الطلبات', path: '/app/requests', tabs: true },
        { name: 'notifications', title: 'الإشعارات', path: '/app/notifications' },
        { name: 'profile', title: 'حسابي', path: '/app/profile', tabs: true },
        { name: 'agenda', title: 'الأجندة', path: '/app/agenda', tabs: true },
        { name: 'visit-new', title: 'حجز زيارة', path: `${pet}/visits/new` },
        { name: 'visit', title: 'تعديل موعد', path: `${pet}/visits/${visits[0].id}` },
        { name: 'medicine-new', title: 'إضافة دواء', path: `${pet}/medicines/new` },
        { name: 'medicine', title: 'تعديل دواء', path: `${pet}/medicines/${medicines[0].id}` },
        { name: 'record-new', title: 'إضافة سجل طبي', path: `${pet}/records/new` },
        { name: 'record', title: 'سجل طبي مختوم', path: `${pet}/records/${sealed.id}` },
        { name: 'record-edit', title: 'تعديل سجل طبي', path: `${pet}/records/${written_record.id}/edit` },
        { name: 'vet-pin', title: 'رمز للطبيب', path: `${pet}/pin` },
        { name: 'doctor-new', title: 'إضافة طبيب', path: `${pet}/doctors/new` },
        ...doctors.slice(0, 1).map(one => ({ name: 'doctor', title: 'تعديل طبيب', path: `${pet}/doctors/${one.id}` })),
        { name: 'care-new', title: 'تسليم لراعٍ مؤقت', path: `${pet}/care/new` },
        { name: 'transfer', title: 'نقل الملكية', path: `${pet}/transfer` },
        { name: 'tree-parent', title: 'ربط أب أو أم', path: `${pet}/family/parent?role=sire` },
        { name: 'tree-relative-new', title: 'إضافة قريب من خارج المنصة', path: `${pet}/family/relatives/new?place=sss` },
        { name: 'tree-relative', title: 'تعديل قريب', path: `${pet}/family/relatives/${relative.id}` },
        { name: 'tree-litter', title: 'تسجيل ولادة', path: `${pet}/family/litter` },
        { name: 'qr-looks', title: 'أشكال رمز QR', path: `${pet}/qr` },
        { name: 'qr-studio', title: 'تصميم شكل الرمز', path: `${pet}/qr/${designs.at(-1).id}`, tabs: true },
        { name: 'qr-order', title: 'طلب طباعة الرمز', path: `${pet}/qr/order` },
        { name: 'orders', title: 'طلبات الطباعة', path: '/app/orders' },
        { name: 'billing', title: 'اشتراكي', path: '/app/billing', tabs: true },
        { name: 'billing-pay', title: 'دفع باقة', path: `/app/billing/${plans.find(plan => !plan.is_free).id}` },
        { name: 'occasions', title: 'مناسباتي', path: '/app/occasions' },
        { name: 'occasion-new', title: 'مناسبة جديدة', path: '/app/occasions/new' },
        { name: 'occasion', title: 'إدارة مناسبة', path: `/app/occasions/${party.id}` },
        { name: 'occasion-edit', title: 'تعديل مناسبة', path: `/app/occasions/${party.id}/edit` },
        { name: 'occasion-invite', title: 'دعوة حيوان', path: `/app/occasions/${party.id}/invite` },
        { name: 'occasion-join', title: 'طلب الانضمام إلى مناسبة', path: `/app/occasions/${occasions[0].id}/join` },
        { name: 'post-new', title: 'منشور جديد', path: '/app/posts/new' },
        { name: 'post-edit', title: 'تعديل منشور', path: `/app/posts/${ownPost.id}` },
        { name: 'group-new', title: 'مجموعة جديدة', path: '/app/groups/new' },
        { name: 'report', title: 'الإبلاغ عن محتوى', path: `/app/report/post/${(feed.find(one => !one.mine) ?? posts[0]).id}` },
        { name: 'adopt', title: 'طلب تبني', path: `/app/adopt/${seg(available.slug)}` },
        { name: 'adoption-request', title: 'تفاصيل طلب تبني', path: `/app/requests/${requests[0].id}` },
        { name: 'account-menu', title: 'قائمة الحساب', path: '/app', press: 'القائمة' },
        { name: 'question', title: 'رسالة التأكيد قبل أي عملية', path: `${pet}?tab=card`, press: 'حذف' },
        { name: 'contact-change', title: 'تغيير رقم الهاتف أو البريد برمز', path: '/app/profile/contact?kind=phone' },
      ],
    },
    {
      key: 'vet', title: 'لوحة الطبيب', as: 'vet', from: 401, screens: [
        { name: 'home', title: 'الرئيسية', path: '/vet', tabs: true },
        { name: 'open', title: 'فتح ملف حيوان', path: '/vet/open' },
        { name: 'pet', title: 'ملف الحيوان عند الطبيب', path: patient, tabs: true },
        { name: 'record-new', title: 'ختم سجل طبي', path: `${patient}/records/new` },
        { name: 'record', title: 'سجل مختوم', path: `${patient}/records/${sealed.id}` },
        { name: 'visit-new', title: 'موعد مراجعة', path: `${patient}/visits/new` },
        { name: 'medicine-new', title: 'وصف دواء', path: `${patient}/medicines/new` },
        { name: 'age', title: 'توثيق العمر', path: `${patient}/age` },
      ],
    },
    {
      key: 'org', title: 'لوحة المنظمة', as: 'org', from: 501, screens: [
        { name: 'work', title: 'منظماتي', path: '/app/work' },
        { name: 'new', title: 'تسجيل منظمة', path: '/org/new' },
        { name: 'manage', title: 'إدارة المنظمة', path: `/org/${shelter.id}`, tabs: true },
        { name: 'branch', title: 'إضافة فرع', path: `/org/${shelter.id}/branches/new` },
        { name: 'invite', title: 'دعوة عضو إلى الفريق', path: `/org/${shelter.id}/team/invite` },
      ],
    },
    {
      key: 'admin', title: 'لوحة الإدارة', as: 'admin', from: 601, screens: [
        { name: 'overview', title: 'نظرة عامة', path: '/admin', tabs: true },
        { name: 'reviews', title: 'المراجعات', path: '/admin/reviews', tabs: true },
        { name: 'moderation', title: 'الإشراف', path: '/admin/moderation', tabs: true },
        { name: 'users', title: 'المستخدمون', path: '/admin/users' },
        { name: 'review', title: 'مراجعة طلب', path: `/admin/reviews/organizations/${waiting[0].id}` },
        { name: 'user', title: 'حساب مستخدم', path: `/admin/users/${people.find(one => one.name === file.owner?.name)?.id ?? people[0].id}` },
        { name: 'payments', title: 'المدفوعات وسعر الصرف', path: '/admin/payments', tabs: true },
        { name: 'payment', title: 'مراجعة دفعة', path: `/admin/payments/${(payments.find(one => one.status === 'pending') ?? payments[0]).id}` },
        { name: 'orders', title: 'طلبات الطباعة', path: '/admin/orders' },
        { name: 'order', title: 'تجهيز طلب طباعة', path: `/admin/orders/${(orders.find(one => one.status === 'paid') ?? orders[0]).id}` },
        { name: 'row', title: 'تعديل باقة', path: `/admin/lists/plans/${rows[1].id}` },
        ...lists.filter(list => list.key !== 'site_blocks').map(list => ({ name: `list-${list.key.replaceAll('_', '-')}`, title: `قائمة ${LISTS[list.key] ?? list.key}`, path: `/admin/lists?list=${list.key}` })),
        { name: 'account-menu', title: 'قائمة الحساب', path: '/admin', press: 'القائمة' },
        { name: 'messaging', title: 'الرسائل والإشعارات', path: '/admin/messaging', tabs: true },
        { name: 'broadcast-new', title: 'إشعار جديد', path: '/admin/messaging/new' },
        { name: 'list-site-blocks', title: 'قائمة أقسام الصفحة الأولى', path: '/admin/lists?list=site_blocks' },
        { name: 'control', title: 'مركز التحكم', path: '/admin/control', tabs: true },
        { name: 'look', title: 'الألوان والمقاسات', path: '/admin/control/look', tabs: true },
        { name: 'home', title: 'أقسام الصفحة الأولى وترتيبها', path: '/admin/control/home', tabs: true },
        { name: 'menus', title: 'القوائم', path: '/admin/control/menus', tabs: true },
        ...Object.entries(GROUPS).map(([key, title]) => ({ name: `control-${key.replaceAll('_', '-')}`, title, path: `/admin/control/${key}` })),
        { name: 'words', title: 'كل نصوص المنصة', path: '/admin/control/words', tabs: true },
        { name: 'word', title: 'تعديل نص', path: '/admin/control/words/edit?scope=ui&key=nav.logout_ask' },
        { name: 'caches', title: 'التحكم بالكاش', path: '/admin/control/caches' },
        { name: 'releases', title: 'نسخ تطبيق الموبايل', path: '/admin/control/releases', tabs: true },
        { name: 'release-new', title: 'نشر نسخة', path: '/admin/control/releases/new' },
      ],
    },
  ]
}

/** Groups of settings that share one form in the control center. */
const GROUPS = {
  brand: 'الاسم والصور', banner: 'الشريط الإعلاني', contact: 'بيانات التواصل', map: 'الخريطة', tag_colors: 'ألوان الرموز', service: 'وضع الصيانة', security: 'حماية الطلبات', accounts: 'الحسابات والدخول',
  visits: 'زيارات الأطباء', alerts: 'بلاغات الفقدان', files: 'الصور والملفات', community: 'حدود المجتمع', tags: 'حدود تصاميم الرموز', family: 'حدود شجرة العائلة', billing: 'تذكير الاشتراكات',
}

const LISTS = {
  countries: 'الدول', governorates: 'المحافظات', cities: 'المدن والمناطق', roles: 'الأدوار', species: 'الأنواع', breeds: 'السلالات', specialties: 'الاختصاصات',
  services: 'الخدمات', protocols: 'جدول التطعيم', pages: 'الصفحات', faqs: 'الأسئلة الشائعة', site_texts: 'نصوص الموقع', plans: 'الباقات', payment_methods: 'طرق الدفع', print_products: 'منتجات الطباعة',
}
