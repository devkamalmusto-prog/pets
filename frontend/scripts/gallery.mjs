/**
 * Builds /screens/index.html, the page that shows every screen, from the pictures and lists already in /screens.
 *
 *   node scripts/gallery.mjs
 *   node scripts/gallery.mjs page.html   only the page, with no small pictures, for a host that takes few files
 *
 * `screens.mjs` runs it after each export. Needs Playwright with Chromium for the small pictures of the grid.
 */
import { copyFile, glob, mkdir, open, readFile, rm, writeFile } from 'node:fs/promises'
import { createRequire } from 'node:module'
import { basename, dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'
import {
  ArrowLeft, ArrowRight, Building2, CalendarCheck, FileCode, Globe, KeyRound, LayoutDashboard, LayoutGrid, Monitor, MonitorSmartphone,
  PawPrint, Search, Smartphone, Stethoscope, Tablet, TabletSmartphone, X,
} from '@lucide/vue'
import { h } from 'vue'
import { renderToString } from 'vue/server-renderer'

const { chromium } = createRequire(import.meta.url)('playwright')

const HERE = dirname(fileURLToPath(import.meta.url))
const APP = join(HERE, '..')
const OUT = join(APP, '../screens')
const ASSETS = join(OUT, 'assets')
const SOURCE = 'https://github.com/devkamalmusto-prog/pets/blob/main/'
const QUALITY = 0.8

/**
 * The kinds of pictures, each in its own folder: <area>/<kind>/. A kind without pictures stays off the page.
 * The grid shows the first `width` × `height` of a page, saved `small` pixels wide.
 */
export const KINDS = {
  web: { title: 'ويب', frame: 'browser', width: 1440, height: 900, small: 880 },
  tablet: { title: 'تابلت', frame: 'tablet', width: 810, height: 1080, small: 600 },
  mobile: { title: 'موبايل', frame: 'phone', width: 390, height: 664, small: 440 },
  flutter: { title: 'التطبيق', frame: 'phone', width: 390, height: 664, small: 440 },
}

const AREAS = { site: 'الموقع العام', auth: 'الدخول', owner: 'المالك', vet: 'الطبيب', org: 'المنظمة', admin: 'الإدارة', desk: 'العيادة' }

/** Areas and kinds use their key as the name of their icon. */
const ICONS = {
  site: Globe, auth: KeyRound, owner: PawPrint, vet: Stethoscope, org: Building2, admin: LayoutDashboard, desk: CalendarCheck, every: LayoutGrid,
  web: Monitor, tablet: Tablet, mobile: Smartphone, flutter: TabletSmartphone, all: MonitorSmartphone,
  search: Search, close: X, next: ArrowLeft, back: ArrowRight, source: FileCode,
}

const FILES = {
  'logo.webp': 'public/brand/mark-white.webp',
  'favicon.png': 'public/favicon.png',
  'tajawal-500.woff2': 'node_modules/@fontsource/tajawal/files/tajawal-arabic-500-normal.woff2',
  'tajawal-700.woff2': 'node_modules/@fontsource/tajawal/files/tajawal-arabic-700-normal.woff2',
  'tajawal-800.woff2': 'node_modules/@fontsource/tajawal/files/tajawal-arabic-800-normal.woff2',
  'jakarta.woff2': 'node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2',
}

/** Width and height, from the start of a WebP file. Its three formats keep them in different places. */
async function measure(file) {
  const handle = await open(file)
  const { buffer } = await handle.read(Buffer.alloc(30), 0, 30, 0)
  await handle.close()
  switch (buffer.toString('latin1', 12, 16)) {
    case 'VP8X': return [buffer.readUIntLE(24, 3) + 1, buffer.readUIntLE(27, 3) + 1]
    case 'VP8 ': return [buffer.readUInt16LE(26) & 0x3FFF, buffer.readUInt16LE(28) & 0x3FFF]
    case 'VP8L': return [(buffer.readUInt32LE(21) & 0x3FFF) + 1, (buffer.readUInt32LE(21) >> 14 & 0x3FFF) + 1]
    default: throw new Error(`${file} is not a WebP picture`)
  }
}

/** Every picture of an area: its name, then its size in each kind. */
async function pictures(area) {
  const found = {}
  for await (const file of glob(`${area}/{${Object.keys(KINDS)}}/*.webp`, { cwd: OUT })) {
    const name = basename(file, '.webp')
    found[name] ??= {}
    found[name][basename(dirname(file))] = await measure(join(OUT, file))
  }
  return found
}

/** The screens of an area as its README lists them. A tab has the number of its screen and its own: 304.2. */
async function screensOf(area) {
  const found = await pictures(area)
  const text = await readFile(join(OUT, area, 'README.md'), 'utf8')
  const screens = []
  for (const [, number, name, route, source, address, file] of text.matchAll(/^## ([\d.]+) · (.+)\n\n\S+ (?:\[`(.+?)`\]\((?:\.\.\/)*(.+?)\)|`(.+?)`)\n[^#]*?\/([^/]+)\.webp"/gm)) {
    const [title, tab] = name.split(': ')
    if (!number.includes('.')) screens.push({ number, title, path: route ?? address, source, tabs: [] })
    screens.at(-1).tabs.push({ title: tab, file, sizes: found[file] ?? {} })
    delete found[file]
  }
  if (!screens.length) throw new Error(`${area}/README.md lists no screens`)
  for (const file of Object.keys(found)) console.warn(`${area}/README.md does not list ${file}`)
  return screens
}

/** The top of each screen's first tab, small enough for the grid to scroll without a wait. */
async function shrink(areas) {
  await rm(join(ASSETS, 'small'), { recursive: true, force: true })
  const jobs = areas.flatMap(area => area.screens.flatMap(({ tabs: [{ file, sizes }] }) => Object.keys(sizes).map(kind => ({ path: join(area.key, kind), file, kind }))))
  for (const path of new Set(jobs.map(job => job.path))) await mkdir(join(ASSETS, 'small', path), { recursive: true })

  const browser = await chromium.launch()
  const page = await browser.newPage()
  await Promise.all(Array.from({ length: 6 }, async () => {
    for (let job = jobs.pop(); job; job = jobs.pop()) {
      const { width, height, small } = KINDS[job.kind]
      const name = `${job.path}/${job.file}.webp`
      const picture = await page.evaluate(async ({ data, shape, small, quality }) => {
        const blob = await (await fetch(`data:image/webp;base64,${data}`)).blob()
        const whole = await createImageBitmap(blob)
        const tall = Math.round(small * shape)
        const canvas = new OffscreenCanvas(small, tall)
        const top = await createImageBitmap(whole, 0, 0, whole.width, Math.round(whole.width * shape), { resizeWidth: small, resizeHeight: tall, resizeQuality: 'high' })
        canvas.getContext('2d').drawImage(top, 0, 0)
        const bytes = new Uint8Array(await (await canvas.convertToBlob({ type: 'image/webp', quality })).arrayBuffer())
        return bytes.toBase64()
      }, { data: await readFile(join(OUT, name), 'base64'), shape: height / width, small, quality: QUALITY })
      await writeFile(join(ASSETS, 'small', name), picture, 'base64')
    }
  }))
  await browser.close()
}

async function symbol([name, icon]) {
  const drawing = await renderToString(h(icon))
  return `<symbol id="i-${name}" viewBox="0 0 24 24">${drawing.replace(/^<svg[^>]*>|<\/svg>$/g, '')}</symbol>`
}

/** With `copy`, writes the page there and leaves /screens as it is. */
export async function buildGallery(copy) {
  const areas = await Promise.all(Object.entries(AREAS).map(async ([key, title]) => ({ key, title, screens: await screensOf(key) })))
  const tabs = areas.flatMap(area => area.screens).flatMap(screen => screen.tabs)
  const kinds = Object.entries(KINDS)
    .filter(([key]) => tabs.some(tab => tab.sizes[key]))
    .map(([key, { title, frame, width, height }]) => ({ key, title, frame, width, height }))

  if (!copy) {
    await shrink(areas)
    for (const [name, file] of Object.entries(FILES)) await copyFile(join(APP, file), join(ASSETS, name))
  }

  const part = name => readFile(join(HERE, 'gallery', name), 'utf8')
  const parts = {
    style: await part('page.css'),
    script: await part('page.js'),
    icons: (await Promise.all(Object.entries(ICONS).map(symbol))).join('\n'),
    data: JSON.stringify({ source: SOURCE, small: !copy, kinds, areas }).replaceAll('<', '\\u003c'),
    screens: areas.flatMap(area => area.screens).length,
    tabs: tabs.length,
    pictures: tabs.flatMap(tab => Object.keys(tab.sizes)).length,
  }
  const page = copy ?? join(OUT, 'index.html')
  await writeFile(page, (await part('page.html')).replace(/\{\{(\w+)\}\}/g, (_, name) => parts[name]))
  console.log(`${page} shows ${parts.screens} screens and ${parts.pictures} pictures`)
}

if (process.argv[1] === fileURLToPath(import.meta.url)) await buildGallery(process.argv[2])
