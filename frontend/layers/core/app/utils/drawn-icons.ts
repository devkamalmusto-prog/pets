import { createLucideIcon } from '@lucide/vue'

/** Animals Lucide does not have yet, drawn on its grid with its stroke. */
export const sheep = createLucideIcon('sheep', [
  ['path', { d: 'M7 9.5a3 3 0 0 1 1.3-4.6 3.6 3.6 0 0 1 7.4 0A3 3 0 0 1 17 9.5' }],
  ['path', { d: 'M8 9h8v5a4 4 0 0 1-8 0z' }],
  ['path', { d: 'M8 10.5c-2-.6-3.6 0-4.5 1.5 1.5 1 3.2 1 4.5.3' }],
  ['path', { d: 'M16 10.5c2-.6 3.6 0 4.5 1.5-1.5 1-3.2 1-4.5.3' }],
  ['path', { d: 'M10.5 12h.01M13.5 12h.01M12 15.5v.5' }],
])

export const goat = createLucideIcon('goat', [
  ['path', { d: 'M9 8C8.5 5.5 7 4 4.5 3.5M15 8c.5-2.5 2-4 4.5-4.5' }],
  ['path', { d: 'M8.5 8h7l-.7 6.5a2.8 2.8 0 0 1-5.6 0z' }],
  ['path', { d: 'M8.6 9.5c-1.8-.4-3.3.1-4.1 1.4 1.3.9 2.9 1 4.3.4' }],
  ['path', { d: 'M15.4 9.5c1.8-.4 3.3.1 4.1 1.4-1.3.9-2.9 1-4.3.4' }],
  ['path', { d: 'M10.7 11.3h.01M13.3 11.3h.01M11 17l1 4 1-4' }],
])

export const monkey = createLucideIcon('monkey', [
  ['circle', { cx: '12', cy: '12', r: '7' }],
  ['circle', { cx: '4', cy: '11.5', r: '2' }],
  ['circle', { cx: '20', cy: '11.5', r: '2' }],
  ['path', { d: 'M8 13.5a4 4 0 0 0 8 0c0-1-.4-1.8-1-2.5a2 2 0 0 0-3-2 2 2 0 0 0-3 2c-.6.7-1 1.5-1 2.5' }],
  ['path', { d: 'M10.5 11h.01M13.5 11h.01M10.5 14.5c1 .7 2 .7 3 0' }],
])

export const camel = createLucideIcon('camel', [
  ['path', { d: 'M5 20v-5.5C3.5 13.5 3 12 3.5 10.5 5 10.5 6 9.5 7 7.5c.8-1.6 2.7-1.6 3.5 0 1 2 2 3 3.5 3s2.5-1 2.5-3V6a2 2 0 0 1 2-2h1.5l2 2-1 1.5h-2v4.5c0 1.5-1 2.5-2.5 3V20' }],
  ['path', { d: 'M8 20v-4.5c2 .7 4 .7 6 0V20' }],
])
