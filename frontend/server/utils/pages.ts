import { randomUUID } from 'node:crypto'
import type { CacheState } from '#layers/core/shared/types/setup'

export interface FinishedPage { status: number, headers: Record<string, string>, body: Buffer, tag: string }

/** Pages everyone sees the same way. Signed-in areas, searches and private links are never kept. */
const KEPT = /^\/(?:en(?=[/?]|$)\/?)?(?:$|\?|(?:pages|adopt|lost|community|pricing|occasions|pets|vets|directory|people|hosts)(?:[/?]|$))/
const MOST = 2000
/** After its time a page is still shown for a while, as the new one is drawn behind it. */
const STALE = 5
const PASSED_ON = ['content-type', 'content-encoding', 'location', 'link', 'vary']

/** Marks requests this server sends to itself. Nobody outside can guess it. */
export const DRAWING = randomUUID()

const pages = new Map<string, { at: number, page: FinishedPage }>()
const drawing = new Map<string, Promise<FinishedPage>>()

export const isKept = (path: string) => KEPT.test(path)

async function draw(path: string, ip: string): Promise<FinishedPage> {
  // No cookies go in, so what comes out belongs to nobody.
  const response = await useNitroApp().localFetch(path, { headers: { 'x-drawing': DRAWING, 'x-drawing-for': ip, 'accept': 'text/html', 'accept-encoding': 'br' } })
  const body = Buffer.from(await response.arrayBuffer())
  return {
    status: response.status,
    headers: Object.fromEntries(PASSED_ON.flatMap(name => response.headers.get(name) ? [[name, response.headers.get(name)!]] : [])),
    body,
    tag: `"${body.length.toString(36)}-${hashOf(body)}"`,
  }
}

/** Many visitors asking for one page at once wait for the same drawing. */
function drawOnce(key: string, path: string, ip: string, keep: boolean): Promise<FinishedPage> {
  const running = drawing.get(key)
  if (running) return running

  const work = draw(path, ip).then((page) => {
    if (keep && page.status === 200) remember(key, page)
    return page
  }).finally(() => drawing.delete(key))
  drawing.set(key, work)
  return work
}

function remember(key: string, page: FinishedPage) {
  pages.delete(key)
  pages.set(key, { at: Date.now(), page })
  if (pages.size > MOST) pages.delete(pages.keys().next().value!)
}

export function finishedPage(path: string, ip: string, cache: CacheState, version: string): FinishedPage | Promise<FinishedPage> {
  const key = [cache.stamp, version, path].join('|')
  const known = cache.on ? pages.get(key) : undefined
  const age = known ? (Date.now() - known.at) / 1000 : Infinity
  if (!known || age > cache.seconds * STALE) return drawOnce(key, path, ip, cache.on)
  if (age > cache.seconds) void drawOnce(key, path, ip, true).catch(() => null)
  return known.page
}
