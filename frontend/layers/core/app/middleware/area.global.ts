import type { Permission } from '#layers/core/shared/types/people'

declare module '#app' {
  interface PageMeta {
    /** The page belongs to a signed-in area. A permission name narrows it further. */
    needs?: 'account' | Permission
  }
}

export default defineNuxtRouteMiddleware(async (to) => {
  const needs = to.meta.needs
  if (!needs || import.meta.server) return

  const localePath = useLocalePath()
  const { load, can } = useSession()
  if (!await load()) return navigateTo({ path: localePath('/login'), query: { next: to.fullPath } })
  if (needs !== 'account' && !can(needs)) return abortNavigation(createError({ statusCode: 404, fatal: true }))
})
