/** Tells iPhones that the phone app may open the links of this site by itself. The admin area stays in the browser. */
export default defineEventHandler((event) => {
  const app = event.context.setup?.settings.app_links?.apple_app
  setResponseHeader(event, 'content-type', 'application/json')
  return JSON.stringify({ applinks: { details: app ? [{ appIDs: [app], components: [{ '/': '/api/*', 'exclude': true }, { '/': '*' }] }] : [] } })
})
