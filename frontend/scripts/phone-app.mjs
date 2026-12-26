/**
 * The phone app as pictures. Its web build draws the same pages a phone does, so each screen of the list is opened there
 * under the same address, as the same demo account.
 */
const SIZE = { width: 390, height: 844 }
const PRESSABLE = ['button', 'link', 'tab']

export class PhoneApp {
  /** The app keeps its sign-in in the browser, so one visit per account is enough. */
  #sessions = new Map()
  #waiting = new WeakMap()

  constructor({ chromium, url, password, tallest, sharpness, quality }) {
    Object.assign(this, { url, password, tallest, sharpness, quality })
    // A canvas needs a graphics card, or this stand-in for one.
    this.browser = chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--disable-web-security'] })
  }

  async close() {
    await (await this.browser).close()
  }

  /** One phone that stays open while many pages pass over it, as in a hand. */
  async phone(as) {
    const context = await (await this.browser).newContext({ viewport: SIZE, deviceScaleFactor: this.sharpness, locale: 'ar', hasTouch: true, storageState: as ? await this.#session(as) : undefined })
    const page = await context.newPage()
    await this.#start(page, '/')
    return page
  }

  #session(as) {
    if (!this.#sessions.has(as)) this.#sessions.set(as, this.#signIn(as))
    return this.#sessions.get(as)
  }

  async #signIn(as, tries = 3) {
    const context = await (await this.browser).newContext({ viewport: SIZE, locale: 'ar' })
    const page = await context.newPage()
    await this.#start(page, '/login')
    for (const [type, text] of [['text', `${as}@pety.test`], ['password', this.password]]) {
      await page.locator(`input[type=${type}]`).first().click()
      // The keyboard takes a moment to join the field, and drops what comes before.
      await this.#settle(page)
      await page.keyboard.type(text, { delay: 10 })
      await this.#settle(page)
    }
    await page.getByRole('button', { name: /^دخول/ }).last().click()
    const done = await page.waitForFunction(() => !location.pathname.startsWith('/login'), null, { timeout: 8000 }).catch(() => null)
    if (!done) {
      await context.close()
      if (tries > 1) return this.#signIn(as, tries - 1)
      throw new Error(`${as} could not sign in to the phone app`)
    }
    await this.#settle(page)
    const state = await context.storageState()
    await context.close()
    return state
  }

  /** The first page starts the app, and asks it to name its parts as it does for a screen reader. */
  async #start(page, path) {
    this.#watch(page)
    await page.goto(this.url + path)
    await page.waitForSelector('flutter-view', { state: 'attached', timeout: 40_000 })
    await this.#settle(page)
    await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click())
    await page.waitForTimeout(400)
  }

  /** Counts what a page still waits for. The browser's own "idle" speaks only once, for the first page. */
  #watch(page) {
    const waiting = new Set()
    page.on('request', request => waiting.add(request))
    for (const end of ['requestfinished', 'requestfailed']) page.on(end, request => waiting.delete(request))
    this.#waiting.set(page, waiting)
  }

  /** Until nothing was asked for in the last moment: a page asks for its data, and then for the pictures in it. */
  async #settle(page) {
    const waiting = this.#waiting.get(page)
    for (let quiet = 0, look = 0; quiet < 4 && look < 60; look++) {
      await page.waitForTimeout(100)
      quiet = waiting.size ? 0 : quiet + 1
    }
    await page.waitForTimeout(150)
  }

  /** Opens a screen and hands over a picture of it, and of each of its tabs. */
  async shoot(page, screen, save) {
    await page.evaluate((path) => {
      history.pushState(null, '', path)
      dispatchEvent(new PopStateEvent('popstate', { state: null }))
    }, screen.path)
    await this.#settle(page)
    if (screen.press) {
      await this.#grow(page)
      const one = PRESSABLE.map(role => page.getByRole(role, { name: screen.press, exact: true })).reduce((all, role) => all.or(role)).first()
      await one.evaluate(part => part.click())
      await page.setViewportSize(SIZE)
      await this.#settle(page)
      // A window over the page is seen as on a phone, and closed again before the next page.
      await save(await this.#picture(page, SIZE.height), 0)
      await page.keyboard.press('Escape')
      return
    }
    const tabs = page.getByRole('tab')
    const count = screen.tabs ? await tabs.count() : 0
    if (count < 2) return save(await this.#picture(page), 0)
    for (let at = 0; at < count; at++) {
      await tabs.nth(at).evaluate(part => part.click())
      await this.#settle(page)
      await save(await this.#picture(page), at)
    }
  }

  /** Makes the phone as tall as the page on it, and says how tall. What is far below is only drawn then. */
  async #grow(page) {
    let height = SIZE.height
    // A long list tells its length better once more of it is drawn.
    for (let look = 0; look < 3; look++) {
      const hidden = await page.evaluate(() => Math.max(0, ...[...document.querySelectorAll('flt-semantics')]
        .filter(part => getComputedStyle(part).overflowY === 'scroll').map(part => part.scrollHeight - part.clientHeight)))
      if (hidden < 2 || height >= this.tallest) break
      height = Math.min(this.tallest, height + hidden)
      await page.setViewportSize({ ...SIZE, height })
      await this.#settle(page)
    }
    return height
  }

  /** The page at this height. Without one: the whole page, however long, with the bar at its foot. */
  async #picture(page, tall) {
    const height = tall ?? await this.#grow(page)
    const png = await page.screenshot()
    if (height !== SIZE.height) await page.setViewportSize(SIZE)
    return this.#shrink(png)
  }

  /** The browser takes its own pictures as PNG only, and draws them again as WebP. */
  async #shrink(png) {
    this.desk ??= (await this.browser).newPage()
    const webp = await (await this.desk).evaluate(async ({ data, quality }) => {
      const picture = await createImageBitmap(await (await fetch(`data:image/png;base64,${data}`)).blob())
      const canvas = new OffscreenCanvas(picture.width, picture.height)
      canvas.getContext('2d').drawImage(picture, 0, 0)
      return new Uint8Array(await (await canvas.convertToBlob({ type: 'image/webp', quality })).arrayBuffer()).toBase64()
    }, { data: png.toString('base64'), quality: this.quality / 100 })
    return Buffer.from(webp, 'base64')
  }
}
