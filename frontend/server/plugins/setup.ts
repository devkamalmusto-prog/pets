import { lookStyle } from '#layers/core/shared/utils/setup'

/** Writes the team's choices into every page: colours as a style rule, the rest for the scripts to read. */
export default defineNitroPlugin((app) => {
  app.hooks.hook('render:html', (html, { event }) => {
    const { setup } = event.context
    if (!setup) return

    const style = lookStyle(setup.settings.look)
    if (style) html.head.push(`<style id="look">${style}</style>`)
    html.head.push(`<script id="setup" type="application/json">${JSON.stringify(setup).replace(/</g, '\\u003c')}</script>`)
  })
})
