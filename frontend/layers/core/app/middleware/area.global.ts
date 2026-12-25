import type { Permission } from '#layers/core/shared/types/people'

declare module '#app' {
  interface PageMeta {
    /** The page belongs to a signed-in area. A permission name narrows it further. */
    needs?: 'account' | Permission
    /** Names the part of the address that makes this page fill a phone's screen, without the bar below. */
    full?: string
  }
}

export default defineNuxtRouteMiddleware(async (to) => {
  const needs = to.meta.needs
  if (!needs || import.meta.server) return

  const localePath = useLocalePath()
  const { load, can } = useSession()
  const me = await load().catch(() => undefined)
  if (me === undefined) return abortNavigation(createError({ statusCode: 503, fatal: true }))
  if (!me) return navigateTo({ path: localePath('/login'), query: { next: to.fullPath } })
  if (needs !== 'account' && !can(needs)) return abortNavigation(createError({ statusCode: 404, fatal: true }))
})
