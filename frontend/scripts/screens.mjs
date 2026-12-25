/**
 * Exports every screen as a picture in three sizes to /screens, with a gallery page for each area.
 *
 *   node scripts/screens.mjs [area ...]
 *
 * Needs the app running on SCREENS_URL (http://localhost:3000), the demo data, and Playwright with Chromium.
 */
import { mkdir, readFile, rm, writeFile } from 'node:fs/promises'
import { createRequire } from 'node:module'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { screens } from './screens.list.mjs'

const { chromium, devices } = createRequire(import.meta.url)('playwright')

const SITE = process.env.SCREENS_URL ?? 'http://localhost:3000'
const OUT = join(dirname(fileURLToPath(import.meta.url)), '../../screens')
const PASSWORD = 'Password1'
const TOGETHER = 6
const QUALITY = 78
const SHARPNESS = 2
const TALLEST = 4000

const SIZES = {
  web: { title: 'ويب', width: 520, device: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 } },
  tablet: { title: 'تابلت', width: 300, device: devices['iPad (gen 7)'] },
  mobile: { title: 'موبايل', width: 170, device: devices['iPhone 14'] },
}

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

async function read(as, path) {
  const context = await browser.newContext({ storageState: await session(as) })
  const answer = await context.request.get(`${SITE}/api/${path}`)
  if (!answer.ok()) throw new Error(`${path} answered ${answer.status()}`)
  const { data } = await answer.json()
  await context.close()
  return data
}

/** The whole page, however long, with the bottom bar where a phone shows it. */
async function capture(page, file, size) {
  const { width, height } = size.device.viewport
  const tall = await page.evaluate(() => document.documentElement.scrollHeight)
  const full = Math.min(TALLEST, Math.max(height, tall))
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
  await page.goto(SITE + screen.path, { waitUntil: 'load' })
  await settle(page)

  const shots = []
  const save = async (name, title) => {
    await capture(page, join(OUT, area.key, sizeKey, `${name}.webp`), size)
    shots.push({ name, title })
  }
  const tabs = screen.tabs ? page.getByRole('tablist').first().getByRole('tab') : null
  const count = tabs ? await tabs.count() : 0
  if (count < 2) await save(screen.name, screen.title)
  for (let at = 0; at < count; at++) {
    const tab = tabs.nth(at)
    const label = (await tab.innerText()).split('\n')[0].trim()
    await tab.click()
    await settle(page)
    await save(at ? `${screen.name}-${at + 1}` : screen.name, `${screen.title}: ${label}`)
  }
  await context.close()
  return shots
}

function gallery(area, shots) {
  const sizes = Object.entries(SIZES)
  const picture = (name, [key, size]) => `<a href="${key}/${name}.webp"><img src="${key}/${name}.webp" width="${size.width}" alt=""></a>`
  return [
    `# ${area.title}`, '', '[كل الأقسام](../README.md)', '',
    ...shots.flatMap(({ name, title }) => [
      `## ${title}`, '', `| ${sizes.map(([, size]) => size.title).join(' | ')} |`, `|${sizes.map(() => ':---:').join('|')}|`,
      `| ${sizes.map(size => picture(name, size)).join(' | ')} |`, '',
    ]),
  ].join('\n')
}

const areas = await screens(read)
const wanted = process.argv.slice(2)
const jobs = []
for (const area of areas.filter(({ key }) => !wanted.length || wanted.includes(key))) {
  await rm(join(OUT, area.key), { recursive: true, force: true })
  for (const size of Object.keys(SIZES)) await mkdir(join(OUT, area.key, size), { recursive: true })
  area.found = []
  area.screens.forEach((screen, order) => {
    for (const size of Object.keys(SIZES)) jobs.push({ area, screen, size, order })
  })
}

let failed = 0
await Promise.all(Array.from({ length: TOGETHER }, async () => {
  for (let job = jobs.shift(); job; job = jobs.shift()) {
    const { area, screen, size, order } = job
    try {
      const shots = await shoot(area, screen, size)
      if (size === 'web') area.found[order] = shots
    }
    catch (error) {
      failed++
      console.error(`${area.key}/${screen.name} (${size}): ${error.message.split('\n')[0]}`)
    }
  }
}))
await browser.close()

for (const area of areas.filter(({ found }) => found)) await writeFile(join(OUT, area.key, 'README.md'), gallery(area, area.found.flat()))
const counts = await Promise.all(areas.map(async area => [area, ((await readFile(join(OUT, area.key, 'README.md'), 'utf8').catch(() => '')).match(/^## /gm) ?? []).length]))
await writeFile(join(OUT, 'README.md'), [
  '# واجهات بيتي', '', 'كل شاشة في النظام بثلاثة قياسات: ويب 1440، تابلت 810، موبايل 390.', '',
  '| القسم | عدد الشاشات |', '|---|:---:|', ...counts.map(([area, count]) => `| [${area.title}](${area.key}/README.md) | ${count} |`), '',
  'التصدير من جديد: `pnpm screens` من مجلد `frontend`.', '',
].join('\n'))
console.log(`${counts.reduce((sum, [, count]) => sum + count, 0)} screens in ${Object.keys(SIZES).length} sizes, ${failed} failed`)
process.exitCode = failed ? 1 : 0
