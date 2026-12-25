/**
 * Brings what both apps share from the web project, so neither is written twice:
 * the words (assets/words/*.json), the icons (lib/core/presentation/icons/shapes.dart)
 * how a code is drawn (lib/modules/tags/domain/designed_tags.dart)
 * and the parts of the admin area (lib/modules/admin/domain/designed_admin.dart).
 *
 *   node tool/sync.mjs            after a change in frontend/layers/*\/i18n or in the icon list
 *
 * Words that only the phone needs live in the admin layer (i18n/phone), so the team can rewrite them like any other.
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises'

const here = new URL('..', import.meta.url)
const web = new URL('../frontend/', here)
const json = async url => JSON.parse(await readFile(url, 'utf8'))

const LAYERS = ['core', 'site', 'auth', 'owner', 'vet', 'org', 'chat', 'clinic', 'hosting', 'admin']
const flat = (tree, at = '') => Object.entries(tree).flatMap(([key, value]) => typeof value === 'object' ? flat(value, `${at}${key}.`) : [[at + key, value.replaceAll('{\'@\'}', '@')]])

for (const language of ['ar', 'en']) {
  const files = [...LAYERS.map(layer => new URL(`layers/${layer}/i18n/locales/${language}.json`, web)), new URL(`layers/admin/i18n/phone/${language}.json`, web)]
  const words = Object.fromEntries((await Promise.all(files.map(json))).flatMap(tree => flat(tree)))
  await writeFile(new URL(`assets/words/${language}.json`, here), JSON.stringify(words, null, 0).replaceAll('","', '",\n"') + '\n')
  console.log(language, Object.keys(words).length, 'words')
}

/** How the platform was designed, and every page a menu may show. What the team changes comes from the API over it. */
const { DESIGNED } = await import(new URL('layers/core/shared/utils/setup.ts', web))
const { DOOR_LINKS, MENU_LINKS } = await import(new URL('layers/core/app/utils/links.ts', web))
const dart = value => Array.isArray(value) ? `[${value.map(dart).join(', ')}]` : value && typeof value === 'object' ? `{${Object.entries(value).map(([key, one]) => `'${key}': ${dart(one)}`).join(', ')}}` : typeof value === 'string' ? `'${value}'` : String(value)
const places = all => `{\n${Object.entries(all).map(([key, [to, icon]]) => `  '${key}': ('${to}', '${icon}'),`).join('\n')}\n}`
await writeFile(new URL('lib/core/application/designed.dart', here), `// Written by tool/sync.mjs from the web project. Do not edit by hand.
import '../domain/json.dart';

const Json designed = {
${Object.entries(DESIGNED).map(([key, group]) => `  '${key}': <String, dynamic>${dart(group)},`).join('\n')}
};

const menuLinks = <String, Map<String, (String to, String icon)>>{
${Object.entries(MENU_LINKS).map(([key, all]) => `'${key}': ${places(all)},`).join('\n')}
};

const doorLinks = <String, (String to, String icon)>${places(DOOR_LINKS)};
`)

/** Shapes, dots and colours of a code. Records keep the drawing free of casts. */
const qr = await import(new URL('layers/core/app/utils/qr-look.ts', web))
const record = all => `(${all.join(', ')})`
const real = value => Number.isInteger(value) ? `${value}` : String(value)
const frame = (shape, { box, path, code, words, ornament, holes }) => `  '${shape}': QrFrame(
    width: ${box[0]},
    height: ${box[1]},
    path: '${path}',
    code: ${record(code.map(real))},
    words: ${record(words.map(real))},${ornament ? `\n    ornament: ${record(ornament.map(real))},` : ''}${holes ? `\n    holes: [${holes.map(hole => record(hole.map(real))).join(', ')}],` : ''}
    printed: ${record(qr.QR_SIZES[shape])},
  ),`
await writeFile(new URL('lib/modules/tags/domain/designed_tags.dart', here), `// Written by tool/sync.mjs from the web project. Do not edit by hand.
import '../../../core/domain/json.dart';
import 'qr_drawing.dart';

/// The look of a code nobody has designed yet.
const Json plainTag = ${dart(qr.DEFAULT_LOOK)};

/// What can be chosen for each part of a look, with its icon.
const tagIcons = <String, Map<String, String>>${dart({ shape: qr.QR_SHAPES, line: qr.QR_LINES, ornament: qr.QR_ORNAMENTS, center: qr.QR_CENTERS, blend: qr.QR_BLENDS })};

/// Parts that are chosen by looking at them.
const tagKinds = <String, List<String>>${dart({ shape: Object.keys(qr.QR_SHAPES), dots: qr.QR_DOTS, corners: qr.QR_CORNERS, pupils: qr.QR_PUPILS })};

/// Colours that a camera reads easily and that look good on a collar.
const tagPaints = <Json>${dart(qr.QR_COLORS)};

const tagVeils = ${dart(qr.QR_VEILS)};

/// How much of the side a picture in the middle takes.
const centerShares = ${dart(qr.QR_SIZES_OF_CENTER)};

/// Dots drawn one by one, around their middle.
const dotStamps = <String, String>${dart(qr.QR_STAMPS)};

/// What sits inside a corner, around its middle.
const pupilForms = <String, String>${dart(qr.QR_HEARTS)};

/// Rounding of a corner outside and inside: top left, top right, bottom right, bottom left.
const eyeForms = <String, (Radii, Radii)>{${Object.entries(qr.QR_EYES).map(([key, [outer, inner]]) => `'${key}': (${record(outer)}, ${record(inner)})`).join(', ')}};

const qrFrames = <String, QrFrame>{
${Object.entries(qr.QR_FRAMES).map(([shape, all]) => frame(shape, all)).join('\n')}
};
`)

/** What the admin area is made of: its lists, the parts of the control center and what each way of sending needs. */
const { LIST_ICONS } = await import(new URL('layers/admin/app/utils/list-icons.ts', web))
const { CONTROL_PARTS, FORM_PARTS, PLACE_ICONS, RELEASE_FIELDS } = await import(new URL('layers/admin/app/utils/control-parts.ts', web))
const { CHANNELS, NOTICE_SOURCES } = await import(new URL('layers/admin/app/utils/messaging.ts', web))
const both = (all, open, close, inside) => `${open}${Object.entries(all).map(([key, one]) => `'${key}': ${inside(one)}`).join(', ')}${close}`
await writeFile(new URL('lib/modules/admin/domain/designed_admin.dart', here), `// Written by tool/sync.mjs from the web project. Do not edit by hand.
import 'admin.dart';

/// The picture of each managed list.
const listIcons = <String, String>${dart(LIST_ICONS)};

/// The parts of the control page. Groups the API adds later land in the last one by themselves.
const controlParts = <String, List<String>>${dart(CONTROL_PARTS)};

/// Long groups open in tabs: the icon of each part, and the fields it holds.
const formParts = <String, Map<String, (String icon, List<String> fields)>>${both(FORM_PARTS, '{', '}', parts => both(parts, '{', '}', part => `(${dart(part.icon)}, ${dart(part.fields)})`))};

/// Pictures of the places a menu or the first page can show.
const placeIcons = <String, String>${dart(PLACE_ICONS)};

/// What the team writes about a version of the phone app.
const releaseFields = <ReferenceField>[${RELEASE_FIELDS.map(field => `ReferenceField(${dart(field)})`).join(', ')}];

/// The parts of the platform that send notifications.
const noticeSources = <String, String>${dart(NOTICE_SOURCES)};

/// What each way of sending needs, in the order it is filled.
const channels = <String, (String icon, List<ChannelField> fields)>${both(CHANNELS, '{', '}', one => `(${dart(one.icon)}, [${one.fields.map(field => `(name: ${dart(field.name)}, icon: ${dart(field.icon)}, type: ${dart(field.type ?? 'text')}, choices: ${dart(field.choices ?? [])}, secret: ${!!field.secret}, needed: ${dart(field.needed ?? null)})`).join(', ')}])`)};
`)

const n = value => Number(value ?? 0)
/** Every Lucide shape as one path, so the phone paints an icon with a single stroke. */
const PATHS = {
  // A path that opens with "m" starts from nowhere, which is only true while it stands alone.
  path: a => a.d.trim().replace(/^m\s*(-?[\d.]+)[\s,]*(-?\.?\d*\.?\d*)\s*(?=(.?))/, (_, x, y, next) => `M${x} ${y}${/[-\d.]/.test(next) ? 'l' : ''}`),
  circle: a => `M${n(a.cx) - n(a.r)} ${n(a.cy)}a${n(a.r)} ${n(a.r)} 0 1 0 ${2 * n(a.r)} 0a${n(a.r)} ${n(a.r)} 0 1 0 ${-2 * n(a.r)} 0z`,
  ellipse: a => `M${n(a.cx) - n(a.rx)} ${n(a.cy)}a${n(a.rx)} ${n(a.ry)} 0 1 0 ${2 * n(a.rx)} 0a${n(a.rx)} ${n(a.ry)} 0 1 0 ${-2 * n(a.rx)} 0z`,
  line: a => `M${a.x1} ${a.y1}L${a.x2} ${a.y2}`,
  polyline: a => 'M' + a.points.trim().split(/[\s,]+/).reduce((all, one, at) => all + (at ? (at % 2 ? ' ' : 'L') : '') + one, ''),
  polygon: a => `${PATHS.polyline(a)}z`,
  rect: ({ x, y, width, height, rx, ry }) => {
    const r = Math.min(n(rx ?? ry), n(width) / 2, n(height) / 2), w = n(width) - 2 * r, h = n(height) - 2 * r
    const turn = (dx, dy) => r ? `a${r} ${r} 0 0 1 ${dx} ${dy}` : ''
    return `M${n(x) + r} ${n(y)}h${w}${turn(r, r)}v${h}${turn(-r, r)}h${-w}${turn(-r, -r)}v${-h}${turn(r, -r)}z`
  },
}

const registry = await readFile(new URL('layers/core/app/utils/icons.ts', web), 'utf8')
const names = [...registry.matchAll(/^ {2}'([a-z0-9-]+)': (.+),$/gm)].map(([, name, value]) => ({ name, kind: value.startsWith('createLucideIcon') ? 'lab' : /^[a-z]/.test(value) ? 'drawn' : 'lucide' }))
const lab = await import(new URL('node_modules/@lucide/lab/dist/esm/lucide-lab.js', web))
const drawnSource = (await readFile(new URL('layers/core/app/utils/drawn-icons.ts', web), 'utf8')).replace(/^import .*$/m, 'const createLucideIcon = (_, node) => node')
const drawn = await import(`data:text/javascript,${encodeURIComponent(drawnSource)}`)
const camel = name => name.replace(/-([a-z0-9])/g, (_, letter) => letter.toUpperCase())
/** Lucide renames icons now and then and keeps the old names in its index, so the file is looked up there. */
const index = await readFile(new URL('node_modules/@lucide/vue/dist/esm/lucide-vue.mjs', web), 'utf8')
const pascal = name => camel(`-${name}`)
const fileOf = name => index.match(new RegExp(`default as ${pascal(name)}\\b[^}]*\\} from '\\./(icons/[^']+)'`))[1]
const nodeOf = {
  lab: name => lab[camel(name)],
  drawn: name => drawn[camel(name)],
  lucide: async name => (await import(new URL(`node_modules/@lucide/vue/dist/esm/${fileOf(name)}`, web))).__iconData.node,
}
const shapes = await Promise.all(names.map(async ({ name, kind }) => [name, (await nodeOf[kind](name)).map(([tag, attributes]) => PATHS[tag](attributes)).join('')]))
await mkdir(new URL('lib/core/presentation/icons/', here), { recursive: true })
await writeFile(new URL('lib/core/presentation/icons/shapes.dart', here), `// Written by tool/sync.mjs from the web project's icon list. Do not edit by hand.

/// Lucide icons as single paths on a grid of 24.
const Map<String, String> iconShapes = {
${shapes.map(([name, path]) => `  '${name}': '${path}',`).join('\n')}
};
`)
console.log(shapes.length, 'icons')
