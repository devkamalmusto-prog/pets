const $ = id => document.getElementById(id)
const { source, small, kinds, areas } = JSON.parse($('data').textContent)
const [main, viewer, stage, query] = ['main', 'viewer', 'stage', 'query'].map($)

const FORMS = {
  screen: { one: 'واجهة واحدة', two: 'واجهتان', few: 'واجهات', other: 'واجهة' },
  tab: { two: 'تبويبان', few: 'تبويبات', other: 'تبويبًا' },
}
const plural = new Intl.PluralRules('ar')
const count = (n, forms) => n < 3 && n ? forms[plural.select(n)] : `${n} ${forms[plural.select(n)] ?? forms.other}`

const safe = text => text.replace(/[&<>"]/g, letter => `&#${letter.charCodeAt()};`)
const icon = name => `<svg aria-hidden="true"><use href="#i-${name}"/></svg>`
/** The same word however it is typed: without marks, with one form of each letter, in 0-9. */
const plain = text => text.toLowerCase().normalize('NFKD').replace(/\p{M}/gu, '').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[٠-٩]/g, digit => digit.charCodeAt() - 0x660)

const screens = areas.flatMap(area => area.screens.map((screen) => {
  const words = plain(`${screen.number} ${screen.title} ${screen.path}`)
  return { ...screen, area: area.key, words, tabs: screen.tabs.map((tab, at) => ({ ...tab, words: `${words} ${plain(`${screen.number}.${at + 1} ${tab.title ?? ''}`)}` })) }
}))

/* What is on show. The address keeps it: #owner-tablet-q-طبيب for the grid, #304-2-mobile for one screen. */
const state = { area: '', size: '', query: '', screen: null, tab: 0 }
let list = screens
let fromGrid = false

const size = () => state.size || (matchMedia('(max-width: 640px)').matches ? 'mobile' : 'web')

function read() {
  const [, place, words] = location.hash.slice(1).match(/^(.*?)(?:(?:^|-)q-(.*))?$/)
  const parts = place.split(/[-.]/)
  state.size = parts.find(part => part === 'all' || kinds.some(kind => kind.key === part)) ?? state.size
  state.screen = screens.find(screen => screen.number === parts[0]) ?? null
  if (state.screen) {
    state.tab = state.screen.tabs[parts[1] - 1] ? parts[1] - 1 : 0
    return
  }
  state.area = areas.find(area => area.key === parts[0])?.key ?? ''
  try {
    state.query = decodeURIComponent(words ?? '')
  }
  catch {
    state.query = ''
  }
}

const address = () => `#${(state.screen
  ? [state.screen.number, state.tab && state.tab + 1, state.size]
  : [state.area, state.size, state.query && `q-${encodeURIComponent(state.query)}`]).filter(Boolean).join('-')}`

function change(next) {
  Object.assign(state, next)
  history.replaceState(null, '', address())
  render()
}

/* The devices */
const device = (kind, path, inside) => `<span class="shot" style="--ratio: ${kind.width / kind.height}"><span class="device ${kind.frame}">${
  kind.frame === 'browser' ? `<span class="bar"><i></i><i></i><i></i><bdi dir="ltr">${safe(path)}</bdi></span>` : ''}${inside}</span></span>`

const picture = (screen, tab, kind) => `${screen.area}/${kind.key}/${tab.file}.webp`
/** The top of a screen, from the small pictures when the page came with them. */
const top = (screen, kind) => `${small ? 'assets/small/' : ''}${picture(screen, screen.tabs[0], kind)}`
const cover = (screen, kind, loading) => device(kind, screen.path,
  `<span class="screen"><img src="${top(screen, kind)}" width="${kind.width}" height="${kind.height}" loading="${loading}" decoding="async" alt=""></span>`)

/** The kinds of a tab in the chosen size, or all it has when that one is missing. */
function shown(tab) {
  const has = kinds.filter(kind => tab.sizes[kind.key])
  const chosen = has.filter(kind => kind.key === size())
  return chosen.length ? chosen : has
}

/* The grid */
const card = screen => `<li><a class="card" data-number="${screen.number}">
  <span class="shots" aria-hidden="true">${shown(screen.tabs[0]).map(kind => cover(screen, kind, 'lazy')).join('')}</span>
  <span class="name"><b>${screen.number}</b>${safe(screen.title)}</span>
  <span class="more"><bdi dir="ltr">${safe(screen.path)}</bdi><span data-tab></span></span>
</a></li>`

/** Draws the whole grid in the chosen size, and keeps the card under the eye where it is. */
function draw() {
  const edge = $('tools').getBoundingClientRect().bottom
  const seen = main.getBoundingClientRect().top < edge && [...main.querySelectorAll('li:not([hidden])')].find(item => item.getBoundingClientRect().bottom > edge)
  const number = seen && seen.firstChild.dataset.number

  main.dataset.size = size()
  main.dataset.frame = kinds.find(kind => kind.key === size())?.frame ?? 'all'
  main.innerHTML = areas.map(area => `<section data-area="${area.key}" aria-label="${area.title}">
    <header>${icon(area.key)}<div><h2>${area.title}</h2><p></p></div></header>
    <ul>${screens.filter(screen => screen.area === area.key).map(card).join('')}</ul>
  </section>`).join('')
  filter()

  if (number) scrollBy({ top: main.querySelector(`[data-number="${number}"]`).getBoundingClientRect().top - edge - 24, behavior: 'instant' })
}

/** Which tab of a screen answers the search: the first when the screen itself does, -1 when the grid leaves it out. */
function find(screen, words) {
  if (state.area && screen.area !== state.area) return -1
  if (size() !== 'all' && !screen.tabs[0].sizes[size()]) return -1
  if (words.every(word => screen.words.includes(word))) return 0
  return screen.tabs.findIndex(tab => words.every(word => tab.words.includes(word)))
}

function filter() {
  const words = plain(state.query).split(/\s+/).filter(Boolean)
  list = []
  for (const screen of screens) {
    const link = main.querySelector(`[data-number="${screen.number}"]`)
    const tab = find(screen, words)
    link.parentElement.hidden = tab < 0
    if (tab < 0) continue
    list.push(screen)
    link.href = `#${screen.number}${tab ? `-${tab + 1}` : ''}`
    link.querySelector('[data-tab]').textContent = tab ? screen.tabs[tab].title : screen.tabs.length > 1 ? count(screen.tabs.length, FORMS.tab) : ''
  }
  for (const section of main.children) {
    const found = list.filter(screen => screen.area === section.dataset.area).length
    section.hidden = !found
    section.querySelector('p').textContent = count(found, FORMS.screen)
  }
  $('none').hidden = list.length > 0
  $('status').textContent = list.length ? count(list.length, FORMS.screen) : ''
}

/* One screen */
function view() {
  const { screen } = state
  if (!screen) {
    viewer.close()
    return
  }
  const tab = screen.tabs[state.tab]
  $('number').textContent = state.tab ? `${screen.number}.${state.tab + 1}` : screen.number
  $('title').textContent = screen.title
  $('path').textContent = screen.path
  $('source').hidden = !screen.source
  $('source').href = source + screen.source
  $('tabs').hidden = screen.tabs.length < 2
  $('tabs').innerHTML = screen.tabs.map((one, order) => `<button type="button" data-tab="${order}" aria-pressed="${one === tab}">${safe(one.title ?? '')}</button>`).join('')
  stage.innerHTML = shown(tab).map((kind) => {
    const [width, height] = tab.sizes[kind.key]
    return device(kind, screen.path, `<span class="screen" tabindex="0" role="region" aria-label="${kind.title}"><img src="${picture(screen, tab, kind)}" width="${width}" height="${height}" decoding="async" alt="${safe(`${screen.title}، ${kind.title}`)}"${
      state.tab ? '' : ` style="background: url('${top(screen, kind)}') top / 100% auto no-repeat"`}></span>`)
  }).join('')
  for (const button of viewer.querySelectorAll('[data-step]')) button.disabled = !beside(Number(button.dataset.step))

  if (!viewer.open) viewer.showModal()
  if (!viewer.contains(document.activeElement) || document.activeElement.matches('dialog, [data-close]')) stage.querySelector('.screen').focus({ preventScroll: true })
  center($('tabs'))
}

/** Brings the chosen button of a long row into sight without moving the page. */
function center(row) {
  const [box, chosen] = [row, row.querySelector('[aria-pressed=true]')].map(one => one.getBoundingClientRect())
  row.scrollBy({ left: chosen.left - box.left + (chosen.width - box.width) / 2, behavior: 'instant' })
}

/** The screen before or after this one, among those of the grid when it is one of them. */
function beside(by) {
  const row = list.includes(state.screen) ? list : screens
  return row[row.indexOf(state.screen) + by]
}

/** Has the next picture ready before it is asked for. */
function ahead() {
  const next = state.screen && beside(1)
  if (next) for (const kind of shown(next.tabs[0])) new Image().src = picture(next, next.tabs[0], kind)
}

function step(by) {
  const screen = beside(by)
  if (screen) change({ screen, tab: 0 })
}

/** Closing goes back in history when the grid is there, so the back button never meets the same page twice. */
function close() {
  const card = main.querySelector(`[data-number="${state.screen.number}"]`)
  const back = fromGrid
  change({ screen: null, tab: 0 })
  card.focus()
  if (back) history.back()
}

function render() {
  if (main.dataset.size === size()) filter()
  else draw()
  if (query.value.trim() !== state.query) query.value = state.query
  for (const button of document.querySelectorAll('button[data-size]')) button.setAttribute('aria-pressed', button.dataset.size === size())
  for (const button of $('areas').children) button.setAttribute('aria-pressed', button.dataset.area === state.area)
  center($('areas'))
  document.title = state.screen ? `${state.screen.number} · ${state.screen.title}` : 'واجهات بيتي'
  view()
}

/* The fixed parts */
for (const place of document.querySelectorAll('.sizes')) {
  place.innerHTML = [...kinds, { key: 'all', title: 'معًا' }].map(kind => `<button type="button" data-size="${kind.key}">${icon(kind.key)}${kind.title}</button>`).join('')
}
$('areas').innerHTML = [{ key: '', title: 'الكل' }, ...areas].map(area => `<button type="button" data-area="${area.key}">${icon(area.key || 'every')}${area.title}</button>`).join('')
$('poster').innerHTML = kinds.filter((kind, at) => kinds.findIndex(one => one.frame === kind.frame) === at).map(kind => cover(screens[0], kind, 'eager')).join('')

const presses = {
  size: size => change({ size }),
  area: (area) => {
    change({ area })
    if (main.getBoundingClientRect().top < 0) main.scrollIntoView()
  },
  tab: tab => change({ tab: Number(tab) }),
  step: by => step(Number(by)),
  close,
  clear: () => change({ area: '', query: '' }),
}
document.addEventListener('click', (event) => {
  const button = event.target.closest('button')
  for (const name in button?.dataset) presses[name]?.(button.dataset[name])
})

$('search').addEventListener('submit', (event) => {
  event.preventDefault()
  main.querySelector('li:not([hidden]) a')?.click()
})
query.addEventListener('input', () => change({ query: query.value.trim() }))

viewer.addEventListener('cancel', (event) => {
  event.preventDefault()
  close()
})
viewer.addEventListener('keydown', (event) => {
  const by = { ArrowLeft: 1, ArrowRight: -1 }[event.key]
  if (!by || event.altKey || event.ctrlKey || event.metaKey) return
  event.preventDefault()
  step(by)
})
stage.addEventListener('load', ahead, { capture: true })

addEventListener('hashchange', () => {
  const { screen, size } = state
  read()
  // The size may have changed since the grid's own address was written.
  if (fromGrid && !state.screen) state.size = size
  fromGrid = !screen && Boolean(state.screen)
  change()
})

read()
render()
