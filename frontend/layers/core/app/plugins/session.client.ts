/** Loads who is signed in after the page is usable, without holding it up. */
export default defineNuxtPlugin((app) => {
  app.hook('app:suspense:resolve', () => {
    void app.runWithContext(() => useSession().load().then(() => usePush().keep()).catch(() => null))
  })
})
