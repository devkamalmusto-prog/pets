/**
 * Exports every screen as a picture to /screens: the site in three sizes, and the phone app. Each one has a number, its
 * address, the file that draws it, and a gallery page for its area. Then it builds the page that shows them all: gallery.mjs.
 *
 *   node scripts/screens.mjs [area, kind or number ...]    for example: owner, or: owner flutter, or: 109 110
 *
 * Needs the site running on SCREENS_URL (http://localhost:3000), the web build of the phone app on PHONE_URL
 * (http://localhost:4000), the demo data, and Playwright with Chromium.
 */
import { glob, mkdir, rm, writeFile } from 'node:fs/promises'
import { createRequire } from 'node:module'
import { dirname, join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'
import { buildGallery, KINDS } from './gallery.mjs'
import { PhoneApp } from './phone-app.mjs'
import { screens } from './screens.list.mjs'

const { chromium, devices } = createRequire(import.meta.url)('playwright')

const SITE = process.env.SCREENS_URL ?? 'http://localhost:3000'
const PHONE = process.env.PHONE_URL ?? 'http://localhost:4000'
const APP = join(dirname(fileURLToPath(import.meta.url)), '..')
const OUT = join(APP, '../screens')
const PASSWORD = 'Password1'
const TOGETHER = 8
/** Phones open at once, each for one account. */
const PHONES = 4
const PAUSE = 10_000
const QUALITY = 78
const SHARPNESS = 2
const TALLEST = 4000

const SIZES = {
  web: { title: KINDS.web.title, width: 520, device: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 } },
  tablet: { title: KINDS.tablet.title, width: 300, device: devices['iPad (gen 7)'] },
  mobile: { title: KINDS.mobile.title, width: 170, device: devices['iPhone 14'] },
  flutter: { title: KINDS.flutter.title, width: 170 },
}
const BROWSER_SIZES = Object.keys(SIZES).filter(key => SIZES[key].device)

const browser = await chromium.launch()
const sessions = new Map()

/** One sign-in per demo account; its cookies are reused by every size. */
function session(as) {
  if (!as) return undefined
  if (!sessions.has(as)) sessions.set(as, signIn(as))
  return sessions.get(as)
}

async function signIn(as) {
  const context = await browser.newContext()
  const answer = await context.request.post(`${SITE}/api/auth/login`, { data: { login: `${as}@pety.test`, password: PASSWORD } })
  if (!answer.ok()) throw new Error(`${as} could not sign in: ${await answer.text()}`)
  const state = await context.storageState()
  await context.close()
  return state
}

async function call(method, as, path, data) {
  const context = await browser.newContext({ storageState: await session(as) })
  const answer = await context.request[method](`${SITE}/api/${path}`, { data })
  if (!answer.ok()) throw new Error(`${path} answered ${answer.status()}`)
  const body = await answer.json()
  await context.close()
  return body.data
}

/** Every page file with the addresses it answers. The most exact address wins, as in the router. */
async function routes() {
  const found = []
  for await (const file of glob('layers/*/app/pages/**/*.vue', { cwd: APP })) {
    const route = `/${file.split('/pages/').slice(1).join('/pages/').replace(/(^|\/)index\.vue$|\.vue$/, '')}`
    const pattern = new RegExp(`^${route.replace(/\[[^\]]+\]/g, '[^/]+').replace('/[^/]+]', '(?:/[^/]+)?')}$`)
    found.push({ file, route, pattern, open: (route.match(/\[/g) ?? []).length })
  }
  return found.sort((a, b) => a.open - b.open)
}

/** The whole page, however long, with the bottom bar where a phone shows it. */
async function capture(page, file, size) {
  const { width, height } = size.device.viewport
  const tall = await page.evaluate(() => document.documentElement.scrollHeight)
  const full = Math.min(TALLEST, Math.max(height, tall))
  const { wide, raw, dead, cut } = await page.evaluate(() => ({ cut: [...document.querySelectorAll('button .truncate, button .line-clamp-2')].filter(one => one.scrollWidth > one.clientWidth || one.scrollHeight > one.clientHeight + 2).map(one => one.innerText), wide: document.documentElement.scrollWidth, raw: document.body.innerText.match(/^[a-z_]+(\.[a-z_]+)+$/gm), dead: [...document.querySelectorAll('*')].filter(one => one instanceof HTMLUnknownElement).map(one => one.localName) }))
  if (wide > width) console.warn(`${file.slice(OUT.length + 1)} is ${wide - width}px wider than its screen`)
  if (dead.length) console.warn(`${file.slice(OUT.length + 1)} has parts the browser does not know: ${[...new Set(dead)].join(', ')}`)
  if (cut.length) console.warn(`${file.slice(OUT.length + 1)} cuts ${cut.join(', ')}`)
  if (raw) console.warn(`${file.slice(OUT.length + 1)} shows ${raw.join(', ')} instead of words`)
  await page.setViewportSize({ width, height: full })
  await painted(page)
  const cdp = await page.context().newCDPSession(page)
  const clip = { x: 0, y: 0, width, height: full, scale: SHARPNESS }
  const { data } = await cdp.send('Page.captureScreenshot', { format: 'webp', quality: QUALITY, clip })
  await cdp.detach()
  await writeFile(file, Buffer.from(data, 'base64'))
  await page.setViewportSize({ width, height })
}

async function settle(page) {
  await page.waitForLoadState('networkidle', { timeout: 6000 }).catch(() => {})
  await painted(page)
}

async function painted(page) {
  await page.evaluate(() => Promise.race([
    Promise.all([document.fonts.ready, ...[...document.images].map(image => image.decode().catch(() => {}))]),
    // A lazy picture far below the fold may never load.
    new Promise(resolve => setTimeout(resolve, 1500)),
  ]))
  await page.waitForTimeout(120)
}

async function shoot(area, screen, sizeKey) {
  const size = SIZES[sizeKey]
  const context = await browser.newContext({ ...size.device, storageState: await session(screen.as ?? area.as), locale: 'ar', reducedMotion: 'reduce' })
  const page = await context.newPage()
  const where = `${screen.file} (${sizeKey})`
  let busy = false
  // The missing page is the only one that should not find what it asks for.
  page.on('response', (answer) => {
    if (answer.status() === 429) busy = true
    else if (answer.status() >= 400 && !screen.missing) console.warn(`${where}: ${decodeURI(answer.url().replace(SITE, ''))} answered ${answer.status()}`)
  })
  await page.goto(SITE + screen.path, { waitUntil: 'load' })
  // Without a scroll bar in the picture, the room kept for one would show as a stripe.
  await page.addStyleTag({ content: 'html { scrollbar-gutter: auto !important }' })
  await settle(page)

  if (screen.press) {
    await page.getByRole('button', { name: screen.press, exact: true }).first().click()
    await settle(page)
  }

  const shots = []
  const save = async (name, title) => {
    await capture(page, join(OUT, area.key, sizeKey, `${name}.webp`), size)
    shots.push({ name, title })
  }
  const tabs = screen.tabs ? page.getByRole('tablist').first().getByRole('tab') : null
  const count = tabs ? await tabs.count() : 0
  if (count < 2) await save(screen.file, screen.title)
  for (let at = 0; at < count; at++) {
    const tab = tabs.nth(at)
    const label = (await tab.innerText()).split('\n')[0].trim()
    await tab.click()
    await settle(page)
    await save(at ? `${screen.number}.${at + 1}-${screen.name}` : screen.file, `${screen.title}: ${label}`)
  }
  await context.close()
  return busy ? null : shots
}

/** A few screens are for the site alone. */
const shows = (screen, kind) => kind !== 'flutter' || !screen.siteOnly
const numberOf = name => name.split('-')[0]
const picture = (name, [key, size], folder = '') => `<a href="${folder}${key}/${name}.webp"><img src="${folder}${key}/${name}.webp" width="${size.width}" alt=""></a>`
const link = ({ page, path }, up) => page ? `[\`${page.route}\`](${up}${encodeURI(relative(join(OUT, '..'), join(APP, page.file)))})` : `\`${path}\``

/** One area: each screen with its number, its address and its pictures. */
function gallery(area) {
  const sizes = Object.entries(SIZES)
  return [
    `# ${area.title}`, '', '[كل الواجهات](../README.md)', '',
    ...area.screens.flatMap((screen, order) => (area.found[order] ?? []).flatMap(({ name, title }) => [
      `<a id="${numberOf(name)}"></a>`, '', `## ${numberOf(name)} · ${title}`, '', `الصفحة: ${link(screen, '../../')}`, '',
      `| ${sizes.map(([, size]) => size.title).join(' | ')} |`, `|${sizes.map(() => ':---:').join('|')}|`,
      `| ${sizes.map(size => shows(screen, size[0]) ? picture(name, size) : '').join(' | ')} |`, '',
    ])),
  ].join('\n')
}

/** The numbered list of everything. */
function index(areas) {
  return [
    '# واجهات بيتي', '', 'كل واجهة لها رقم ثابت، ورابط صفحتها، وتصميمها بأربعة أشكال: ويب 1440، تابلت 810، موبايل 390، وتطبيق الموبايل.',
    'اضغط على الرقم لترى الواجهة مع كل تبويباتها، وعلى الصفحة لترى ملفها.',
    'لتراها كلها معاً افتح [`index.html`](index.html) بالمتصفح.', '',
    ...areas.flatMap(area => [
      `## ${area.title}`, '', `| الرقم | الواجهة | الصفحة | ${Object.values(SIZES).map(size => size.title).join(' | ')} |`, `|:---:|---|---|${Object.keys(SIZES).map(() => ':---:|').join('')}`,
      ...area.screens.map(screen => `| [${screen.number}](${area.key}/README.md#${screen.number}) | ${screen.title} | ${link(screen, '../')} | ${Object.entries(SIZES).map(([key, size]) => !shows(screen, key) ? '' : `[${size.title}](${area.key}/${key}/${screen.file}.webp)`).join(' | ')} |`),
      '',
    ]),
    'التصدير من جديد: `pnpm screens` من مجلد `frontend`.', '',
  ].join('\n')
}

const [areas, pages] = await Promise.all([screens((as, path) => call('get', as, path), (as, path, data) => call('post', as, path, data)), routes()])
for (const area of areas) {
  area.screens.forEach((screen, order) => {
    const address = decodeURI(screen.path.split('?')[0]).replace(/^\/en(?=\/|$)/, '') || '/'
    screen.number = area.from + order
    screen.file = `${screen.number}-${screen.name}`
    screen.page = pages.find(page => page.pattern.test(address))
  })
}
const shown = new Set(areas.flatMap(area => area.screens.map(screen => screen.page)))
for (const page of pages.filter(page => !shown.has(page))) console.warn(`no screen shows ${page.file}`)

const wanted = process.argv.slice(2)
const some = keys => keys.some(key => wanted.includes(key)) ? keys.filter(key => wanted.includes(key)) : keys
const sizes = some(Object.keys(SIZES))
const chosen = areas.filter(({ key }) => some(areas.map(area => area.key)).includes(key))
/** Numbers of screens to take again. The other pictures stay as they are. */
const only = new Set(wanted.map(Number).filter(Number.isInteger))
const asked = chosen.flatMap(area => area.screens).filter(screen => !only.size || only.has(screen.number))
const jobs = []
const calls = []
for (const area of chosen) {
  for (const size of sizes) {
    if (!only.size) await rm(join(OUT, area.key, size), { recursive: true, force: true })
    await mkdir(join(OUT, area.key, size), { recursive: true })
  }
  area.found = []
  area.screens.forEach((screen, order) => {
    if (!asked.includes(screen)) return
    for (const size of BROWSER_SIZES.filter(size => sizes.includes(size))) jobs.push({ area, screen, size, order })
    if (sizes.includes('flutter') && shows(screen, 'flutter')) calls.push({ area, screen, order, as: screen.as ?? area.as ?? null })
  })
}

let failed = 0
const fail = (area, screen, size, error) => {
  failed++
  console.error(`${area.key}/${screen.name} (${size}): ${error.message.split('\n')[0]}`)
}

await Promise.all(Array.from({ length: TOGETHER }, async () => {
  for (let job = jobs.shift(); job; job = jobs.shift()) {
    const { area, screen, size, order } = job
    try {
      const shots = await shoot(area, screen, size)
      // The API allows each account so many requests a minute. This one waits its turn again.
      if (!shots) {
        jobs.push(job)
        await new Promise(resolve => setTimeout(resolve, PAUSE))
      }
      else if (size === 'web') area.found[order] = shots
    }
    catch (error) {
      fail(area, screen, size, error)
    }
  }
}))
await browser.close()

/** The phone app: every phone belongs to one account, and pages pass over it one after another. */
if (calls.length) {
  const app = new PhoneApp({ chromium, url: PHONE, password: PASSWORD, tallest: TALLEST, sharpness: SHARPNESS, quality: QUALITY })
  await Promise.all(Array.from({ length: PHONES }, async () => {
    while (calls.length) {
      // The account with the most pages waiting is next, for twenty of them at a time.
      const [as] = Object.entries(Object.groupBy(calls, call => `${call.as}`)).sort(([, one], [, other]) => other.length - one.length)[0]
      const mine = calls.filter(call => `${call.as}` === as).slice(0, 20)
      for (const call of mine) calls.splice(calls.indexOf(call), 1)
      const page = await app.phone(mine[0].as)
      for (const { area, screen } of mine) {
        await app.shoot(page, screen, (picture, at) => writeFile(join(OUT, area.key, 'flutter', `${at ? `${screen.number}.${at + 1}-${screen.name}` : screen.file}.webp`), picture)).catch(error => fail(area, screen, 'flutter', error))
      }
      await page.context().close()
    }
  }))
  await app.close()
}

for (const area of chosen.filter(({ found }) => found.length && !only.size)) await writeFile(join(OUT, area.key, 'README.md'), gallery(area))
await writeFile(join(OUT, 'README.md'), index(areas))
await buildGallery()
console.log(`${asked.length} screens in ${sizes.length} kinds, ${failed} failed`)
process.exitCode = failed ? 1 : 0
