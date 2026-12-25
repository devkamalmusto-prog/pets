/** For server routes that need public data, such as the sitemap. */
export function publicApi<T>(path: string) {
  return $fetch<{ data: T, meta: Record<string, unknown> }>(`${useRuntimeConfig().apiUrl}/public/${path}`, { headers: { Accept: 'application/json' } })
}
