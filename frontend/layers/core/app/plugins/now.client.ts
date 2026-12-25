/** Once the page is alive its clock moves on, and "5 minutes ago" grows by itself. */
export default defineNuxtPlugin((app) => {
  const now = useNow()
  const tick = () => {
    if (!document.hidden) now.value = Date.now()
  }
  app.hook('app:mounted', () => {
    tick()
    setInterval(tick, 30_000)
    document.addEventListener('visibilitychange', tick)
  })
})
