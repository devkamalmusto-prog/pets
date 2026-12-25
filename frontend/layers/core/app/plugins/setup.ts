import type { Setup } from '#layers/core/shared/types/setup'
import { NO_SETUP, lookStyle, rewrite } from '#layers/core/shared/utils/setup'

declare module 'h3' {
  interface H3EventContext { setup?: Setup }
}

/** The server writes the setup into every page, so the first screen already shows what the team chose. */
function written(): Setup {
  if (import.meta.server) return useRequestEvent()?.context.setup ?? NO_SETUP
  try {
    return JSON.parse(document.getElementById('setup')?.textContent ?? '') as Setup
  }
  catch {
    return NO_SETUP
  }
}

export default defineNuxtPlugin({
  name: 'setup',
  dependsOn: ['i18n:plugin'],
  setup(app) {
    const setup = shallowRef(written())
    const i18n = app.$i18n as unknown as { locale: Ref<string>, getLocaleMessage: (locale: string) => object, setLocaleMessage: (locale: string, texts: object) => void }
    const original = i18n.getLocaleMessage(i18n.locale.value)

    const speak = ({ words }: Setup) => i18n.setLocaleMessage(i18n.locale.value, rewrite(original, words))
    if (Object.keys(setup.value.words).length) speak(setup.value)

    /** Shows a change in this tab at once, without loading the page again. */
    function apply(next: Setup) {
      speak(next)
      paint(lookStyle(next.settings.look))
      setup.value = next
    }

    return { provide: { setup, applySetup: apply, paint } }
  },
})

function paint(style: string) {
  const sheet = document.getElementById('look') ?? document.head.appendChild(Object.assign(document.createElement('style'), { id: 'look' }))
  sheet.textContent = style
}
