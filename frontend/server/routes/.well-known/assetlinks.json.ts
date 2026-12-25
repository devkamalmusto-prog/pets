/** Tells Android that the phone app may open the links of this site by itself. */
export default defineEventHandler((event) => {
  const { android_app: name, android_prints: prints } = event.context.setup?.settings.app_links ?? {}
  setResponseHeader(event, 'content-type', 'application/json')
  if (!name || !prints) return '[]'
  return JSON.stringify([{
    relation: ['delegate_permission/common.handle_all_urls'],
    target: { namespace: 'android_app', package_name: name, sha256_cert_fingerprints: prints.split(/[\s,]+/).filter(Boolean) },
  }])
})
