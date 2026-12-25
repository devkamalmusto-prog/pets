/** Answers do not say what they are built with. */
export default defineNitroPlugin((app) => {
  app.hooks.hook('beforeResponse', event => removeResponseHeader(event, 'x-powered-by'))
})
